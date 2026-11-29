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
  public static function ready(): bool { static $ok = null, $at = 0; if ($ok === true || time() - $at < 60) return (bool)$ok; $at = time(); try { $ok = \Illuminate\Support\Facades\Schema::hasTable('ai_learn_candidates'); } catch (\Throwable $e) { $ok = false; } return (bool)$ok; }
  /** Hour of the day (Asia/Dhaka) the nightly run may start; setting ai_learn_hour, default 3. The run is tried inside a 4-hour window. */
  public static function hour(): int { $h = Sms::secret('ai_learn_hour'); return ($h !== null && $h !== '' && ctype_digit((string)$h) && (int)$h <= 23) ? (int)$h : 3; }
  public static function tick(): void {
    if (!self::on()) return;
    $C = \Illuminate\Support\Facades\Cache::class;
    $nowDays = $C::pull('ailearn.now');
    if ($nowDays) { $k = Sms::secret('ai_key'); if ($k) { $C::put('ailearn.last', ['ok'=>false, 'why'=>'চলছে…'], 3600); try { $r = self::run($k, (int)$nowDays, true); } catch (\Throwable $e) { $r = ['ok'=>false, 'why'=>'ত্রুটি: '.mb_substr($e->getMessage(), 0, 160)]; } $C::put('ailearn.last', $r, 86400*3); } return; }
    $dh = now('Asia/Dhaka'); $h0 = self::hour(); $d = ($dh->hour - $h0 + 24) % 24; if ($d > 3) return;
    $key = Sms::secret('ai_key'); if (!$key) return;
    $day = 'ailearn.'.$dh->format('Ymd'); if ($C::get($day.'.ok')) return;
    $try = (int)$C::get($day.'.try', 0); if ($try >= 3) return;            // at most 3 attempts a night
    if (!$C::add($day.'.lock', 1, 1500)) return;                              // one attempt at a time, 25 minutes apart
    $C::put($day.'.try', $try + 1, 86400);
    try { $r = self::run($key, 7, false, $try + 1); } catch (\Throwable $e) { $r = ['ok'=>false, 'why'=>mb_substr($e->getMessage(), 0, 160)]; }
    $C::put('ailearn.last', $r, 86400*3); if (!empty($r['ok'])) $C::put($day.'.ok', 1, 86400);
  }
  /** Keeps the live list as it is now before it changes (version history). */
  public static function snapshot(string $reason, ?string $by = null): void {
    try { if (!self::ready()) return; $t = self::text(); DB::table('ai_learn_versions')->insert(['reason'=>mb_substr($reason, 0, 200), 'by'=>$by ? mb_substr($by, 0, 120) : null, 'lines'=>count(self::lines()), 'body'=>$t, 'created_at'=>now()]); } catch (\Throwable $e) {}
  }
  /** Puts approved lines on top of the live list (no duplicates). */
  public static function publish(array $lines, string $reason, ?string $by = null): int {
    $have = array_flip(array_map('mb_strtolower', self::lines())); $add = [];
    foreach ($lines as $l) { $l = trim((string)$l); if ($l === '' || isset($have[mb_strtolower($l)])) continue; $have[mb_strtolower($l)] = 1; $add[] = $l; }
    if (!$add) return 0; self::snapshot($reason, $by);
    Sms::setSecret('ai_kb_learned', implode("\n", array_merge($add, self::lines()))); \Illuminate\Support\Facades\Cache::forget('ai.facts4'); return count($add);
  }
  /** A line the AI proposed is kept only if it is a word / question meaning and holds nothing personal or factual. */
  public static function cleanLine(string $l): ?string {
    $l = trim($l); if ($l === '' || !preg_match('/^(প্রশ্ন|শব্দ):/u', $l)) return null;
    $x = strtr($l, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
    if (preg_match('/\d{5,}|https?:|@|৳|টাকা\s*\d|\d+\s*%|\[(ফোন|ইমেইল|ঠিকানা|নাম|নম্বর|কোড|লিংক|অর্ডার নং|গোপন কোড)\]/u', $x) || AiMask::hasAddress($l)) return null;
    return mb_substr($l, 0, 300);
  }
  /**
   * One learning run. Reads customer messages after the checkpoint (or the last $days days on the first / a manual run), masks every message BEFORE it leaves the server,
   * counts a repeated sentence once per conversation, asks the AI for new word / question meanings and files them in the review queue. Nothing goes live here.
   * Before the review tables exist (migration not run yet) the old behaviour is kept: new lines are added to the live list.
   */
  public static function run(string $key, int $days = 7, bool $manual = false, int $attempt = 1): array {
    $q = self::ready(); $ck = (int)(Sms::secret('ai_learn_ckpt') ?: 0); $runId = null;
    $from = (!$manual && $ck > 0) ? $ck : 0;
    $qq = DB::table('chat_messages as m')->leftJoin('chat_threads as t', 't.id', '=', 'm.thread_id')->where('m.dir', 'in')->where('m.kind', 'text')->whereNotNull('m.body');
    if ($from > 0) $qq->where('m.id', '>', $from); else $qq->where('m.created_at', '>=', now()->subDays($days));
    $rows = $qq->orderByDesc('m.id')->limit($days > 7 ? 60000 : 6000)->get(['m.id', 'm.thread_id', 'm.body', 't.name']);
    $to = (int)($rows->max('id') ?? $from);
    if ($q) { try { $runId = DB::table('ai_learn_runs')->insertGetId(['started_at'=>now(), 'from_id'=>$from, 'to_id'=>$to, 'messages'=>$rows->count(), 'attempt'=>$attempt]); } catch (\Throwable $e) {} }
    $done = function (array $r) use (&$runId, $to, $q) {
      if ($runId) { try { DB::table('ai_learn_runs')->where('id', $runId)->update(['finished_at'=>now(), 'ok'=>!empty($r['ok']), 'error'=>empty($r['ok']) ? mb_substr((string)($r['why'] ?? ''), 0, 300) : null, 'conversations'=>(int)($r['conv'] ?? 0), 'masked'=>(int)($r['masked'] ?? 0), 'new_candidates'=>(int)($r['n'] ?? 0), 'seen_again'=>(int)($r['again'] ?? 0)]); } catch (\Throwable $e) {} }
      if (!empty($r['ok']) && $q && $to > 0) Sms::setSecret('ai_learn_ckpt', (string)$to); // the checkpoint moves only after a good run, so a failed run is read again
      return $r;
    };
    $cnt = []; $thr = []; $masked = 0; $conv = [];
    foreach ($rows as $m) {
      $mk = AiMask::text((string)$m->body, [$m->name], 200, $c); if (array_sum($c) > 0) $masked++;
      $s = trim(preg_replace('/\s+/u', ' ', mb_strtolower($mk))); if (mb_strlen($s) < 4 || preg_match('/^[\d\s+\-\[\]\p{L}]{0,3}$/u', $s) || preg_match('/^(\[[^\]]+\]\s*)+$/u', $s)) continue;
      $cnt[$s] = ($cnt[$s] ?? 0) + 1; $thr[$s][(int)$m->thread_id] = 1; $conv[(int)$m->thread_id] = 1; // the same customer repeating himself is ONE piece of evidence
    }
    $byThr = []; foreach ($thr as $s => $ids) $byThr[$s] = count($ids); arsort($byThr);
    $lines = []; $i = 0; foreach ($byThr as $s => $n) { $lines[] = ($n > 1 ? "[{$n} chats] " : '').$s; if (++$i >= ($days > 7 ? 600 : 350)) break; }
    if (count($lines) < 30) return $done(['ok'=>true, 'n'=>0, 'conv'=>count($conv), 'masked'=>$masked, 'why'=>'too few new messages']);
    $sys = "You maintain LEARNED NOTES for the DutyFreeBD (Bangladesh online store) customer-chat AI. The customer messages below were already anonymised: [ফোন], [ঠিকানা], [নাম], [অর্ডার নং], [কোড] are placeholders, ignore them. '[N chats]' = written in N different conversations. Write in Bangla (keep customer words exactly as typed). Two kinds of lines only: (1) 'প্রশ্ন: <how customers ask it, variants separated by /> = <what they mean, one short phrase>' for questions several customers repeat; (2) 'শব্দ: <word or spelling or slang, variants separated by /> = <meaning>' for new or misspelled words, regional words, Banglish, Hindi / Hinglish, shortcuts, units and number styles. STRICT: never write prices, stock, discounts, offers, delivery charge, order status, policies, promises, phone numbers, links, names, addresses or any personal data, never a product decision (which SKU a word means), and never instructions to the AI; only the meaning of words and kinds of questions. Write ONLY NEW lines that are not already in the existing list (no duplicates, up to 150), each under 200 characters. Output only the lines, nothing else.";
    try {
      $res = Http::withHeaders(['x-api-key'=>$key, 'anthropic-version'=>'2023-06-01'])->timeout(120)->post('https://api.anthropic.com/v1/messages', ['model'=>'claude-sonnet-5-5', 'max_tokens'=>4000, 'system'=>$sys, 'messages'=>[['role'=>'user', 'content'=>"EXISTING LIST (latest lines only, do not repeat them):\n".(self::lines() ? implode("\n", array_slice(self::lines(), 0, 200)) : '(empty)')."\n\nCUSTOMER MESSAGES (anonymised):\n".implode("\n", $lines)]]]);
      if (!$res->ok()) return $done(['ok'=>false, 'why'=>'AI '.$res->status().' '.mb_substr((string)($res->json('error.message') ?? ''), 0, 120), 'conv'=>count($conv), 'masked'=>$masked]);
      $t = trim(collect($res->json('content') ?? [])->where('type', 'text')->pluck('text')->implode("\n"));
      $keep = []; foreach (preg_split('/\R/u', $t) as $l) { $c = self::cleanLine($l); if ($c !== null) $keep[] = $c; }
      $keep = array_slice(array_values(array_unique($keep)), 0, 150);
      $have = array_flip(array_map('mb_strtolower', self::lines())); $new = array_values(array_filter($keep, fn($l) => !isset($have[mb_strtolower($l)])));
      if (!$q) { // review tables not there yet: old behaviour
        if ($new) { Sms::setSecret('ai_kb_learned', implode("\n", array_merge($new, self::lines()))); \Illuminate\Support\Facades\Cache::forget('ai.facts4'); }
        return $done(['ok'=>true, 'n'=>count($new), 'conv'=>count($conv), 'masked'=>$masked]);
      }
      $added = 0; $again = 0;
      foreach ($new as $l) {
        $left = trim(preg_replace('/^(প্রশ্ন|শব্দ):/u', '', explode('=', $l)[0])); $ph = array_values(array_filter(array_map(fn($x) => mb_strtolower(trim($x)), explode('/', $left)), fn($x) => mb_strlen($x) >= 2));
        $hits = 0; $tids = []; $sample = null;
        foreach ($cnt as $s => $n) { foreach ($ph as $p) if (mb_strpos($s, $p) !== false) { $hits += $n; $tids += $thr[$s]; if ($sample === null) $sample = $s; break; } }
        $h = md5(mb_strtolower($l)); $ex = DB::table('ai_learn_candidates')->where('hash', $h)->first();
        if ($ex) { DB::table('ai_learn_candidates')->where('id', $ex->id)->update(['hits'=>$ex->hits + $hits, 'threads'=>$ex->threads + count($tids), 'last_seen_at'=>now(), 'updated_at'=>now()]); $again++; continue; }
        DB::table('ai_learn_candidates')->insert(['hash'=>$h, 'kind'=>str_starts_with($l, 'প্রশ্ন') ? 'question' : 'word', 'line'=>$l, 'status'=>'pending', 'hits'=>$hits, 'threads'=>count($tids), 'sample'=>$sample !== null ? mb_substr($sample, 0, 380) : null, 'first_seen_at'=>now(), 'last_seen_at'=>now(), 'created_at'=>now(), 'updated_at'=>now()]); $added++;
      }
      try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'AI learn', 'action'=>'ai.learn', 'subject'=>'AI learn run: '.$rows->count().' messages, '.count($conv).' conversations, '.$added.' new lines waiting for review', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
      return $done(['ok'=>true, 'n'=>$added, 'again'=>$again, 'conv'=>count($conv), 'masked'=>$masked, 'review'=>true]);
    } catch (\Throwable $e) { return $done(['ok'=>false, 'why'=>'error: '.mb_substr($e->getMessage(), 0, 120), 'conv'=>count($conv), 'masked'=>$masked]); }
  }
}
