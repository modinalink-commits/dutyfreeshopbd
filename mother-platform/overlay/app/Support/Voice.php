<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Promotional Voice Campaigns: last ordered product -> personalised % offer -> scheduled PBX call -> conversion tracking. */
class Voice
{
  const SCRIPT = 'আসসালামু আলাইকুম। DutyFreeBD থেকে বলছি। আপনার সর্বশেষ অর্ডার করা {product}-এর উপর আপনার জন্য বিশেষ {pct} শতাংশ ডিসকাউন্ট রয়েছে। অফারটি সীমিত সময়ের জন্য। আপনার অফারটি আগামী {days} দিন পর্যন্ত কার্যকর থাকবে। অর্ডার করতে DutyFreeBD ওয়েবসাইটে ভিজিট করুন অথবা আমাদের প্রতিনিধির সাথে যোগাযোগ করুন। ধন্যবাদ।';
  const MENU = ' অফারটি নিতে ১ চাপুন। আমাদের প্রতিনিধির সাথে কথা বলতে ২ চাপুন। এই ধরনের অফার কল আর পেতে না চাইলে ৯ চাপুন।';
  const SMS = 'DutyFreeBD আপনার আগের অর্ডারের {product}-এ {pct}% ছাড়, {date} পর্যন্ত।';
  const SMS_OLD = 'DutyFreeBD: আপনার সর্বশেষ অর্ডার করা {product} এর উপর {pct}% বিশেষ ডিসকাউন্ট রয়েছে। অফারটি {date} পর্যন্ত কার্যকর।';
  const SEGMENTS = ['all' => 'All eligible customers', 'winback' => 'Win-Back 45+ days inactive (oldest first)', 'inactive_15' => 'Inactive 15–29 days', 'inactive_30' => 'Inactive 30–44 days', 'inactive_45' => 'Inactive 45–54 days', 'inactive_55' => 'Inactive 55+ days', 'vip' => 'VIP customers', 'diamond' => 'Diamond members', 'regular' => 'Regular customers', 'selected' => 'Selected customers (phone list)', 'custom' => 'Custom filter'];
  const STATUS = ['pending' => 'Pending', 'calling' => 'Calling', 'answered' => 'Answered', 'not_answered' => 'Not Answered', 'busy' => 'Busy', 'failed' => 'Failed', 'interested' => 'Interested', 'transferred' => 'Transferred to Agent', 'accepted' => 'Offer Accepted', 'opted_out' => 'Opted Out'];

