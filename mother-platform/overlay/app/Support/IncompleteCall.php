<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Incomplete-order call (owner spec 4 Dec 2026): a website checkout that was not finished gets the same kind of PBX voice call as the
 * order-confirmation call (Event Socket originate + Bangla text-to-speech + key press). Nothing new on the PBX side.
 *  The call says what stopped the order (address missing, stock short, product unavailable, online payment not finished) and asks:
 *  1 = customer wants the order, 2 = cancel it, 3 = talk to our agent.
 *  Timing (settings, owner default): first call 10 minutes after the checkout went quiet, second call 30 minutes later, at most 2 calls.
 *  Key 1 never creates an order by itself: the checkout is marked "Confirmed on call" for staff, who create the order with the existing
 *  prefilled New Order form (server prices, stock and discount rules stay the source of truth).
 *  icv_test_only = 1 (default): only the test phone list is ever called.
 */
class IncompleteCall
{
  public static function set(string $k, string $d = ''): string { return Voice::set('icv_' . $k, $d); }
  public static function put(string $k, string $v): void { Voice::put('icv_' . $k, $v); }
  public static function ready(): bool { try { return Schema::hasTable('incomplete_calls'); } catch (\Throwable $e) { return false; } }
  public static function on(): bool { return self::set('on', '0') === '1'; }
  public static function testOnly(): bool { return self::set('test_only', '1') !== '0'; }
  public static function testPhones(): array { return array_values(array_filter(array_map(fn($p) => Voice::norm($p), preg_split('/[\s,;]+/', self::set('test_phones', OrderCall::TEST_DEFAULT)) ?: []))); }
  public static function firstDelay(): int { return max(2, min(240, (int)self::set('first_delay', '10'))); }
  public static function gap(): int { return max(5, min(720, (int)self::set('retry_gap', '30'))); }
  public static function maxAttempts(): int { return max(1, min(3, (int)self::set('max_attempts', '2'))); }

  // ---------------- what stopped the checkout (server data only)
  /** List of problems, each ['kind', 'say' (Bangla sentence for the call), 'note' (short English for staff)]. */
  public static function issues(object $i): array {
    $out = []; $addr = trim((string)($i->address ?? ''));
    if (mb_strlen($addr) < 10 || !preg_match('/\p{L}{2,}.*[\s,]/u', $addr)) $out[] = ['address', 'আপনার ডেলিভারি ঠিকানা সম্পূর্ণ দেওয়া হয়নি।', 'Address missing or incomplete'];
    $items = json_decode((string)($i->items ?? '[]'), true) ?: [];
    $ids = array_values(array_filter(array_map(fn($x) => (int)($x['id'] ?? 0), $items)));
    $prods = $ids ? DB::table('products')->whereIn('id', $ids)->get(['id', 'name', 'stock', 'category_id', 'published', 'price'])->keyBy('id') : collect();
    foreach ($items as $x) {
      $p = $prods[(int)($x['id'] ?? 0)] ?? null; $nm = trim((string)($x['name'] ?? ($p->name ?? 'পণ্য'))); $q = max(1, (int)($x['qty'] ?? 1));
      if (!$p || !$p->published || (float)$p->price <= 0) { $out[] = ['product', $nm . ' এখন পাওয়া যাচ্ছে না।', $nm . ': not available']; continue; }
      if (StockGuard::mode($p->category_id) === 'STOCK_CONTROLLED' && $p->stock !== null) {
        $s = (int)$p->stock;
        if ($s <= 0) $out[] = ['stock', $nm . ' এখন স্টকে নেই।', $nm . ': out of stock'];
        elseif ($s < $q) $out[] = ['stock', $nm . ' ' . Voice::bn((string)$q) . 'টি চেয়েছেন, কিন্তু স্টকে আছে ' . Voice::bn((string)$s) . 'টি।', $nm . ": asked $q, stock $s"];
      }
    }
    if (in_array((string)($i->pay_method ?? ''), ['bank', 'bkash', 'nagad'], true)) $out[] = ['payment', 'অনলাইন পেমেন্ট সম্পন্ন হয়নি।', 'Online payment not finished'];
    return $out;
  }

