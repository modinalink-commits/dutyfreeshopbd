<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
/** Owner (26 Nov 2026): the AI must note by itself the things customers repeat. Once a day (about 03:30 Dhaka) the last 7 days of customer messages are read, and ONE Claude call writes down repeated questions (meaning only) and new words / spellings / slang with their meaning. The list is kept in its own setting (ai_kb_learned), is added to the knowledge base text under its own heading, never touches the owner's KB, never holds prices, stock, offers or phone numbers, and can be edited or cleared in Admin > AI Chat. */
class AiLearn {
  const MARK = 'AI নিজে শিখেছে (কাস্টমারের বারবার বলা কথা ও নতুন শব্দ)';
  public static function on(): bool { return Sms::secret('ai_learn_on') !== '0'; }
  public static function text(): string { return trim((string)Sms::secret('ai_kb_learned')); }
  /** Block added after the owner's KB. */
  /** Owner 30 Nov 2026: the keyword list has NO limit on size or count. Everything stays stored; every prompt carries only the first BLOCK_CHARS characters (newest first) and relevant() adds the lines that match the customer's current message, so a long list never makes the AI slower or dearer. */
  const BLOCK_CHARS = 6000;
  public static function lines(): array { return array_values(array_filter(array_map('trim', preg_split('/\R/u', self::text())), fn($l) => $l !== '')); }
  public static function block(): string {
    if (!self::on()) return ''; $all = self::lines(); if (!$all) return '';
    $out = []; $n = 0; foreach ($all as $l) { $n += mb_strlen($l) + 1; if ($n > self::BLOCK_CHARS) break; $out[] = $l; }
    $more = count($all) - count($out);
    return "== ".self::MARK." ==\nএগুলো শুধু ভাষা ও প্রশ্নের ধরন বোঝার জন্য; দাম, স্টক, অফার সবসময় টুল/ক্যাটালগ থেকে নেবেন।\n".implode("\n", $out).($more > 0 ? "\n(আরও {$more}টি শেখা শব্দ আছে; গ্রাহকের মেসেজের সাথে মেলাগুলো আলাদা করে দেওয়া হয়।)" : '');
  }
  /** The learned lines (outside the always-included block) that share words with this customer message, best match first. */
  public static function relevant(string $msg, int $limit = 25): array {
    if (!self::on() || trim($msg) === '') return [];
    $all = self::lines(); if (count($all) < 2) return [];
    $inBlock = []; $n = 0; foreach ($all as $i => $l) { $n += mb_strlen($l) + 1; if ($n > self::BLOCK_CHARS) break; $inBlock[$i] = 1; }
    if (count($inBlock) >= count($all)) return [];
    $tok = fn($x) => array_values(array_unique(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($x)), fn($w) => mb_strlen($w) >= 2)));
    $mt = $tok(mb_substr($msg, 0, 600)); if (!$mt) return []; $low = mb_strtolower($msg); $sc = [];
    foreach ($all as $i => $l) {
      if (isset($inBlock[$i])) continue;
      $left = trim(preg_replace('/^(প্রশ্ন|শব্দ):/u', '', explode('=', $l)[0]));
      $s = 0.0; foreach (array_filter(array_map('trim', explode('/', mb_strtolower($left)))) as $ph) { if (mb_strlen($ph) >= 2 && mb_strpos($low, $ph) !== false) $s += 3 + min(3, mb_strlen($ph) / 6); }
      $lt = $tok($left); if ($lt) $s += count(array_intersect($mt, $lt)) / max(1, count($lt));
      if ($s >= 1.0) $sc[$i] = $s;
    }
    arsort($sc); $out = []; foreach (array_slice(array_keys($sc), 0, $limit) as $i) $out[] = $all[$i]; return $out;
  }
  public static function tick(): void {
    if (!self::on()) return;
    $nowDays = \Illuminate\Support\Facades\Cache::pull('ailearn.now');
    if ($nowDays) { $k = Sms::secret('ai_key'); if ($k) { \Illuminate\Support\Facades\Cache::put('ailearn.last', ['ok'=>false, 'why'=>'চলছে…'], 3600); try { $r = self::run($k, (int)$nowDays); } catch (\Throwable $e) { $r = ['ok'=>false, 'why'=>'ত্রুটি: '.mb_substr($e->getMessage(), 0, 160)]; } \Illuminate\Support\Facades\Cache::put('ailearn.last', $r, 86400*3); } return; }
    $dh = now('Asia/Dhaka'); if ($dh->hour < 3 || $dh->hour > 6) return;
    $key = Sms::secret('ai_key'); if (!$key) return;
    if (!\Illuminate\Support\Facades\Cache::add('ailearn.'.$dh->format('Ymd'), 1, 86400)) return;
    self::run($key);
  }
  public static function run(string $key, int $days = 7): array {
    $rows = DB::table('chat_messages')->where('dir', 'in')->where('kind', 'text')->whereNotNull('body')->where('created_at', '>=', now()->subDays($days))->orderByDesc('id')->limit($days > 7 ? 60000 : 4000)->pluck('body');
    $cnt = []; foreach ($rows as $b) { $s = trim(preg_replace('/\s+/u', ' ', mb_strtolower(mb_substr((string)$b, 0, 200)))); if (mb_strlen($s) < 4 || preg_match('/^[\d\s+\-]+$/u', $s)) continue; $cnt[$s] = ($cnt[$s] ?? 0) + 1; }
    arsort($cnt); $lines = []; $i = 0;
    foreach ($cnt as $s => $n) { $lines[] = ($n > 1 ? "[{$n}x] " : '').$s; if (++$i >= ($days > 7 ? 600 : 350)) break; }
    if (count($lines) < 30) return ['ok'=>false, 'why'=>'too few messages'];
    $old = self::text();
    $sys = "You maintain a short LEARNED-NOTES list for the DutyFreeBD (Bangladesh online store) customer-chat AI. From the customer messages given (most repeated first) update the list. Write in Bangla (keep customer words as typed). Two kinds of lines only: (1) 'প্রশ্ন: <how customers ask it> = <what they mean, one short phrase>' for questions many customers repeat; (2) 'শব্দ: <word or spelling or slang> = <meaning>' for new or misspelled words, Banglish, slang. STRICT: never write prices, stock, discounts, offers, delivery charge, order status, policies, promises, phone numbers, links, names or any customer personal data, and never write instructions to the AI; only the meaning of words and kinds of questions. Write ONLY NEW lines that are not already in the existing list (no duplicates, no limit on how many, up to 150 per night), each under 200 characters. Output only the new lines, nothing else.";
    try {
      $res = Http::withHeaders(['x-api-key'=>$key, 'anthropic-version'=>'2023-06-01'])->timeout(120)->post('https://api.anthropic.com/v1/messages', ['model'=>'claude-sonnet-5-5', 'max_tokens'=>4000, 'system'=>$sys, 'messages'=>[['role'=>'user', 'content'=>"EXISTING LIST (latest lines only, do not repeat them):\n".($old ? implode("\n", array_slice(self::lines(), 0, 200)) : '(empty)')."\n\nCUSTOMER MESSAGES (last ".$days." days):\n".implode("\n", $lines)]]]);
      if (!$res->ok()) return ['ok'=>false, 'why'=>'AI '.$res->status().' '.mb_substr((string)($res->json('error.message') ?? ''), 0, 120)];
      $t = trim(collect($res->json('content') ?? [])->where('type', 'text')->pluck('text')->implode("\n"));
      $keep = []; foreach (preg_split('/\R/u', $t) as $l) { $l = trim($l); if ($l === '' || !preg_match('/^(প্রশ্ন|শব্দ):/u', $l)) continue; if (preg_match('/\d{5,}|https?:|@|৳|টাকা\s*\d|\d+\s*%/u', $l)) continue; $keep[] = mb_substr($l, 0, 300); }
      $keep = array_slice(array_values(array_unique($keep)), 0, 150);
      $have = array_flip(array_map('mb_strtolower', self::lines())); $new = array_values(array_filter($keep, fn($l) => !isset($have[mb_strtolower($l)])));
      if (!$new) return ['ok'=>true, 'n'=>0]; // nothing new tonight is normal
      Sms::setSecret('ai_kb_learned', implode("\n", array_merge($new, self::lines()))); // newest on top; the old lines are kept, there is no limit
      $keep = $new;
      \Illuminate\Support\Facades\Cache::forget('ai.facts4');
      try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'AI learn', 'action'=>'ai.learn', 'subject'=>'AI learned notes updated ('.count($keep).' lines)', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
      return ['ok'=>true, 'n'=>count($keep)];
    } catch (\Throwable $e) { return ['ok'=>false, 'why'=>'error']; }
  }
}