  public static function set(string $k, string $def = ''): string { $v = DB::table('settings')->where('key', 'vc_' . $k)->value('value'); return $v === null ? $def : (string)$v; }
  public static function put(string $k, string $v): void { DB::table('settings')->updateOrInsert(['key' => 'vc_' . $k], ['value' => $v, 'updated_at' => now(), 'created_at' => now()]); }
  public static function on(): bool { return self::set('on', '0') === '1'; }
  public static function norm(string $p): string { return substr(preg_replace('/\D/', '', $p), -11); }
  public static function validPhone(string $p): bool { return (bool)preg_match('/^01[3-9]\d{8}$/', $p); }
  public static function hookToken(): string { $t = self::set('hook_token'); if (strlen($t) < 20) { $t = bin2hex(random_bytes(16)); self::put('hook_token', $t); } return $t; }
  public static function baseUrl(): string { return rtrim(self::set('base_url') ?: (string)config('app.url'), '/'); }
  public static function audioToken(int $id): string { return substr(hash_hmac('sha256', 'vcaudio' . $id, (string)config('app.key')), 0, 24); }
  public static function bn(string $s): string { return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']); }
  public static function pct(float $v): string { return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'); }

  /** Readiness checklist shown on the admin page. */
  public static function readiness(): array {
    return [
      ['PBX call origination (Event Socket)', (self::set('esl_host') !== '' || env('PBX_ESL_HOST')) && (Sms::secret('vc_esl_pass') || env('PBX_ESL_PASSWORD')) && self::set('gateway') !== '', 'PBX host, port, password and outbound gateway name'],
      ['Voice (Bangla text-to-speech)', self::set('tts_provider', 'none') !== 'none' && (bool)self::ttsKey(), 'Azure or Google key, or upload a prerecorded audio per campaign'],
      ['PBX call script installed (voice_offer)', self::set('script_ok') === '1', 'Install voice_offer.lua on the PBX once and tick "installed"'],
      ['Follow-up SMS gateway', Sms::configured(), 'SMS API key and sender ID'],
    ];
  }

  // ---------- script / audio
  public static function render(string $t, array $v): string { return trim(strtr($t, $v)); }
  public static function vars(object $c, object $row): array {
    $exp = $c->expiry_date ? \Carbon\Carbon::parse($c->expiry_date)->timezone('Asia/Dhaka') : now('Asia/Dhaka')->addDays((int)$c->validity_days);
    $days = $c->expiry_date ? max(1, now('Asia/Dhaka')->startOfDay()->diffInDays($exp->copy()->startOfDay(), false)) : (int)$c->validity_days;
    return ['{product}' => $row->product_name, '{pct}' => self::bn(self::pct((float)$row->discount_value)), '{pct_en}' => self::pct((float)$row->discount_value), '{days}' => self::bn((string)$days), '{name}' => (string)$row->name, '{date}' => $exp->format('d M Y')];
  }
  public static function scriptFor(object $c, object $row): string {
    $t = trim((string)$c->script) !== '' ? $c->script : self::SCRIPT; $s = self::render($t, self::vars($c, $row));
    if ($c->dtmf_on && self::set('direct', '0') !== '1' && !str_contains($t, '১ চাপুন')) $s .= self::MENU; return $s;
  }
  /** Local audio file for one customer's call (cached). @return array{?string,string} */
  public static function audio(object $c, object $row): array {
    if ($c->audio_path && is_file(storage_path('app/' . $c->audio_path))) return [storage_path('app/' . $c->audio_path), ''];
    $text = self::scriptFor($c, $row); $dir = storage_path('app/voice'); if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $f = $dir . '/' . md5(self::set('tts_provider') . self::set('tts_voice') . $text . (self::set('tts_provider') === 'elevenlabs' ? '|v3' : '')) . '.wav'; if (is_file($f) && filesize($f) > 1000) return [$f, ''];
    $prov = self::set('tts_provider', 'none'); $key = self::ttsKey(); if ($prov === 'google' && !$key) return self::googleFallback($text); if ($prov === 'none' || !$key) return [null, 'No voice engine set up: add a text-to-speech key in Voice settings or upload an audio file to the campaign.'];
    try {
      if ($prov === 'azure') {
        $reg = self::set('tts_region', 'southeastasia'); $voice = self::set('tts_voice', 'bn-BD-NabanitaNeural');
        $ssml = '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="bn-BD"><voice name="' . e($voice) . '">' . e($text) . '</voice></speak>';
        $r = Http::timeout(30)->withHeaders(['Ocp-Apim-Subscription-Key' => $key, 'Content-Type' => 'application/ssml+xml', 'X-Microsoft-OutputFormat' => 'riff-8khz-16bit-mono-pcm', 'User-Agent' => 'MotherCommerce'])->withBody($ssml, 'application/ssml+xml')->post("https://$reg.tts.speech.microsoft.com/cognitiveservices/v1");
        if (!$r->ok() || strlen($r->body()) < 1000) return [null, 'Voice engine error ' . $r->status()]; file_put_contents($f, $r->body()); return [$f, ''];
      }
      if ($prov === 'elevenlabs') { // owner 20 Nov 2026: young Bangladeshi woman voice; voice id in "Voice name"; numbers spelled in Bangla words so the pronunciation stays Bangladeshi
        $vid = trim((string)self::set('tts_voice', '')); if ($vid === '') return [null, 'ElevenLabs voice id missing in Voice settings'];
        // 20 Nov 2026: up to 10 calls start together; ElevenLabs answers 429 when several voices are generated at once, so generation goes one at a time and a 429 is retried
        // 25 Nov 2026 (owner): when ElevenLabs cannot speak (credits finished = 401/402, or down), the call goes out in the Google Bangla voice instead of failing
        if (\Illuminate\Support\Facades\Cache::get('tts.eleven.down')) { $g = self::googleFallback($text); if ($g[0]) return $g; }
        $lk = \Illuminate\Support\Facades\Cache::lock('tts.eleven', 30); try { $lk->block(75); } catch (\Throwable $e) {}
        try { for ($try = 0; $try < 4; $try++) { $r = Http::timeout(40)->withHeaders(['xi-api-key' => $key, 'Accept' => 'application/octet-stream'])->post('https://api.elevenlabs.io/v1/text-to-speech/' . rawurlencode($vid) . '?output_format=pcm_8000', ['text' => self::bnSpeak($text), 'model_id' => 'eleven_v3', 'voice_settings' => ['stability' => 0.5]]); if ($r->status() !== 429) break; sleep(3 + $try * 3); } } finally { try { $lk->release(); } catch (\Throwable $e) {} }
        $pcm = $r->body();
        if (!$r->ok() || strlen($pcm) < 1000) {
          if (in_array($r->status(), [401, 402, 403])) \Illuminate\Support\Facades\Cache::put('tts.eleven.down', $r->status(), 600);
          $g = self::googleFallback($text); if ($g[0]) return $g;
          return [null, 'Voice engine error ' . $r->status() . ($g[1] !== '' ? ' (backup: ' . $g[1] . ')' : '')];
        }
        $n = strlen($pcm); $hdr = 'RIFF' . pack('V', 36 + $n) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16) . 'data' . pack('V', $n); file_put_contents($f, $hdr . $pcm); return [$f, ''];
      }
      $voice = self::set('tts_voice', 'bn-IN-Wavenet-A');
      $r = Http::timeout(30)->post('https://texttospeech.googleapis.com/v1/text:synthesize?key=' . urlencode($key), ['input' => ['text' => $text], 'voice' => ['languageCode' => 'bn-IN', 'name' => $voice], 'audioConfig' => ['audioEncoding' => 'LINEAR16', 'sampleRateHertz' => 8000]]);
      $b = base64_decode((string)$r->json('audioContent'));
      if (!$r->ok() || strlen($b) < 1000) { // 15 Dec 2026: the Voice settings Google key answered 403 and every order call failed; try the other saved Google key before giving up
        $g = self::googleFallback($text); if ($g[0]) return $g;
        return [null, 'Voice engine error ' . $r->status() . ($g[1] !== '' ? ' (backup: ' . $g[1] . ')' : '')];
      }
      file_put_contents($f, $b); return [$f, ''];
    } catch (\Throwable $e) { return [null, 'Voice engine unreachable']; }
  }

  /** Backup voice: Google Bangla text-to-speech with the Google key already saved (Voice settings key, else the Voice Chat key). Own cache file, so the main voice returns by itself once it works again. @return array{?string,string} */
  /** Read-only check: can the saved Google key speak Bangla right now? Never returns the key. */
  public static function googleTest(): array {
    $keys = array_values(array_unique(array_filter([Sms::secret('vchat_key'), Sms::secret('vc_tts_key')])));
    if (!$keys) return ['ok' => false, 'error' => 'no Google key saved', 'provider' => self::set('tts_provider', 'none')];
    [$f, $err] = self::googleFallback('আসসালামু আলাইকুম, আপনার অর্ডারটি কনফার্ম করার জন্য ফোন করেছি।');
    return ['ok' => (bool)$f, 'bytes' => $f ? filesize($f) : 0, 'error' => $err, 'provider' => self::set('tts_provider', 'none'), 'voice' => 'bn-IN-Wavenet-A'];
  }
  /** Owner 26 Nov 2026: speak with the free Google Bangla voice only (no ElevenLabs charge). Only when the test passes; the old setting is kept so it can be put back. */
  public static function useGoogle(): array {
    $t = self::googleTest(); if (!$t['ok']) return $t + ['switched' => false];
    if (self::set('tts_provider', 'none') !== 'google') { self::put('prev_tts_provider', self::set('tts_provider', 'none')); self::put('prev_tts_voice', self::set('tts_voice', '')); }
    self::put('tts_provider', 'google'); self::put('tts_voice', 'bn-IN-Wavenet-A');
    try { Procure::audit('voice.engine', 'Voice engine switched to Google Bangla (free tier)', null, []); } catch (\Throwable $e) {}
    return $t + ['switched' => true];
  }

  public static function googleFallback(string $text): array {
    $keys = array_values(array_unique(array_filter([Sms::secret('vchat_key'), Sms::secret('vc_tts_key')]))); if (!$keys) return [null, 'no Google key'];
    $dir = storage_path('app/voice'); if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $f = $dir . '/' . md5('google-fallback|bn-IN-Wavenet-A|' . $text) . '.wav'; if (is_file($f) && filesize($f) > 1000) return [$f, ''];
    $err = '';
    foreach ($keys as $key) {
      try {
        $r = Http::timeout(30)->post('https://texttospeech.googleapis.com/v1/text:synthesize?key=' . urlencode($key), ['input' => ['text' => $text], 'voice' => ['languageCode' => 'bn-IN', 'name' => 'bn-IN-Wavenet-A'], 'audioConfig' => ['audioEncoding' => 'LINEAR16', 'sampleRateHertz' => 8000]]);
        $b = base64_decode((string)$r->json('audioContent')); if ($r->ok() && strlen($b) >= 1000) { file_put_contents($f, $b); return [$f, '']; }
        $err = 'Google ' . $r->status();
      } catch (\Throwable $e) { $err = 'Google unreachable'; }
    }
    return [null, $err];
  }

  /** Text-to-speech key: for ElevenLabs the key already saved in Voice Chat settings is reused (no second key needed). */
  public static function ttsKey(): ?string { return (self::set('tts_provider', 'none') === 'elevenlabs' ? (Sms::secret('vchat_eleven_key') ?: Sms::secret('vc_tts_key')) : Sms::secret('vc_tts_key')) ?: null; }
  /** Bangla number words 0-99 (each has its own name). */
  private const BN99 = ['শূন্য','এক','দুই','তিন','চার','পাঁচ','ছয়','সাত','আট','নয়','দশ','এগারো','বারো','তেরো','চৌদ্দ','পনেরো','ষোল','সতেরো','আঠারো','উনিশ','বিশ','একুশ','বাইশ','তেইশ','চব্বিশ','পঁচিশ','ছাব্বিশ','সাতাশ','আঠাশ','ঊনত্রিশ','ত্রিশ','একত্রিশ','বত্রিশ','তেত্রিশ','চৌত্রিশ','পঁয়ত্রিশ','ছত্রিশ','সাঁইত্রিশ','আটত্রিশ','ঊনচল্লিশ','চল্লিশ','একচল্লিশ','বিয়াল্লিশ','তেতাল্লিশ','চুয়াল্লিশ','পঁয়তাল্লিশ','ছেচল্লিশ','সাতচল্লিশ','আটচল্লিশ','ঊনপঞ্চাশ','পঞ্চাশ','একান্ন','বায়ান্ন','তিপ্পান্ন','চুয়ান্ন','পঞ্চান্ন','ছাপ্পান্ন','সাতান্ন','আটান্ন','ঊনষাট','ষাট','একষট্টি','বাষট্টি','তেষট্টি','চৌষট্টি','পঁয়ষট্টি','ছেষট্টি','সাতষট্টি','আটষট্টি','ঊনসত্তর','সত্তর','একাত্তর','বাহাত্তর','তিয়াত্তর','চুয়াত্তর','পঁচাত্তর','ছিয়াত্তর','সাতাত্তর','আটাত্তর','ঊনআশি','আশি','একাশি','বিরাশি','তিরাশি','চুরাশি','পঁচাশি','ছিয়াশি','সাতাশি','অষ্টাশি','ঊননব্বই','নব্বই','একানব্বই','বিরানব্বই','তিরানব্বই','চুরানব্বই','পঁচানব্বই','ছিয়ানব্বই','সাতানব্বই','আটানব্বই','নিরানব্বই'];
  public static function bnWords(int $n): string {
    if ($n < 100) return self::BN99[$n];
    foreach ([[10000000, 'কোটি'], [100000, 'লক্ষ'], [1000, 'হাজার']] as [$u, $w]) if ($n >= $u) { $q = intdiv($n, $u); $r = $n % $u; return self::bnWords($q) . ' ' . $w . ($r ? ' ' . self::bnWords($r) : ''); }
    $h = intdiv($n, 100); $r = $n % 100; return self::BN99[$h] . 'শো' . ($r ? ' ' . self::BN99[$r] : '');
  }
  /** Spoken form for the ElevenLabs voice: digits become Bangladeshi Bangla words (order-number tail digit by digit, key presses and amounts as numbers). */
  public static function bnSpeak(string $t): string {
    $t = strtr($t, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    $t = preg_replace_callback('/(সংখ্যা\s*)(\d{2,6})/u', fn($m) => $m[1] . implode(', ', array_map(fn($d) => self::BN99[(int)$d], str_split($m[2]))), $t);
    return preg_replace_callback('/\d+/u', fn($m) => strlen($m[0]) > 9 ? implode(', ', array_map(fn($d) => self::BN99[(int)$d], str_split($m[0]))) : self::bnWords((int)$m[0]), $t);
  }
  // ---------- audience
  /** Last-order product of a delivered order: the highest-value line. */
  public static function lastProduct(int $orderId): ?object {
    return DB::table('order_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.order_id', $orderId)->orderByRaw('i.qty * i.price desc')->first(['p.id as pid', 'p.name as pname', 'p.published', 'p.stock', 'i.price', 'i.name as iname']);
  }
  /** Diamond member: level set by an admin on the customer, else from received-parcel spend (same rule as the membership card). */
  public static function isDiamond(string $p, object $cu): bool {
    try { $lv = OrderDiscount::levelOf($cu->customer_level ?? null, (int)(OrderDiscount::tier($p, $cu)['stars'] ?? 0)); return $lv && $lv['key'] === 'diamond'; } catch (\Throwable $e) { return false; }
  }
  /** Eligible customers for a campaign. @return array{rows:array,skipped:array} */
  public static function candidates(object $c, int $limit = 100000): array {
    $cfg = json_decode((string)$c->segment_cfg, true) ?: []; $rows = []; $skip = []; $seg = $c->segment;
    $sel = null; if ($seg === 'selected') { $sel = array_values(array_filter(array_map(fn($x) => self::norm($x), preg_split('/[\s,;]+/', (string)$c->segment_phones)))); }
    $last = $sel !== null ? [] : Winback::lastDelivered(); if ($sel !== null) foreach ($sel as $p) { $x = Winback::lastDelivered($p); if ($x) $last += $x; else $skip[$p] = 'No delivered order, or a newer open order exists'; }
    $needP = trim((string)$c->script) === '' || str_contains((string)$c->script, '{product}'); // a general offer call that never names a product does not need an active, in-stock last product
    $dia = []; if ($seg === 'diamond') { // cheap pre-filter so the exact (slow) level check only runs for likely Diamond customers
      $min = (float)(DB::table('membership_levels')->where('active', true)->whereRaw("lower(name) like 'diamond%'")->value('min_spent') ?? 400000);
      foreach (DB::select("select right(phone,11) p from orders where phone is not null and status in ('Delivered','Partial Delivered') group by 1 having sum(case when status = 'Delivered' then total else coalesce(collected_amount,0) end) >= ?", [$min]) as $r) $dia[$r->p] = 1;
      foreach (DB::select("select right(phone,11) p from customers where lower(coalesce(customer_level,'')) = 'diamond' or lower(coalesce(membership,'')) like 'diamond%'") as $r) $dia[$r->p] = 1;
    }
    $cool = now()->subDays(max(0, (int)$c->cooldown_days)); $already = DB::table('voice_campaign_customers')->where('campaign_id', $c->id)->pluck('phone')->flip()->all();
    $recent = DB::table('voice_call_attempts')->where('test', false)->where('started_at', '>', $cool)->pluck('phone')->flip()->all();
    $custs = DB::table('customers')->whereIn(DB::raw('right(phone,11)'), array_keys($last) ?: ['0'])->get()->keyBy(fn($x) => self::norm($x->phone));
    foreach ($last as $p => $x) {
      if (isset($already[$p])) continue; $d = Winback::days($x['at']); $cu = $custs[$p] ?? null;
      $ok = match ($seg) { 'inactive_15' => $d >= 15 && $d < 30, 'inactive_30' => $d >= 30 && $d < 45, 'inactive_45' => $d >= 45 && $d < 55, 'inactive_55' => $d >= 55, 'winback' => $d >= 45, 'vip' => $cu && strtolower((string)($cu->type ?? '')) === 'vip', 'diamond' => $cu && isset($dia[$p]) && self::isDiamond($p, $cu), 'regular' => $cu && strtolower((string)($cu->type ?? '')) !== 'vip',
        'custom' => $d >= (int)($cfg['min_days'] ?? 0) && $d <= ((int)($cfg['max_days'] ?? 0) ?: 100000) && (!($cfg['category'] ?? '') || (($cfg['category'] === 'vip') === ($cu && strtolower((string)($cu->type ?? '')) === 'vip'))), default => true };
      if (!$ok) continue;
      if (!$cu) { $skip[$p] = 'No customer account'; continue; } if ($cu->blocked) { $skip[$p] = 'Customer blocked'; continue; }
      if (!($cu->promo_call ?? true) || self::optedOut($p)) { $skip[$p] = 'Voice offer opt-out'; continue; } if (!self::validPhone($p)) { $skip[$p] = 'Invalid phone number'; continue; }
      if (isset($recent[$p])) { $skip[$p] = 'Called within the last ' . $c->cooldown_days . ' days'; continue; }
      if (($cfg['min_orders'] ?? 0) && OrderDiscount::stats($p, $cu)['n'] < (int)$cfg['min_orders']) { $skip[$p] = 'Fewer orders than required'; continue; }
      $pr = self::lastProduct($x['oid']);
      if ($needP) {
        if (!$pr) { $skip[$p] = 'Last order has no catalogue product'; continue; }
        if (!$pr->published) { $skip[$p] = 'Product is not active'; continue; } if ((int)$pr->stock <= 0) { $skip[$p] = 'Product out of stock'; continue; }
      }
      $rows[] = ['customer_id' => $cu->id, 'name' => $cu->name, 'phone' => $p, 'product_id' => $pr->pid ?? null, 'product_name' => $pr->pname ?? '', 'last_price' => (float)($pr->price ?? 0), 'order_id' => $x['oid'], 'last_order_at' => $x['at'], 'days' => $d, 'pct' => null];
      if (count($rows) >= $limit) break;
    }
    return ['rows' => $rows, 'skipped' => $skip];
  }
  /** Create the personal offers (campaign customers). Returns number added. */
  public static function enroll(object $c): int {
    $cand = self::candidates($c); $n = 0;
    foreach ($cand['rows'] as $r) {
      $ins = ['campaign_id' => $c->id, 'customer_id' => $r['customer_id'], 'product_id' => $r['product_id'], 'order_id' => $r['order_id'], 'phone' => $r['phone'], 'name' => $r['name'], 'product_name' => $r['product_name'], 'last_price' => $r['last_price'], 'last_order_at' => $r['last_order_at'], 'discount_value' => $r['pct'] ?? $c->discount_value, 'created_at' => now(), 'updated_at' => now()];
      try { DB::table('voice_campaign_customers')->insert($ins); $n++; } catch (\Throwable $e) {}
    }
    self::put('enrolled_' . $c->id, now('Asia/Dhaka')->toDateString()); return $n;
  }

  // ---------- calling
  public static function esl(string $cmd, int $timeout = 45): array {
    $h = self::set('esl_host') ?: (string)env('PBX_ESL_HOST', ''); $port = (int)(self::set('esl_port') ?: env('PBX_ESL_PORT', 8021)); $pw = Sms::secret('vc_esl_pass') ?: (string)env('PBX_ESL_PASSWORD', ''); if ($h === '' || !$pw) return [false, 'PBX connection is not set up'];
    $fp = @fsockopen($h, $port, $en, $es, 6); if (!$fp) return [false, 'PBX is not reachable (' . ($es ?: 'timeout') . ')']; stream_set_timeout($fp, $timeout);
    $rd = function () use ($fp) { $hd = ''; while (($l = fgets($fp)) !== false) { if (trim($l) === '') break; $hd .= $l; } $len = 0; if (preg_match('/Content-Length:\s*(\d+)/i', $hd, $m)) $len = (int)$m[1]; return [$hd, $len ? fread($fp, $len) : '']; };
    try {
      $rd(); fwrite($fp, "auth $pw\n\n"); [$h1] = $rd(); if (!str_contains($h1, '+OK')) { fclose($fp); return [false, 'PBX rejected the password']; }
      fwrite($fp, (str_starts_with($cmd, 'bgapi ') ? $cmd : "api $cmd") . "\n\n"); [, $body] = $rd(); fclose($fp); return [true, trim($body)];
    } catch (\Throwable $e) { return [false, 'PBX connection lost']; }
  }
  public static function dialNumber(string $p): string { $f = self::set('dial_format', 'local'); return $f === 'intl' ? '88' . $p : ($f === 'plus' ? '+88' . $p : $p); }
  /** Place one call now. @return array{string,string,string} [status, cause, uuid] */
  /** Full PBX-side path of a recording picked in the campaign (file name from FusionPBX → Recordings, or a full path). Null when the campaign does not use a PBX recording. */
  public static function pbxPath(object $c): ?string {
    $n = trim((string)($c->pbx_audio ?? '')); if ($n === '') return null; if (str_contains($n, '..') || !preg_match('#^[A-Za-z0-9_./ \-]+$#', $n)) return null;
    if (str_starts_with($n, '/')) return $n; $d = rtrim(self::set('pbx_rec_dir'), '/'); return $d !== '' ? $d . '/' . $n : null;
  }
  public static function originate(object $c, object $row): array {
    $pp = self::pbxPath($c);
    if (!empty($c->pbx_audio) && !$pp) return ['failed', 'The PBX recording name is not valid, or the PBX recordings folder is not set in Voice settings.', ''];
    if ($pp) { $f = null; $err = ''; } else { [$f, $err] = self::audio($c, $row); if (!$f) return ['failed', $err, '']; }
    $id = (int)($row->id ?? 0); $uuid = self::uuid();
    if ($pp) $url = $pp; else { $aid = self::audioId($f); $url = self::baseUrl() . '/voice-audio/' . $aid . '-' . self::audioToken((int)$aid) . '.' . strtolower(pathinfo($f, PATHINFO_EXTENSION)); self::linkAudio($aid, $f); }
    $var = ["origination_uuid=$uuid", 'origination_caller_id_number=' . (self::set('caller_id') ?: '0000'), 'origination_caller_id_name=DutyFreeBD', 'originate_timeout=' . (int)self::set('ring_timeout', '30'), 'ignore_early_media=true',
      "vc_id=$id", "vc_audio='$url'", "vc_hook='" . self::baseUrl() . '/webhooks/voice?k=' . self::hookToken() . "'", 'vc_dtmf=' . ($c->dtmf_on ? '1' : '0'), 'vc_agent=' . (self::set('agent_ext') ?: '101'), 'vc_rec=' . self::recName($id, $row->phone, $uuid)];
    if (self::set('direct', '0') === '1' && $pp) { // an audio file already on the PBX (Recordings page): play it straight into the call, no dialplan, no download
      $cmd = 'originate {' . implode(',', array_merge(array_filter($var, fn($x) => !str_starts_with($x, 'vc_')), ['hangup_after_bridge=true'])) . '}sofia/gateway/' . self::set('gateway') . '/' . self::dialNumber($row->phone) . ' &playback(' . $pp . ')';
    } elseif (!$pp && !$c->dtmf_on && ($lp = self::pbxFetch($url))) { // 21 Nov 2026: this PBX has no http_cache, so the dialplan could not fetch the audio and hung up the moment the customer answered; the PBX's own http_get downloads it and the local file is played (same way the order-confirm call works)
      $cmd = 'originate {' . implode(',', array_merge(array_filter($var, fn($x) => !str_starts_with($x, 'vc_')), ['hangup_after_bridge=true'])) . '}sofia/gateway/' . self::set('gateway') . '/' . self::dialNumber($row->phone) . ' &playback(' . $lp . ')';
    } elseif (self::set('direct', '0') === '1' && !$pp) { // no dialplan: the call is answered and the audio is played straight into it, then it hangs up
      // this PBX has no http_cache module, so the audio is fetched into /tmp on the PBX first (over the same ESL link), then played from there
      $local = '/tmp/vc_' . substr(md5($url), 0, 16) . '.wav';
      self::esl('system find /tmp -maxdepth 1 -name "vc_*.wav" -mmin +120 -delete', 15);
      [$ok0, $o0] = self::esl('system test -s ' . $local . ' && echo HAVE', 15);
      if (!($ok0 && str_contains($o0, 'HAVE'))) {
        self::esl('system curl -sSLk -m 20 -o ' . $local . ' ' . escapeshellarg($url), 30);
        self::esl('system test -s ' . $local . ' || wget -q --no-check-certificate -T 20 -O ' . $local . ' ' . escapeshellarg($url), 30);
        self::esl('system test -s ' . $local . ' || python3 -c "import ssl,urllib.request as u;c=ssl._create_unverified_context();open(\'' . $local . '\',\'wb\').write(u.urlopen(\'' . $url . '\',context=c,timeout=20).read())"', 40);
        [$ok1, $o1] = self::esl('system test -s ' . $local . ' && echo HAVE', 15);
        if (!($ok1 && str_contains($o1, 'HAVE'))) return ['failed', 'The PBX could not download the voice audio (curl missing or the site is not reachable from the PBX).', $uuid];
      }
      $cmd = 'originate {' . implode(',', array_merge(array_filter($var, fn($x) => !str_starts_with($x, 'vc_')), ['hangup_after_bridge=true'])) . '}sofia/gateway/' . self::set('gateway') . '/' . self::dialNumber($row->phone) . ' &playback(' . $local . ')';
    } else
      $cmd = 'originate {' . implode(',', $var) . '}sofia/gateway/' . self::set('gateway') . '/' . self::dialNumber($row->phone) . ' ' . (self::set('dialplan_ext') ?: (string)env('PBX_DESTINATION', 'voice_offer')) . ' XML ' . (self::set('context') ?: (string)env('PBX_CONTEXT', 'public'));
    [$ok, $out] = self::esl($cmd, (int)self::set('ring_timeout', '30') + 15); if (!$ok) return ['failed', $out, $uuid];
    if (str_starts_with($out, '+OK')) { $job = trim(substr($out, 3)); if ($job !== '') self::$lastJob = $job; return ['answered', '', $uuid]; }
    $cause = trim(preg_replace('/^-ERR\s*/', '', $out)); $u = strtoupper($cause);
    $st = str_contains($u, 'BUSY') ? 'busy' : (preg_match('/NO_ANSWER|NO_USER_RESPONSE|ORIGINATOR_CANCEL|RECOVERY_ON_TIMER/', $u) ? 'not_answered' : 'failed');
    return [$st, $cause, $uuid];
  }
  /** Downloads an audio URL into the PBX with its own http_get and returns the local file path (null when it fails). */
  private static function pbxFetch(string $url): ?string { [$ok, $out] = self::esl('http_get ' . $url, 30); $lp = trim((string)$out); return $ok && preg_match('~^/[\w./-]+\.wav$~', $lp) ? $lp : null; }
  /** Public signed URL of an audio file (what the PBX or the uploader fetches). */
  public static function publicUrl(string $f): string { $aid = self::audioId($f); self::linkAudio($aid, $f); return self::baseUrl() . '/voice-audio/' . $aid . '.' . strtolower(pathinfo($f, PATHINFO_EXTENSION)) . '?t=' . self::audioToken((int)$aid); }
  public static ?string $lastJob = null;
  public static function recName($id, string $phone, string $uuid): string { return preg_replace('/[^A-Za-z0-9_\-]/', '', 'voiceoffer_' . ($uuid ?: $id) . '_' . $phone . '_' . now('Asia/Dhaka')->format('YmdHis')) . '.mp3'; }
  private static function uuid(): string { $b = random_bytes(16); $b[6] = chr(ord($b[6]) & 0x0f | 0x40); $b[8] = chr(ord($b[8]) & 0x3f | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)); }
  private static function audioId(string $f): string { return (string)(hexdec(substr(md5(basename($f)), 0, 7))); }
  private static function linkAudio(string $id, string $f): void { Cache::put('vcaudio.' . $id, $f, now()->addDay()); }
  public static function audioFile(int $id): ?string { $f = Cache::get('vcaudio.' . $id); if (!$f) { foreach (glob(storage_path('app/voice/*.wav')) ?: [] as $x) if (self::audioId($x) === (string)$id) { $f = $x; break; } if (!$f) foreach (glob(storage_path('app/voicecamp/*')) ?: [] as $x) if (self::audioId($x) === (string)$id) { $f = $x; break; } } return $f && is_file($f) ? $f : null; }


  /** Admin "Test Call": rings ONE number with a sample offer; creates no offer and touches no customer. */
  public static function testCall(object $c, string $phone, ?string $product = null): array {
    $p = self::norm($phone); if (!self::validPhone($p)) return [false, 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
    $row = (object)['id' => 0, 'phone' => $p, 'name' => 'Test', 'product_name' => $product ?: 'Patron Nano White Special', 'discount_value' => $c->discount_value, 'customer_id' => null];
    $aid = DB::table('voice_call_attempts')->insertGetId(['vc_id' => 0, 'campaign_id' => $c->id, 'phone' => $p, 'attempt' => 1, 'started_at' => now(), 'result' => 'calling', 'test' => true, 'created_at' => now(), 'updated_at' => now()]);
    [$st, $cause, $uuid] = self::originate($c, $row);
    DB::table('voice_call_attempts')->where('id', $aid)->update(['pbx_call_id' => $uuid ?: null, 'pbx_job_uuid' => self::$lastJob, 'recording_name' => self::recName($row->id ?? 0, $row->phone, $uuid), 'error' => in_array($st, ['failed', 'busy', 'not_answered']) ? mb_substr($cause, 0, 250) : null, 'result' => $st, 'cause' => mb_substr($cause, 0, 60), 'updated_at' => now()]); self::$lastJob = null;
    return [$st === 'answered', $st === 'answered' ? 'Test call was answered.' : 'Test call result: ' . $st . ($cause ? ' — ' . $cause : '') . '.'];
  }

  /** Pre-flight rules for ONE call (calling hours, opt-out, cooldown). */
  public static function canCallNow(object $c): bool {
    $now = now('Asia/Dhaka'); $t = $now->format('H:i'); if ($t < $c->call_start_time || $t >= $c->call_end_time) return false;
    if ($c->start_date && $now->toDateString() < substr((string)$c->start_date, 0, 10)) return false; if ($c->end_date && $now->toDateString() > substr((string)$c->end_date, 0, 10)) return false; return true;
  }
  /** 21 Nov 2026 (owner): a customer is called from the time of day they placed their last order, never outside the campaign's calling hours (an order time outside the window means the window start). */
  public static function orderTimeReached(object $c, object $r): bool {
    $now = now('Asia/Dhaka')->format('H:i'); $from = $c->call_start_time;
    if ($r->last_order_at) { $ot = \Carbon\Carbon::parse($r->last_order_at, 'UTC')->timezone('Asia/Dhaka')->format('H:i'); if ($ot >= $c->call_start_time && $ot < $c->call_end_time) $from = $ot; }
    return $now >= $from;
  }
  /** Customers who answered an offer call and then placed an order (any order made after the answered call, cancelled ones left out): the feedback list. */
  public static function orderedAfterCall(int $limit = 200): array {
    return DB::select("select v.id as vid, c.name as campaign, v.name, v.phone, v.answered_at, v.converted, v.used_discount, o.id as order_id, o.invoice, o.created_at as order_at, o.total, o.status from voice_campaign_customers v join voice_campaigns c on c.id = v.campaign_id join orders o on right(o.phone, 11) = v.phone and o.created_at >= v.answered_at and o.created_at <= v.answered_at + interval '7 days' where v.answered_at is not null and o.status not in ('Cancel','Incomplete') order by o.created_at desc limit " . (int)$limit);
  }
  /** Daily call sheet across all campaigns (real calls only, Dhaka days). */
  public static function dailySheet(int $days = 30): array {
    $rows = DB::select("select (started_at at time zone 'UTC' at time zone 'Asia/Dhaka')::date as d, count(*) as calls, count(distinct phone) as people, sum(case when result = 'answered' then 1 else 0 end) as ans, sum(case when result in ('not_answered','busy') then 1 else 0 end) as noans, sum(case when result = 'failed' then 1 else 0 end) as failed from voice_call_attempts where test = false and started_at >= ? group by 1 order by 1 desc", [now('Asia/Dhaka')->subDays($days - 1)->startOfDay()->utc()]);
    $by = DB::select("select (a.started_at at time zone 'UTC' at time zone 'Asia/Dhaka')::date as d, coalesce(c.name,'-') as name, count(*) as calls from voice_call_attempts a left join voice_campaigns c on c.id = a.campaign_id where a.test = false and a.started_at >= ? group by 1,2 order by 1 desc, 3 desc", [now('Asia/Dhaka')->subDays($days - 1)->startOfDay()->utc()]);
    $m = []; foreach ($by as $b) $m[$b->d][] = $b->name . ': ' . $b->calls; return [$rows, $m];
  }
  public static function calledToday(int $cid): int { return (int)DB::table('voice_call_attempts')->where('campaign_id', $cid)->where('test', false)->where('started_at', '>=', now('Asia/Dhaka')->startOfDay()->utc())->count(); }

  /** Place the call for one campaign customer and record the result. */
  public static function dial(object $c, object $row, bool $test = false): array {
    $att = $row->call_attempts + 1; if (!$test && DB::table('voice_campaign_customers')->where('id', $row->id)->where('call_status', 'calling')->where('updated_at', '>', now()->subMinutes(3))->exists()) return ['calling', 'duplicate blocked']; DB::table('voice_campaign_customers')->where('id', $row->id)->update(['call_status' => 'calling', 'call_attempts' => $att, 'called_at' => now(), 'updated_at' => now()]);
    $aid = DB::table('voice_call_attempts')->insertGetId(['vc_id' => $row->id, 'campaign_id' => $c->id, 'customer_id' => $row->customer_id, 'phone' => $row->phone, 'attempt' => $att, 'started_at' => now(), 'result' => 'calling', 'test' => $test, 'created_at' => now(), 'updated_at' => now()]);
    [$st, $cause, $uuid] = self::originate($c, $row);
    DB::table('voice_call_attempts')->where('id', $aid)->update(['pbx_call_id' => $uuid ?: null, 'pbx_job_uuid' => self::$lastJob, 'recording_name' => self::recName($row->id ?? 0, $row->phone, $uuid), 'error' => in_array($st, ['failed', 'busy', 'not_answered']) ? mb_substr($cause, 0, 250) : null, 'result' => $st, 'cause' => mb_substr($cause, 0, 60), 'updated_at' => now()]); self::$lastJob = null;
    if ($st === 'answered') { /* the PBX script reports answer / digit / hangup through the webhook; mark answered even if its first event is late */ self::onAnswered($row->id, $aid, $uuid); return [$st, $cause]; }
    $retry = $c->retry_on && $att < (int)$c->retry_limit && in_array($st, ['not_answered', 'busy', 'failed']);
    DB::table('voice_campaign_customers')->where('id', $row->id)->update(['call_status' => $st, 'pbx_call_id' => $uuid ?: null, 'next_attempt_at' => $retry ? now()->addHours(max(1, (int)$c->retry_gap_hours)) : null, 'updated_at' => now()]);
    return [$st, $cause];
  }

  public static function onAnswered(int $vcid, int $aid, string $uuid = ''): void {
    $row = DB::table('voice_campaign_customers')->find($vcid); if (!$row) return; $c = DB::table('voice_campaigns')->find($row->campaign_id); if (!$c) return;
    DB::table('voice_call_attempts')->where('id', $aid)->update(['answered_at' => now(), 'result' => 'answered', 'updated_at' => now()]);
    if ($row->answered_at) return;
    $exp = $c->expiry_date ? \Carbon\Carbon::parse($c->expiry_date, 'Asia/Dhaka')->endOfDay()->utc() : now()->addDays(max(1, (int)$c->validity_days));
    DB::table('voice_campaign_customers')->where('id', $vcid)->update(['call_status' => in_array($row->call_status, ['interested', 'transferred', 'opted_out', 'accepted']) ? $row->call_status : 'answered', 'answered_at' => now(), 'offer_status' => $row->offer_status === 'scheduled' ? 'active' : $row->offer_status, 'offer_expires_at' => $exp, 'next_attempt_at' => null, 'pbx_call_id' => $uuid ?: $row->pbx_call_id, 'updated_at' => now()]);
    $cu = DB::table('customers')->find($row->customer_id);
    if ($c->sms_follow && $cu && ($cu->promo_sms ?? true) && Sms::configured()) { $row2 = DB::table('voice_campaign_customers')->find($vcid); Sms::queue($row->phone, self::render(trim((string)$c->sms_text) !== '' ? $c->sms_text : self::SMS, ['{product}' => $row->product_name, '{pct}' => self::pct((float)$row->discount_value), '{date}' => \Carbon\Carbon::parse($row2->offer_expires_at, 'UTC')->timezone('Asia/Dhaka')->format('d M Y'), '{name}' => (string)$row->name]), 'voice_offer'); }
  }

  /** Called by the scheduler worker: top-up enrolment once a day, then dial what is due. */
  // 21 Nov 2026: the "not before the customer's own order time" rule was applied AFTER taking the first 60 rows, so customers whose order time had not come yet filled that window and the ones already due were never reached (~2 calls a minute); the rule is now part of the query.
  public static function tick(int $max = 6): void {
    if (!self::on() || !(self::set('esl_host') ?: env('PBX_ESL_HOST'))) return;
    $lock = Cache::lock('vc_tick', 90); if (!$lock->get()) return;
    try {
      $t0 = time();
      // calls the PBX never reported on are closed as unanswered
      foreach (DB::table('voice_campaign_customers')->where('call_status', 'calling')->where('updated_at', '<', now()->subMinutes(3))->get() as $r) { $cc = DB::table('voice_campaigns')->find($r->campaign_id); $retry = $cc && $cc->retry_on && $r->call_attempts < (int)$cc->retry_limit;
        DB::table('voice_campaign_customers')->where('id', $r->id)->update(['call_status' => 'not_answered', 'next_attempt_at' => $retry ? now()->addHours(max(1, (int)$cc->retry_gap_hours)) : null, 'updated_at' => now()]); }
      DB::table('voice_campaign_customers')->where('offer_status', 'active')->where('offer_expires_at', '<', now())->update(['offer_status' => 'expired', 'updated_at' => now()]);
      foreach (DB::table('voice_campaigns')->where('status', 'active')->get() as $c) {
        if ($c->end_date && now('Asia/Dhaka')->toDateString() > substr((string)$c->end_date, 0, 10)) { DB::table('voice_campaigns')->where('id', $c->id)->update(['status' => 'completed', 'updated_at' => now()]); continue; }
        if (self::set('enrolled_' . $c->id) !== now('Asia/Dhaka')->toDateString()) self::enroll($c);
        if (!self::canCallNow($c)) continue; $left = (int)$c->daily_limit - self::calledToday($c->id); if ($left <= 0) continue;
        $due = DB::table('voice_campaign_customers')->where('campaign_id', $c->id)->where(fn($q) => $q->where('call_status', 'pending')->orWhere(fn($w) => $w->whereIn('call_status', ['not_answered', 'busy', 'failed'])->whereNotNull('next_attempt_at')->where('next_attempt_at', '<=', now())))->whereRaw("(last_order_at is null or (last_order_at at time zone 'UTC' at time zone 'Asia/Dhaka')::time <= ?::time or (last_order_at at time zone 'UTC' at time zone 'Asia/Dhaka')::time < ?::time or (last_order_at at time zone 'UTC' at time zone 'Asia/Dhaka')::time >= ?::time)", [now('Asia/Dhaka')->format('H:i'), $c->call_start_time, $c->call_end_time])->orderByRaw('last_order_at asc nulls last, id asc')->limit(60)->get()->filter(fn($r) => self::orderTimeReached($c, $r))->take(min($left, max(1, $max)));
        foreach ($due as $r) {
          if (time() - $t0 > 50) return;
          $cu = DB::table('customers')->find($r->customer_id); if (!$cu || $cu->blocked || !($cu->promo_call ?? true) || self::optedOut($r->phone)) { DB::table('voice_campaign_customers')->where('id', $r->id)->update(['call_status' => 'opted_out', 'offer_status' => 'void', 'skip_reason' => 'Calls not allowed', 'updated_at' => now()]); continue; }
          $pr = DB::table('products')->find($r->product_id); if (!$pr || !$pr->published || (int)$pr->stock <= 0) { DB::table('voice_campaign_customers')->where('id', $r->id)->update(['call_status' => 'failed', 'offer_status' => 'void', 'skip_reason' => 'Product unavailable', 'next_attempt_at' => null, 'updated_at' => now()]); continue; }
          // 21 Nov 2026: one call used to block the worker until the customer answered or the ring timed out (up to ~30s), so only 1-2 calls started per minute; every call now runs in its own background process and all of them ring together
          if (!self::dialBackground((int)$r->id)) self::dial($c, $r);
        }
      }
    } finally { $lock->release(); }
  }

  /** 21 Nov 2026: the shared worker only comes round every ~3 minutes (all its jobs plus a 30 s pause), which capped the campaign at ~2 calls a minute. A small dedicated loop (voice:loop) now starts one call every 10 s = 6 a minute; the worker only makes sure the loop is alive and falls back to the old per-cycle dialling when it cannot start it. */
  public static function ensureLoop(): void {
    if (!self::on()) return;
    $hb = (int)Cache::get('vc_loop_hb', 0); if (time() - $hb < 45) return;
    try { Cache::put('vc_loop_hb', time(), 300); @exec('nohup php ' . escapeshellarg(base_path('artisan')) . ' voice:loop > /dev/null 2>&1 &', $o, $rc); if ($rc === 0) return; } catch (\Throwable $e) {}
    self::tick();
  }

  private static function dialBackground(int $vcid): bool {
    try { $cmd = 'nohup php ' . escapeshellarg(base_path('artisan')) . ' voice:dial ' . $vcid . ' > /dev/null 2>&1 &'; @exec($cmd, $o, $rc); return $rc === 0; } catch (\Throwable $e) { return false; }
  }

  /** Configurable DTMF map: digit => [action, label, enabled]. Digit 9 is always the opt-out. */
  public static function dtmfMap(): array {
    $d = ['1' => ['interested', 'Interested', 1], '2' => ['agent', 'Speak to agent', 1], '9' => ['optout', 'Do Not Call / Opt-Out', 1]];
    $c = json_decode(self::set('dtmf_map'), true); if (is_array($c)) foreach ($c as $k => $v) if (is_array($v) && isset($v[0])) $d[(string)$k] = [(string)$v[0], (string)($v[1] ?? ''), (int)($v[2] ?? 1)];
    $d['9'][0] = 'optout'; $d['9'][2] = 1; return $d;
  }
  public static function optedOut(string $phone): bool { return DB::table('voice_optouts')->where('phone', self::norm($phone))->exists(); }
  public static function optOut(string $phone, ?int $cid, ?string $callId): void {
    $p = self::norm($phone); try { DB::table('voice_optouts')->insert(['customer_id' => $cid, 'phone' => $p, 'opted_out_at' => now(), 'source' => 'voice_offer', 'call_id' => $callId, 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}
    if ($cid) DB::table('customers')->where('id', $cid)->update(['promo_call' => false, 'updated_at' => now()]);
  }
  /** PBX webhook: answered / digit / hangup. The raw payload is always kept. */
  public static function hook(array $d): array {
    unset($d['k']); try { $oc = \App\Support\OrderCall::hook($d); if ($oc !== null) return $oc; } catch (\Throwable $e) { Log::warning('order call hook: ' . $e->getMessage()); }
    $uuid = (string)($d['uuid'] ?? $d['call_id'] ?? ''); $a = $uuid !== '' ? DB::table('voice_call_attempts')->where('pbx_call_id', $uuid)->orderByDesc('id')->first() : null;
    if (!$a) { Log::warning('voice hook: unknown call', ['uuid' => $uuid]); return ['ok' => false, 'error' => 'unknown call']; }
    $log = json_decode((string)($a->webhook_payload ?? ''), true) ?: []; $log[] = ['at' => now()->toIso8601String(), 'data' => $d]; $log = array_slice($log, -30);
    DB::table('voice_call_attempts')->where('id', $a->id)->update(['webhook_payload' => json_encode($log, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    $ev = (string)($d['ev'] ?? $d['event'] ?? ''); $row = DB::table('voice_campaign_customers')->find($a->vc_id);
    if (!empty($d['cause']) && !in_array(strtoupper((string)$d['cause']), ['NORMAL_CLEARING'], true)) Log::info('voice hook carrier cause', ['phone' => $a->phone, 'cause' => $d['cause']]);
    if ($ev === 'answered') { if ($row) self::onAnswered($row->id, $a->id, $uuid); else DB::table('voice_call_attempts')->where('id', $a->id)->update(['answered_at' => now(), 'result' => 'answered', 'updated_at' => now()]); }
    elseif ($ev === 'digit') {
      $g = substr((string)($d['digit'] ?? ''), 0, 1); DB::table('voice_call_attempts')->where('id', $a->id)->update(['digit' => $g, 'updated_at' => now()]);
      $m = self::dtmfMap()[$g] ?? null; if (!$m || !$m[2]) return ['ok' => true];
      if ($m[0] === 'optout') { self::optOut($a->phone, $a->customer_id, $uuid); if ($row) DB::table('voice_campaign_customers')->where('id', $row->id)->update(['opted_out' => true, 'call_status' => 'opted_out', 'offer_status' => 'void', 'updated_at' => now()]); return ['ok' => true]; }
      if (!$row) return ['ok' => true];
      if ($m[0] === 'interested') DB::table('voice_campaign_customers')->where('id', $row->id)->update(['interested' => true, 'call_status' => $row->converted ? 'accepted' : 'interested', 'updated_at' => now()]);
      elseif ($m[0] === 'agent') DB::table('voice_campaign_customers')->where('id', $row->id)->update(['transferred' => true, 'call_status' => $row->converted ? 'accepted' : 'transferred', 'updated_at' => now()]);
    } elseif ($ev === 'hangup') {
      $dur = max(0, (int)($d['duration'] ?? 0)); $final = isset($d['billsec']) && (int)$d['billsec'] > 0 ? (int)$d['billsec'] : null; $rec = ($d['recording'] ?? null) ? mb_substr((string)$d['recording'], 0, 250) : ($a->recording_ref ?? null);
      DB::table('voice_call_attempts')->where('id', $a->id)->update(['duration' => $dur, 'approx_duration' => $dur, 'final_duration' => $final ?? $a->final_duration ?? null, 'ended_at' => now(), 'recording_ref' => $rec, 'updated_at' => now()]);
      if ($row) DB::table('voice_campaign_customers')->where('id', $row->id)->update(['duration' => $dur, 'updated_at' => now()]);
    }
    return ['ok' => true];
  }
  /** Connection test from this server: TCP, auth, and a harmless command. */
  public static function pbxTest(): array {
    $h = self::set('esl_host') ?: (string)env('PBX_ESL_HOST', ''); $port = (int)(self::set('esl_port') ?: env('PBX_ESL_PORT', 8021)); $out = ['host' => $h, 'port' => $port];
    $fp = @fsockopen($h ?: 'invalid', $port, $en, $es, 6); $out['tcp'] = (bool)$fp; if (!$fp) { $out['error'] = $es ?: 'timeout'; return $out; } fclose($fp);
    [$ok, $r] = self::esl('status', 15); $out['auth_and_command'] = $ok; $out['response'] = $ok ? mb_substr($r, 0, 200) : $r;
    if ($ok) { $m = []; foreach (['mod_http_cache', 'mod_httapi', 'mod_curl', 'mod_lua', 'mod_flite', 'mod_tts_commandline'] as $x) { [, $v] = self::esl('module_exists ' . $x, 10); $m[$x] = trim($v); } $out['modules'] = $m; [, $g] = self::esl('show channels count', 10); $out['channels'] = mb_substr(trim($g), 0, 80); $t = []; foreach (['echo SYSTEM_OK' => 'echo', 'command -v curl' => 'curl', 'command -v wget' => 'wget', 'command -v python3' => 'python3', 'id -un' => 'user'] as $c => $k) { [, $v] = self::esl('system ' . $c, 10); $t[$k] = mb_substr(trim($v), 0, 80); } $out['shell'] = $t; }
    return $out;
  }

  // ---------- offer at checkout
  /** Active offers for a phone (also the offer already used by $exOrder, so editing that order keeps its discount). */
  public static function active(string $phone, ?int $ex = null): array {
    $p = self::norm($phone); if (!$p) return [];
    return DB::table('voice_campaign_customers as v')->join('voice_campaigns as c', 'c.id', '=', 'v.campaign_id')->where('v.phone', $p)
      ->where(fn($q) => $q->where(fn($w) => $w->where('v.offer_status', 'active')->where('v.offer_expires_at', '>', now()))->when($ex, fn($w) => $w->orWhere('v.converted_order_id', $ex)))
      ->get(['v.*', 'c.name as cname', 'c.whole_cart', 'c.reusable'])->all();
  }
  /** Best voice-offer discount for this basket (items: product_id, price, qty), or null. */
  public static function best(string $phone, array $items, float $sub, ?int $ex = null): ?array {
    $best = null; foreach (self::active($phone, $ex) as $o) {
      $base = 0.0; if ($o->whole_cart) $base = $sub; else foreach ($items as $it) if ((int)($it['product_id'] ?? 0) === (int)$o->product_id) $base += (float)$it['price'] * (int)$it['qty'];
      $amt = round($base * (float)$o->discount_value / 100, 2); if ($amt > 0 && (!$best || $amt > $best['amount'])) $best = ['amount' => $amt, 'pct' => (float)$o->discount_value, 'vcid' => (int)$o->id, 'product' => $o->product_name, 'campaign' => $o->cname];
    }
    return $best;
  }
  /** Mark the offer used once the order is saved. */
  public static function onOrder(string $phone, int $orderId, array $applied): void {
    $o = DB::table('orders')->find($orderId); if (!$o) return;
    foreach ($applied as $l) if (($l['key'] ?? '') === 'voice' && !empty($l['vcid'])) {
      $v = DB::table('voice_campaign_customers as v')->join('voice_campaigns as c', 'c.id', '=', 'v.campaign_id')->where('v.id', $l['vcid'])->first(['v.id', 'v.used_at', 'c.reusable']); if (!$v) continue;
      DB::table('voice_campaign_customers')->where('id', $v->id)->update(['converted' => true, 'converted_order_id' => $orderId, 'used_at' => now(), 'used_discount' => (float)$l['amount'], 'used_total' => (float)$o->total, 'call_status' => 'accepted', 'offer_status' => $v->reusable ? 'active' : 'used', 'updated_at' => now()]);
    }
  }
  public static function history(string $phone): array {
    return DB::table('voice_campaign_customers as v')->join('voice_campaigns as c', 'c.id', '=', 'v.campaign_id')->where('v.phone', self::norm($phone))->orderByDesc('v.id')->get(['v.*', 'c.name as cname'])->all();
  }
  /** Real call cost (26 Nov 2026): billed minutes of every non-test call (the PBX's billsec when it sent one, else the measured length) x the per-minute rate the owner saved in Voice settings. No rate saved = no money figure, minutes only; nothing is guessed. */
  public static function callCost(?int $campaignId = null, $since = null): array {
    $rate = (float)str_replace(',', '.', self::set('call_rate', '')); $out = ['calls' => 0, 'answered' => 0, 'minutes' => 0.0, 'rate' => $rate > 0 ? $rate : null, 'cost' => null];
    try {
      $q = DB::table('voice_call_attempts')->where(fn($w) => $w->whereNull('test')->orWhere('test', false))->whereNotNull('started_at')->when($campaignId, fn($w) => $w->where('campaign_id', $campaignId))->when($since, fn($w) => $w->where('started_at', '>=', $since));
      $r = $q->selectRaw('count(*) n, count(*) filter (where answered_at is not null) ans, coalesce(sum(case when answered_at is not null then coalesce(nullif(final_duration,0), duration, 0) else 0 end),0) secs')->first();
      $out['calls'] = (int)$r->n; $out['answered'] = (int)$r->ans; $out['minutes'] = round(((float)$r->secs) / 60, 2);
      if ($out['rate']) $out['cost'] = round($out['minutes'] * $out['rate'], 2);
    } catch (\Throwable $e) {}
    return $out;
  }
  public static function stats(int $cid): array {
    $b = DB::table('voice_campaign_customers')->where('campaign_id', $cid);
    $s = (clone $b)->selectRaw("count(*) sel, count(*) filter (where call_attempts>0) att, count(*) filter (where answered_at is not null) ans, count(*) filter (where call_status in ('not_answered','busy','failed') and answered_at is null and call_attempts>0) noans, count(*) filter (where interested) intr, count(*) filter (where transferred) tr, count(*) filter (where converted) used, coalesce(sum(used_total) filter (where converted),0) rev, coalesce(sum(used_discount) filter (where converted),0) disc, count(*) filter (where opted_out) oo, count(*) filter (where call_status='pending') pend")->first();
    $a = (array)$s; $a['conv'] = $a['sel'] ? round($a['used'] * 100 / $a['sel'], 1) : 0; return $a;
  }
}