  // ---------------- script
  public static function script(object $i, array $iss): string {
    $items = json_decode((string)($i->items ?? '[]'), true) ?: [];
    $names = collect($items)->map(fn($x) => trim((string)($x['name'] ?? '')) . ' ' . Voice::bn((string)max(1, (int)($x['qty'] ?? 1))) . 'টি')->filter()->values();
    $list = $names->take(3)->implode(', ') . ($names->count() > 3 ? ' এবং আরও ' . Voice::bn((string)($names->count() - 3)) . 'টি পণ্য' : '');
    $s = 'আসসালামু আলাইকুম। আমি ডিউটি ফ্রি বিডির স্বয়ংক্রিয় অর্ডার সহকারী। আপনি আমাদের ওয়েবসাইটে ' . ($list !== '' ? $list : 'একটি অর্ডার') . ' অর্ডার শুরু করেছিলেন, কিন্তু অর্ডারটি সম্পূর্ণ হয়নি। ';
    if ($iss) $s .= 'কারণ, ' . implode(' ', array_column($iss, 1)) . ' অর্ডারটি নিতে চাইলে ১ চাপুন, আমাদের প্রতিনিধি বিষয়টি ঠিক করে অর্ডারটি কনফার্ম করবেন। ';
    else $s .= 'ডেলিভারি চার্জসহ মোট ' . Voice::bn(number_format(round((float)$i->total), 0, '', '')) . ' টাকা। অর্ডারটি কনফার্ম করতে ১ চাপুন। ';
    return $s . 'অর্ডারটি বাতিল করতে ২ চাপুন। আমাদের প্রতিনিধির সঙ্গে কথা বলতে ৩ চাপুন।';
  }
  public static function testScript(): string {
    return 'আসসালামু আলাইকুম। আমি ডিউটি ফ্রি বিডির স্বয়ংক্রিয় অর্ডার সহকারী। এটি একটি পরীক্ষামূলক কল। আপনি আমাদের ওয়েবসাইটে নমুনা পণ্য ২টি অর্ডার শুরু করেছিলেন, কিন্তু অর্ডারটি সম্পূর্ণ হয়নি। কারণ, আপনার ডেলিভারি ঠিকানা সম্পূর্ণ দেওয়া হয়নি। নমুনা পণ্য ২টি চেয়েছেন, কিন্তু স্টকে আছে ১টি। অর্ডারটি নিতে চাইলে ১ চাপুন, আমাদের প্রতিনিধি বিষয়টি ঠিক করে অর্ডারটি কনফার্ম করবেন। অর্ডারটি বাতিল করতে ২ চাপুন। আমাদের প্রতিনিধির সঙ্গে কথা বলতে ৩ চাপুন।';
  }
  const PROMPTS = [
    'retry' => 'অর্ডারটি নিতে ১ চাপুন। বাতিল করতে ২ চাপুন। প্রতিনিধির সঙ্গে কথা বলতে ৩ চাপুন।',
    'ok_clean' => 'ধন্যবাদ। আপনার অর্ডারটি কনফার্ম করার জন্য পাঠানো হয়েছে। কনফার্ম হলে এসএমএস পাবেন।',
    'ok_fix' => 'ধন্যবাদ। আমাদের প্রতিনিধি কিছুক্ষণের মধ্যে আপনাকে কল করে বিষয়টি ঠিক করে অর্ডারটি কনফার্ম করবেন।',
    'cancel' => 'ঠিক আছে। আপনার অনুরোধে অর্ডারটি বাতিল করা হয়েছে। ধন্যবাদ।',
    'agent' => 'ধন্যবাদ। আমাদের প্রতিনিধি আপনাকে কল করবেন।',
    'agent_now' => 'অনুগ্রহ করে একটু অপেক্ষা করুন, আপনাকে আমাদের প্রতিনিধির সঙ্গে যুক্ত করা হচ্ছে।',
    'none' => 'আপনার উত্তর পাওয়া যায়নি। প্রয়োজনে আমাদের হটলাইনে কল করুন। ধন্যবাদ।',
  ];

  // ---------------- eligibility
  /** null = may be called; otherwise the reason. */
  public static function eligible(object $i): ?string {
    if ($i->status !== 'open') return 'not open';
    $p = Voice::norm((string)$i->phone); if (!Voice::validPhone($p)) return 'invalid phone';
    if ((float)$i->total <= 0) return 'no amount';
    $items = json_decode((string)($i->items ?? '[]'), true) ?: []; if (!$items) return 'empty cart';
    if (collect($items)->every(fn($x) => stripos(trim((string)($x['name'] ?? '')), 'single ') === 0)) return 'Single Packet only';
    if (self::testOnly() && !in_array($p, self::testPhones(), true)) return 'test-only mode: phone is not in the test list';
    if (DB::table('customers')->whereRaw('right(phone,11) = ?', [$p])->where('blocked', true)->exists()) return 'customer is blocked';
    if (DB::table('orders')->whereRaw('right(phone,11) = ?', [$p])->where('created_at', '>=', $i->created_at)->exists()) return 'customer already ordered';
    if (DB::table('incomplete_orders')->where('phone', $i->phone)->where('status', 'open')->where('id', '>', $i->id)->exists()) return 'a newer checkout from this phone';
    return null;
  }

  // ---------------- calling (same PBX path as OrderCall)
  private static function spawn(int $id): bool {
    try { @exec('nohup php ' . escapeshellarg(base_path('artisan')) . ' incall:run ' . $id . ' > /dev/null 2>&1 &', $o, $rc); return $rc === 0; } catch (\Throwable $e) { return false; }
  }
  private static function place(string $phone, ?int $incId, int $attempt, bool $test, string $issues = ''): array {
    if (!OrderCall::pbxReady()) return ['failed', 'PBX call setup is not complete', null];
    $id = DB::table('incomplete_calls')->insertGetId(['incomplete_id' => $incId, 'attempt' => $attempt, 'phone' => $phone, 'status' => 'calling', 'issues' => $issues ?: null, 'started_at' => now(), 'test' => $test, 'created_at' => now(), 'updated_at' => now()]);
    if (!self::spawn($id)) { try { self::session($id); } catch (\Throwable $e) { report($e); } }
    return ['calling', '', $id];
  }
  public static function testCall(string $phone): array {
    $p = Voice::norm($phone); if (!in_array($p, self::testPhones(), true)) return ['failed', 'This number is not in the test list.', null];
    if (!self::ready()) return ['failed', 'Database update pending', null];
    return self::place($p, null, 1, true, 'TEST');
  }

  public static function tick(): void {
    if (!self::on() || !self::ready() || !OrderCall::pbxReady() || !Schema::hasTable('incomplete_orders')) return;
    $lock = Cache::lock('icv_tick', 90); if (!$lock->get()) return;
    try {
      $max = self::maxAttempts(); $gap = self::gap();
      foreach (DB::table('incomplete_calls')->whereIn('status', ['calling', 'answered'])->where('updated_at', '<', now()->subMinutes(4))->get() as $r) {
        $st = $r->status === 'answered' ? 'no_input' : 'no_answer';
        DB::table('incomplete_calls')->where('id', $r->id)->update(['status' => $st, 'ended_at' => now(), 'next_attempt_at' => (!$r->test && $r->attempt < $max) ? now()->addMinutes($gap) : null, 'updated_at' => now()]);
      }
      $t = now('Asia/Dhaka')->format('H:i'); if ($t < OrderCall::set('start', '10:00') || $t >= OrderCall::set('end', '22:00')) return;
      // order-confirmation calls share the PBX: stay inside the same concurrency cap
      $active = DB::table('incomplete_calls')->whereIn('status', ['calling', 'answered'])->where('updated_at', '>', now()->subMinutes(4))->count();
      try { $active += DB::table('order_call_verifications')->whereIn('status', ['calling', 'answered'])->where('updated_at', '>', now()->subMinutes(4))->count(); } catch (\Throwable $e) {}
      $cap = max(1, (int)OrderCall::set('concurrency', '2')); if ($active >= $cap) return; $t0 = time();
      $from = now()->subHours(max(1, (int)self::set('hours_back', '720'))); // owner 4 Dec: every open incomplete checkout gets the call, no switch-on cutoff
      $rows = DB::table('incomplete_orders')->where('status', 'open')->where('created_at', '>=', $from)
        ->whereRaw('coalesce(last_activity_at, created_at) <= ?', [now()->subMinutes(self::firstDelay())])->orderBy('id')->limit(200)->get();
      foreach ($rows as $i) {
        if (time() - $t0 > 40 || $active >= $cap) return;
        if (self::eligible($i) !== null) continue;
        $calls = DB::table('incomplete_calls')->where('incomplete_id', $i->id)->orderByDesc('id')->get();
        if ($calls->contains(fn($c) => in_array($c->status, ['confirmed', 'cancelled', 'agent', 'calling', 'answered'], true))) continue;
        $eng = $calls->filter(fn($c) => $c->status === 'failed' && str_starts_with((string)$c->cause, 'Voice engine')); if ($eng->count() <= 3) $calls = $calls->reject(fn($c) => $c->status === 'failed' && str_starts_with((string)$c->cause, 'Voice engine'))->values();
        $n = $calls->count(); if ($n >= $max) continue; $last = $calls->first();
        if ($last && (!$last->next_attempt_at || \Carbon\Carbon::parse($last->next_attempt_at)->isFuture())) continue;
        $p = Voice::norm((string)$i->phone);
        if (DB::table('incomplete_calls')->where('phone', $p)->whereIn('status', ['calling', 'answered'])->where('updated_at', '>', now()->subMinutes(4))->exists()) continue;
        $iss = self::issues($i);
        [$st, $cause, $id] = self::place($p, (int)$i->id, $n + 1, in_array($p, self::testPhones(), true), implode('; ', array_column($iss, 2)));
        if ($id) self::log((int)$i->id, 'call', 'AI call, attempt ' . ($n + 1) . ': ' . $st . ($iss ? ' · problems: ' . implode('; ', array_column($iss, 2)) : ' · no problem found'));
        $active++;
      }
    } finally { $lock->release(); }
  }

  /** Runs one call to the end. Same event flow as OrderCall::session, with three keys. */
  public static function session(int $rowId): void {
    @set_time_limit(200); $a = DB::table('incomplete_calls')->find($rowId); if (!$a || $a->status !== 'calling') return;
    $upd = fn(array $u) => DB::table('incomplete_calls')->where('id', $rowId)->update($u + ['updated_at' => now()]);
    $inc = $a->incomplete_id ? DB::table('incomplete_orders')->find($a->incomplete_id) : null;
    if ($a->incomplete_id && !$inc) { $upd(['status' => 'failed', 'cause' => 'checkout not found', 'ended_at' => now()]); return; }
    $iss = $inc ? self::issues($inc) : [['test', '', 'TEST']];
    $texts = ['main' => $inc ? self::script($inc, $iss) : self::testScript()] + self::PROMPTS;
    $U = []; foreach ($texts as $k => $t) { [$u, $err] = OrderCall::promptUrl($t); if (!$u) { $upd(['status' => 'failed', 'cause' => mb_substr('Voice engine: ' . $err, 0, 200), 'ended_at' => now()]); return; } $U[$k] = $u; }
    foreach ($U as $k => $u) { [$gok, $gout] = Voice::esl('http_get ' . $u, 30); $lp = trim((string)$gout); if ($gok && preg_match('~^/[\w./-]+\.wav$~', $lp)) $U[$k] = $lp; }
    $h = Voice::set('esl_host') ?: (string)env('PBX_ESL_HOST', ''); $port = (int)(Voice::set('esl_port') ?: env('PBX_ESL_PORT', 8021)); $pw = Sms::secret('vc_esl_pass') ?: (string)env('PBX_ESL_PASSWORD', '');
    $fp = @fsockopen($h, $port, $en, $es, 6); if (!$fp) { $upd(['status' => 'failed', 'cause' => 'PBX is not reachable', 'ended_at' => now()]); return; } stream_set_timeout($fp, 1);
    $send = function (string $c) use ($fp) { fwrite($fp, $c . "\n\n"); };
    $max = self::maxAttempts(); $gap = self::gap(); $test = (bool)$a->test;
    $finish = function (string $st, string $cause = '', int $dur = 0) use ($upd, $a, $max, $gap, $test) {
      $retry = !$test && $a->attempt < $max && in_array($st, ['no_answer', 'busy', 'failed', 'no_input'], true);
      $upd(['status' => $st, 'cause' => mb_substr($cause, 0, 240) ?: null, 'duration' => $dur, 'ended_at' => now(), 'next_attempt_at' => $retry ? now()->addMinutes($gap) : null]);
    };
    $xfer = trim(self::set('transfer_to', '')); // e.g. "1001 XML childcity.pbx.com.bd": live transfer on key 3; empty = agent calls back
    $uuid = (string)\Illuminate\Support\Str::uuid(); $job = (string)\Illuminate\Support\Str::uuid();
    try {
      OrderCall::frame($fp); $send('auth ' . $pw); $r = OrderCall::frame($fp); if (!$r || !str_contains(json_encode($r[0]), '+OK')) { $finish('failed', 'PBX rejected the password'); fclose($fp); return; }
      $send('event plain CHANNEL_ANSWER CHANNEL_HANGUP_COMPLETE DTMF PLAYBACK_START PLAYBACK_STOP CHANNEL_EXECUTE_COMPLETE BACKGROUND_JOB'); OrderCall::frame($fp);
      $send('filter Unique-ID ' . $uuid); OrderCall::frame($fp); $send('filter Job-UUID ' . $job); OrderCall::frame($fp);
      $ring = (int)Voice::set('ring_timeout', '30'); $caller = Voice::set('caller_id') ?: '0000';
      $send("bgapi originate {origination_uuid=$uuid,origination_caller_id_number=$caller,origination_caller_id_name=DutyFreeBD,originate_timeout=$ring,ignore_early_media=true}sofia/gateway/" . Voice::set('gateway') . '/' . Voice::dialNumber((string)$a->phone) . " &park()\nJob-UUID: $job");
      $trace = []; $deadline = time() + $ring + 130; $state = 'dialing'; $stage = 0; $waitUntil = null; $closeBy = null; $answered = false; $done = false; $cause = ''; $dur = 0; $hung = false; $transferNow = false;
      $playing = false; $skip = 0; $play = function (string $k) use ($send, $uuid, $U, &$playing) { $playing = true; $send("api uuid_broadcast $uuid {$U[$k]} aleg"); };
      while (time() < $deadline) {
        $f = OrderCall::frame($fp);
        if ($f === null) {
          if ($state === 'wait' && $waitUntil && time() >= $waitUntil) { if ($stage === 0) { $stage = 1; $state = 'play'; $waitUntil = null; $play('retry'); } else { $state = 'closing'; $closeBy = time() + 12; $waitUntil = null; $play('none'); } }
          if ($state === 'closing' && $closeBy && time() >= $closeBy) { if ($transferNow) { $send("api uuid_transfer $uuid $xfer"); $transferNow = false; $deadline = min($deadline, time() + 5); $closeBy = null; } else { $send("api uuid_kill $uuid"); $closeBy = time() + 5; } }
          continue;
        }
        if (($f[0]['Content-Type'] ?? '') !== 'text/event-plain') continue;
        $e = OrderCall::evParse($f[1]); $n = $e['Event-Name'] ?? '';
        $trace[] = ['t' => date('H:i:s'), 'ev' => $n, 'digit' => $e['DTMF-Digit'] ?? null, 'cause' => $e['Hangup-Cause'] ?? null];
        $upd(['webhook_payload' => json_encode(array_slice($trace, -40), JSON_UNESCAPED_UNICODE)]);
        if ($n === 'BACKGROUND_JOB') { $res = trim($e['_body']); if (str_starts_with($res, '-ERR')) { $cause = trim(preg_replace('/^-ERR\s*/', '', $res)); break; } }
        elseif ($n === 'CHANNEL_ANSWER' && !$answered) { $answered = true; $upd(['status' => 'answered', 'answered_at' => now()]); $state = 'play'; usleep(400000); $play('main'); }
        elseif ($n === 'PLAYBACK_STOP') {
          $playing = false; if ($skip > 0) { $skip--; continue; }
          if ($state === 'play') { $state = 'wait'; $waitUntil = time() + 7; }
          elseif ($state === 'closing') { if ($transferNow) { $send("api uuid_transfer $uuid $xfer"); $transferNow = false; $deadline = min($deadline, time() + 5); } else $send("api uuid_kill $uuid"); }
        }
        elseif ($n === 'DTMF' && !$done) {
          $g = substr((string)($e['DTMF-Digit'] ?? ''), 0, 1); if (!in_array($g, ['1', '2', '3'], true)) continue;
          $done = true; $upd(['digit' => $g]); $skip = $playing ? 1 : 0; $send("api uuid_break $uuid all"); $state = 'closing'; $closeBy = time() + 16; $waitUntil = null;
          if ($g === '1') $play(array_filter($iss, fn($x) => $x[0] !== 'test') ? 'ok_fix' : ($inc ? 'ok_clean' : 'ok_fix'));
          elseif ($g === '2') $play('cancel');
          else { if ($xfer !== '') { $transferNow = true; $closeBy = time() + 20; $play('agent_now'); } else $play('agent'); }
          self::apply(DB::table('incomplete_calls')->find($rowId), $g, $iss, $xfer !== '');
        }
        elseif ($n === 'CHANNEL_HANGUP_COMPLETE') { $hung = true; $cause = $e['Hangup-Cause'] ?? ''; $dur = (int)($e['variable_billsec'] ?? 0); break; }
      }
      if (!$hung && !$transferNow && !($done && $xfer !== '' && ($a2 = DB::table('incomplete_calls')->find($rowId)) && $a2->digit === '3')) { $send("api uuid_kill $uuid"); usleep(300000); }
      if ($done) $upd(['ended_at' => now(), 'duration' => $dur]);
      elseif ($answered) $finish('no_input', $cause, $dur);
      else { $u = strtoupper($cause); $finish(str_contains($u, 'BUSY') ? 'busy' : (preg_match('/NO_ANSWER|NO_USER_RESPONSE|ORIGINATOR_CANCEL|RECOVERY_ON_TIMER|NORMAL_CLEARING/', $u) ? 'no_answer' : 'failed'), $cause ?: 'no answer from the PBX', $dur); }
    } catch (\Throwable $e) { Log::warning('incomplete call session: ' . $e->getMessage()); $finish('failed', 'call session error'); }
    @fclose($fp);
  }

  /** Key 1, 2 or 3. Idempotent. Nothing is converted into an order here. */
  private static function apply(object $a, string $g, array $iss, bool $live): void {
    $st = ['1' => 'confirmed', '2' => 'cancelled', '3' => 'agent'][$g];
    DB::table('incomplete_calls')->where('id', $a->id)->update(['status' => $st, 'next_attempt_at' => null, 'ended_at' => now(), 'updated_at' => now()]);
    if (!$a->incomplete_id) return; // owner test call
    $i = DB::table('incomplete_orders')->find($a->incomplete_id); if (!$i) return;
    $probs = implode('; ', array_column(array_filter($iss, fn($x) => $x[0] !== 'test'), 2));
    if ($g === '2') {
      if ($i->status === 'open') DB::table('incomplete_orders')->where('id', $i->id)->update(['status' => 'archived', 'updated_at' => now()]);
      self::log((int)$i->id, 'status', 'Customer pressed 2 on the AI call: cancelled. Status: open -> archived', $i->status, 'archived');
    } elseif ($g === '1') {
      self::log((int)$i->id, 'call', 'Customer pressed 1 on the AI call: WANTS THE ORDER.' . ($probs ? ' Fix first: ' . $probs . '.' : '') . ' Create the order from this checkout.');
      self::alert($i, 'wants the order' . ($probs ? ' (fix: ' . $probs . ')' : ''));
    } else {
      self::log((int)$i->id, 'call', 'Customer pressed 3 on the AI call: wants to talk to an agent' . ($live ? ' (call transferred)' : ' (call back needed)') . '.' . ($probs ? ' Problems: ' . $probs . '.' : ''));
      self::alert($i, 'asked for an agent' . ($live ? ' (transferred)' : ' · call back'));
    }
  }
  private static function alert(object $i, string $what): void {
    try { DeployHealth::raise('incall_' . $i->id, 'medium', 'Orders', 'Incomplete checkout: customer ' . $what, 'Phone ' . $i->phone . ' · ৳' . number_format((float)$i->total) . '. The customer answered the AI call for an unfinished website checkout.', 'Customer reply on the incomplete-order call.', 'Open Orders → Incomplete, call the customer if needed and create the order from this checkout.'); } catch (\Throwable $e) {}
  }
  private static function log(int $incId, string $kind, string $body, ?string $old = null, ?string $new = null): void {
    try { DB::table('incomplete_activity')->insert(['incomplete_id' => $incId, 'user_id' => null, 'user_name' => 'AI call', 'kind' => $kind, 'old_value' => $old, 'new_value' => $new, 'body' => mb_substr($body, 0, 1000), 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}
  }

  /** Latest call state for the incomplete list: [text, tone] or null. */
  public static function chip(object $i): ?array {
    try {
      if (!self::ready()) return null; $c = DB::table('incomplete_calls')->where('incomplete_id', $i->id)->orderByDesc('id')->first(); if (!$c) return null;
      $m = ['confirmed' => ['Call: wants order', 'ok'], 'cancelled' => ['Call: cancelled', 'bad'], 'agent' => ['Call: wants agent', 'warn'], 'calling' => ['Calling now', 'live'], 'answered' => ['Calling now', 'live'], 'no_input' => ['Call: no key', 'wait'], 'no_answer' => ['Call: no answer', 'wait'], 'busy' => ['Call: busy', 'wait'], 'failed' => ['Call failed', 'bad']];
      return $m[$c->status] ?? null;
    } catch (\Throwable $e) { return null; }
  }
  /** Compact call history for the incomplete list: "AI calls 2 · last 08:02 PM · no key" with a per-attempt tooltip. HTML, already escaped. */
  public static function badge(object $i): string {
    try {
      if (!self::ready()) return '';
      $cs = DB::table('incomplete_calls')->where('incomplete_id', $i->id)->where('test', false)->orderBy('id')->get(); if ($cs->isEmpty()) return '';
      $lab = ['confirmed' => ['wants order', '#15803D'], 'cancelled' => ['cancelled', '#B91C1C'], 'agent' => ['wants agent', '#B45309'], 'calling' => ['calling now', '#1D4ED8'], 'answered' => ['calling now', '#1D4ED8'], 'no_input' => ['picked up, no key', '#B45309'], 'no_answer' => ['no answer', '#6B7280'], 'busy' => ['busy', '#6B7280'], 'failed' => ['failed', '#B91C1C']];
      $tm = fn($t) => \Carbon\Carbon::parse($t)->timezone('Asia/Dhaka')->format('d M h:i A');
      $tip = []; foreach ($cs as $c) { $tip[] = '#' . $c->attempt . ' ' . $tm($c->started_at ?: $c->created_at) . ' - ' . ($lab[$c->status][0] ?? $c->status) . ($c->duration ? ' (' . (int)$c->duration . 's)' : ''); }
      $l = $cs->last(); [$t, $col] = $lab[$l->status] ?? [$l->status, '#6B7280'];
      $max = max(1, (int)self::set('max_attempts', '2')); $nx = '';
      if (in_array($l->status, ['no_input', 'no_answer', 'busy'], true) && $cs->count() < $max && $l->next_attempt_at && $i->status === 'open') $nx = ' · next ' . $tm($l->next_attempt_at);
      return '<div title="' . e(implode("\n", $tip)) . '" style="margin-top:4px;font-size:11px;line-height:1.35;color:#374151;white-space:nowrap"><b>AI calls ' . $cs->count() . '/' . $max . '</b><br><span style="color:' . $col . ';font-weight:600">' . e($t) . '</span> · ' . e($tm($l->started_at ?: $l->created_at)) . e($nx) . '</div>';
    } catch (\Throwable $e) { return ''; }
  }
}
