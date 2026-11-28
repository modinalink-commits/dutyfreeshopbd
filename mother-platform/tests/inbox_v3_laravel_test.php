<?php
/**
 * Inbox v3 tests on the REAL Laravel app and a REAL PostgreSQL database (not deployed: this file is outside overlay/).
 *  1. Receive (Take) race over real HTTP: nginx + php-fpm, two / four signed-in staff members press at the same instant -> one 200, the rest 409.
 *  2. After a hand-off, an in-flight AI follow-up question and a follow-up mark are skipped cleanly (no send, no exception, no retry, a "cancelled" line in the history).
 *  3. Queue / broadcast: nothing is queued or broadcast by the chat code, nothing runs inside a database transaction, so "after commit" has nothing to hold back.
 *  4. 20-minute idle flag: exactly one staff note and one audit line per waiting episode (parallel workers, cleared cache, repeated ticks), the chat stays with its owner and shows under Overdue.
 *
 * Run (inside the staging app container):  TEST_APP=/srv/app APP_ENV=testing STG_BASE=http://web php inbox_v3_laravel_test.php
 * Refuses to run unless APP_ENV=testing; it creates its own users, conversations and messages.
 */
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use App\Support\AiNudge;
use App\Support\Chat;
use App\Support\ChatOwner;
use App\Support\Sms;

$APP = getenv('TEST_APP') ?: getcwd();
require $APP.'/vendor/autoload.php';
$app = require $APP.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing') { fwrite(STDERR, "Refusing to run: APP_ENV is not 'testing'.\n"); exit(2); }
define('SENDLOG', getenv('SENDLOG') ?: sys_get_temp_dir().'/inbox_v3_sends.log');
define('PW', getenv('STG_STAFF_PW') ?: 'Stg-test-pass-1');

function fakes(): void {
  Http::fake(function ($req) {
    $u = $req->url();
    if (str_contains($u, 'graph.facebook.com') && str_contains($u, '/messages')) {
      file_put_contents(SENDLOG, json_encode(['to'=>(string)($req['recipient']['id'] ?? ''), 'text'=>(string)($req['message']['text'] ?? ''), 'pid'=>getmypid()])."\n", FILE_APPEND | LOCK_EX);
      return Http::response(['message_id'=>'m.'.bin2hex(random_bytes(5))], 200);
    }
    return Http::response([], 200);
  });
}
function sends(?string $to = null): int { $n = 0; foreach (@file(SENDLOG) ?: [] as $l) { $j = json_decode($l, true); if ($j && ($to === null || $j['to'] === $to)) $n++; } return $n; }
function logErrors(): int { $f = storage_path('logs/laravel.log'); if (!is_file($f)) return 0; return preg_match_all('/\.(ERROR|CRITICAL|ALERT|EMERGENCY): /', (string)file_get_contents($f)); }

// ---------------- worker: one process doing one thing at an agreed moment ----------------
if (($argv[1] ?? '') === 'worker') {
  fakes(); $op = $argv[2]; $at = (float)$argv[3]; $wait = $at - microtime(true); if ($wait > 0) usleep((int)($wait * 1e6));
  $out = ['op'=>$op];
  try {
    if ($op === 'idle') { ChatOwner::releaseAbsent(); $out['done'] = true; }
    elseif ($op === 'nudge') { AiNudge::tick(); $out['done'] = true; }
  } catch (\Throwable $e) { $out['exception'] = get_class($e).': '.$e->getMessage(); }
  echo json_encode($out); exit(0);
}

$pass = 0; $fail = 0;
function ok(bool $c, string $label): void { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? '  PASS  ' : '  FAIL  ').$label."\n"; }
function run(array $jobs): array {
  $base = microtime(true) + 1.5; $procs = [];
  foreach ($jobs as $i => $op) { $pipes = []; $procs[$i] = [proc_open([PHP_BINARY, __FILE__, 'worker', $op, (string)$base], [1=>['pipe', 'w'], 2=>['pipe', 'w']], $pipes, null, getenv()), $pipes]; }
  $res = []; foreach ($procs as $i => [$p, $pipes]) { $o = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); $res[$i] = json_decode($o, true) ?: ['raw'=>$o, 'died'=>true]; }
  return $res;
}
$seq = 0;
function thread(array $over = [], bool $ai = false): object {
  global $seq; $seq++; $ext = 'v3c'.getmypid().'x'.$seq;
  $id = DB::table('chat_threads')->insertGetId($over + ['channel'=>'facebook', 'external_id'=>$ext, 'name'=>'Customer '.$seq, 'page_ref'=>'P1', 'status'=>'open', 'unread'=>1, 'awaiting_reply'=>true, 'awaiting_since'=>now(), 'last_customer_message_at'=>now(), 'last_message'=>'দাম কত?', 'last_dir'=>'in', 'last_at'=>now(), 'created_at'=>now(), 'updated_at'=>now()]);
  DB::table('chat_messages')->insert(['thread_id'=>$id, 'dir'=>'in', 'kind'=>'text', 'body'=>'দাম কত?', 'ext_id'=>'in.'.$ext, 'created_at'=>now()->subMinutes(6), 'updated_at'=>now()->subMinutes(6)]);
  if ($ai) DB::table('chat_messages')->insert(['thread_id'=>$id, 'dir'=>'out', 'kind'=>'text', 'body'=>'দাম ১০০০ টাকা, ডেলিভারি ফ্রি।', 'user_name'=>'Claude AI', 'is_ai'=>true, 'status'=>'sent', 'created_at'=>now()->subMinutes(5), 'updated_at'=>now()->subMinutes(5)]);
  return DB::table('chat_threads')->find($id);
}
function owner(int $tid): ?int { $v = DB::table('chat_threads')->where('id', $tid)->value('assigned_to'); return $v === null ? null : (int)$v; }
function events(int $tid, string $a): int { return DB::table('chat_assign_events')->where('thread_id', $tid)->where('action', $a)->count(); }
function fu(int $tid, string $e): int { return DB::table('chat_follow_events')->where('thread_id', $tid)->where('event', $e)->count(); }
function idleNotes(int $tid): int { return DB::table('chat_notes')->where('thread_id', $tid)->where('body', 'like', '⚠%minutes without a reply%')->count(); }
/** a thread the AI asked a question in, 5 minutes ago, and the customer has not answered */
function nudgeThread(array $over = []): object { return thread($over + ['status'=>'waiting', 'awaiting_reply'=>false, 'awaiting_since'=>null, 'unread'=>0, 'last_dir'=>'out', 'last_at'=>now()->subMinutes(5), 'last_message'=>'দাম ১০০০ টাকা'], true); }

// ----- fixtures -----
@unlink(SENDLOG);
$rid = DB::table('roles')->where('name', 'Test Agent')->value('id') ?: DB::table('roles')->insertGetId(['name'=>'Test Agent', 'permissions'=>json_encode(['orders'=>'edit']), 'created_at'=>now(), 'updated_at'=>now()]);
$mk = function (string $name, string $role, ?int $roleId) { $e = strtolower($name).'@v3-test.local'; $id = DB::table('users')->where('email', $e)->value('id');
  if ($id) { DB::table('users')->where('id', $id)->update(['password'=>bcrypt(PW), 'active'=>true]); return (int)$id; }
  return (int)DB::table('users')->insertGetId(['name'=>$name, 'email'=>$e, 'password'=>bcrypt(PW), 'role'=>$role, 'role_id'=>$roleId, 'active'=>true, 'created_at'=>now(), 'updated_at'=>now()]); };
$A = $mk('AgentA', 'staff', $rid); $B = $mk('AgentB', 'staff', $rid); $C = $mk('AgentC', 'staff', $rid); $D = $mk('AgentD', 'staff', $rid); $S = $mk('Supervisor', 'admin', null);
foreach (['chat_fb_token'=>'test-token', 'ai_enabled'=>'1', 'ai_key'=>'test-key', 'ai_chat_auto'=>'1', 'ai_chat_chan'=>'1', 'chat_stale_on'=>'0', 'chat_release_min'=>'20', 'chat_release_mode'=>''] as $k => $v) Sms::setSecret($k, $v);
DB::table('settings')->updateOrInsert(['key'=>'ai_nudge_on'], ['value'=>'1']); DB::table('settings')->updateOrInsert(['key'=>'ai_nudge_min'], ['value'=>'2']);
Cache::flush(); fakes();
echo "Users: A=$A B=$B C=$C D=$D Supervisor=$S   schema v3Ready=".(Chat::v3Ready() ? 'yes' : 'NO')."\n\n";

// =====================================================================================================
echo "1. Receive (Take) pressed by several people at the same instant, over real HTTP (nginx + php-fpm)\n";
$BASE = getenv('STG_BASE');
if (!$BASE) { echo "  SKIP  STG_BASE not set\n"; }
else {
  $jar = [];
  $call = function (string $who, string $method, string $path, array $form = [], array $extra = []) use (&$jar, $BASE) { // blocking single request with a tiny cookie jar
    $ch = curl_init($BASE.$path); $hdr = []; $cookie = $jar[$who] ?? [];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_TIMEOUT=>40, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_CUSTOMREQUEST=>$method,
      CURLOPT_HTTPHEADER=>array_merge(['X-Forwarded-Proto: https', 'Accept: text/html,application/json', 'Cookie: '.implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookie), $cookie))], $extra)]);
    if ($method === 'POST') curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
    $raw = curl_exec($ch); $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    foreach (explode("\r\n", substr((string)$raw, 0, $hs)) as $l) if (stripos($l, 'set-cookie:') === 0) { $kv = explode(';', trim(substr($l, 11)))[0]; [$k, $v] = array_pad(explode('=', $kv, 2), 2, ''); if ($v === '' || $v === 'deleted' || stripos($l, 'max-age=0') !== false) unset($jar[$who][$k]); else $jar[$who][$k] = $v; }
    return [$code, substr((string)$raw, $hs)];
  };
  $login = function (string $who, string $email) use ($call) {
    [$c, $b] = $call($who, 'GET', '/admin/login'); preg_match('/name="_token"\s+value="([^"]+)"/', $b, $m); if (empty($m[1])) preg_match('/value="([^"]+)"\s+name="_token"/', $b, $m);
    [$c2] = $call($who, 'POST', '/admin/login', ['email'=>$email, 'password'=>PW, '_token'=>$m[1] ?? ''], []);
    [$c3, $page] = $call($who, 'GET', '/admin/chat'); preg_match('/name="csrf-token"\s+content="([^"]+)"/', $page, $t);
    return ['login'=>$c2, 'inbox'=>$c3, 'csrf'=>$t[1] ?? ''];
  };
  $sess = []; foreach ([$A=>'agenta', $B=>'agentb', $C=>'agentc', $D=>'agentd', $S=>'supervisor'] as $id => $n) $sess[$id] = $login((string)$id, $n.'@v3-test.local');
  ok(!array_filter($sess, fn($s) => !in_array($s['login'], [302, 200], true) || $s['inbox'] !== 200 || $s['csrf'] === ''), 'five staff accounts signed in through the real login form and opened the Inbox (HTTP 200, CSRF token present)');
  $race = function (array $users, int $tid) use (&$jar, $BASE, $sess) { // all requests leave in the same curl_multi call
    $mh = curl_multi_init(); $hs = [];
    foreach ($users as $u) { $ch = curl_init($BASE."/admin/chat/thread/$tid/claim"); $ck = $jar[(string)$u] ?? [];
      curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>40, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>'', CURLOPT_HTTPHEADER=>['X-Forwarded-Proto: https', 'Accept: application/json', 'X-Requested-With: XMLHttpRequest', 'X-CSRF-TOKEN: '.$sess[$u]['csrf'], 'Content-Length: 0', 'Cookie: '.implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($ck), $ck))]]);
      curl_multi_add_handle($mh, $ch); $hs[$u] = $ch; }
    do { curl_multi_exec($mh, $run); curl_multi_select($mh, 0.05); } while ($run > 0);
    $out = []; foreach ($hs as $u => $ch) { $out[$u] = [curl_getinfo($ch, CURLINFO_HTTP_CODE), json_decode((string)curl_multi_getcontent($ch), true)]; curl_multi_remove_handle($mh, $ch); curl_close($ch); }
    curl_multi_close($mh); return $out;
  };
  $good = 0; $rounds = 0; $dist = [];
  foreach ([[$A, $B], [$B, $A], [$A, $B], [$C, $D], [$A, $B, $C, $D], [$D, $C, $B, $A], [$A, $B, $C, $D, $S], [$A, $B], [$B, $C], [$C, $A]] as $users) {
    $t = thread(); $r = $race($users, $t->id); $rounds++;
    $codes = array_map(fn($x) => $x[0], $r); sort($codes); $win = array_keys(array_filter($r, fn($x) => $x[0] === 200));
    $dist[] = count($users).'p:'.implode('/', $codes);
    if (count($win) === 1 && count(array_filter($codes, fn($c) => $c === 409)) === count($users) - 1 && owner($t->id) === (int)$win[0] && events($t->id, 'claim') === 1) $good++;
  }
  ok($good === $rounds, "$rounds real-HTTP races (2, 4 and 5 people at once): every round exactly one 200 and all others 409, the owner is the 200, one 'claim' audit line  [".implode(' ', $dist).']');
  $t = thread(); $r1 = $race([$A], $t->id); $r2 = $race([$A], $t->id); $r3 = $race([$B], $t->id);
  ok($r1[$A][0] === 200 && $r2[$A][0] === 200 && $r3[$B][0] === 409, 'the owner pressing again is 200 (already yours); another person later is 409 with the holder named');
  ok(str_contains((string)($r3[$B][1]['error'] ?? ''), 'held by'), '409 body explains who holds the chat: "'.mb_substr((string)($r3[$B][1]['error'] ?? ''), 0, 70).'..."');
}

// =====================================================================================================
echo "\n2. Hand-off while an AI follow-up question is in flight (no exception, no retry, no send)\n";
$err0 = logErrors(); $exc = [];
$t = nudgeThread(); $r = run(['nudge']); $sentOk = sends($t->external_id);
ok($sentOk === 1 && fu($t->id, 'sent') === 1, 'control: a quiet customer after an AI answer gets exactly one AI follow-up question and one "sent" history line');
$r = run(['nudge', 'nudge']); ok(sends($t->external_id) === 1, 'the follow-up job run again (and twice at once) sends nothing more');
$t = nudgeThread(['needs_human'=>true, 'handoff_at'=>now()->subMinute()]); $r = run(['nudge']);
ok(sends($t->external_id) === 0 && empty($r[0]['exception']), 'chat already in the people queue (hand-off): the job skips it, nothing sent');
$flip = function (callable $mutate) { $done = false; DB::listen(function ($q) use (&$done, $mutate) { if (!$done && str_contains($q->sql, 'chat_handoffs')) { $done = true; $mutate(); } }); }; // runs in the gap between the job's checks and its last look
$t = nudgeThread(); $tid = (int)$t->id; $flip(fn() => DB::table('chat_threads')->where('id', $tid)->update(['needs_human'=>true, 'handoff_at'=>now()]));
try { AiNudge::tick(); } catch (\Throwable $e) { $exc[] = $e->getMessage(); }
ok(sends($t->external_id) === 0 && fu($tid, 'cancelled') === 1 && fu($tid, 'sent') === 0 && !$exc, 'AI hand-off happens while the follow-up job is running: last-look cancels it ("cancelled" in the history), nothing sent, no exception');
$t = nudgeThread(); $tid = (int)$t->id; DB::flushQueryLog(); // fresh listener state: new thread, listener of the previous one is spent
$flip(fn() => DB::table('chat_threads')->where('id', $tid)->update(['assigned_to'=>$B, 'assigned_at'=>now()]));
try { AiNudge::tick(); } catch (\Throwable $e) { $exc[] = $e->getMessage(); }
ok(sends($t->external_id) === 0 && fu($tid, 'cancelled') === 1 && !$exc, 'a person takes the chat while the job is running: cancelled, nothing sent');
$t = nudgeThread(); $tid = (int)$t->id;
$flip(function () use ($tid) { DB::table('chat_messages')->insert(['thread_id'=>$tid, 'dir'=>'in', 'kind'=>'text', 'body'=>'আচ্ছা দিন', 'created_at'=>now(), 'updated_at'=>now()]); DB::table('chat_threads')->where('id', $tid)->update(['awaiting_reply'=>true, 'awaiting_since'=>now(), 'last_dir'=>'in', 'last_at'=>now()]); });
try { AiNudge::tick(); } catch (\Throwable $e) { $exc[] = $e->getMessage(); }
ok(sends($t->external_id) === 0 && fu($tid, 'cancelled') === 1 && !$exc, 'the customer writes just before the job sends: cancelled, nothing sent');
// the AI reply path (Chat::aiReply) after a hand-off: refused at the send guard
$t = thread(['needs_human'=>true, 'handoff_at'=>now()]); try { Chat::aiReply((int)$t->id); } catch (\Throwable $e) { $exc[] = $e->getMessage(); }
ok(sends($t->external_id) === 0 && DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'out')->count() === 0 && !$exc, 'an in-flight AI answer for a chat that was handed off: nothing sent, nothing stored, no exception');
// a follow-up MARK (staff set it) and the customer writes: it ends and says why
$t = thread(['assigned_to'=>$A, 'assigned_at'=>now(), 'follow_up_at'=>now()->addMinutes(30), 'follow_up_note'=>'call back', 'follow_up_by'=>$A, 'follow_up_set_at'=>now()]);
Chat::ingest('facebook', $t->external_id, 'Customer', 'আছেন?', null, 'mid.'.bin2hex(random_bytes(5)), ['page_ref'=>'P1']);
ok(DB::table('chat_threads')->where('id', $t->id)->value('follow_up_at') === null && fu($t->id, 'ended') + fu($t->id, 'cancelled') >= 1, 'customer writes before the follow-up time: the mark ends and the history says so (no message was ever sent)');
ok(logErrors() === $err0, 'no new ERROR line in the application log during all of the above');
$jobs = 0; foreach (['jobs', 'failed_jobs'] as $tb) { try { $jobs += DB::table($tb)->count(); } catch (\Throwable $e) {} }
ok($jobs === 0, 'no queued job and no failed job exists (nothing to retry)');

// =====================================================================================================
echo "\n3. Queue / broadcast / transaction behaviour (after-commit rule)\n";
$bc = 0; $bcn = []; Event::listen('*', function ($name, $payload) use (&$bc) { foreach ($payload as $p) if (is_object($p) && $p instanceof \Illuminate\Contracts\Broadcasting\ShouldBroadcast) { $bc++; $bcn[] = get_class($p); } });
Queue::fake();
$t = thread(); $u = \App\Models\User::find($A); Auth::setUser($u);
$ctl = app(\App\Http\Controllers\ChatController::class);
$rq = function (string $path, array $data) use ($u) { $r = Request::create($path, 'POST', $data); $r->setUserResolver(fn() => $u); app()->instance('request', $r); return $r; };
$txn = []; $g = ChatOwner::guard($t, ['type'=>'system'], function () use (&$txn) { $txn[] = DB::transactionLevel(); return [true, 'ok']; });
$ctl->claim($rq('/admin/chat/thread/'.$t->id.'/claim', []), $t->id); $ctl->note($rq('/admin/chat/thread/'.$t->id.'/note', ['body'=>'internal']), $t->id);
$ctl->reply($rq('/admin/chat/thread/'.$t->id.'/reply', ['body'=>'Hello', 'client_token'=>'q1']), $t->id);
$ctl->followUp($rq('/admin/chat/thread/'.$t->id.'/follow-up', ['minutes'=>30, 'note'=>'x']), $t->id);
ChatOwner::tick(); AiNudge::tick(); Chat::ingest('facebook', $t->external_id, 'Customer', 'ধন্যবাদ', null, 'mid.'.bin2hex(random_bytes(5)), ['page_ref'=>'P1']);
try { Queue::assertNothingPushed(); $qOk = true; } catch (\Throwable $e) { $qOk = false; $qMsg = substr($e->getMessage(), 0, 200); } $pushed = implode(',', array_keys((array)Queue::pushedJobs()));
ok($qOk && $bc === 0, 'claim, note, reply, follow-up, worker tick, AI follow-up and a new customer message: 0 jobs pushed, 0 broadcast events'.($qOk && $bc === 0 ? '' : ' [pushed: '.$pushed.' | broadcasts: '.implode(',', $bcn).' | '.($qMsg ?? '').']'));
ok($txn === [0], 'the send guard runs outside any database transaction (transaction level '.implode(',', $txn).')');
$cfg = config('queue.default'); $ac = config('queue.connections.'.$cfg.'.after_commit');
$files = array_merge(glob($APP.'/app/Support/Chat*.php'), array_map(fn($n) => $APP.'/app/Support/'.$n.'.php', ['AiNudge', 'AiChat', 'AiAgent', 'AiMemory', 'AiLearn', 'AiPlaybook']), [$APP.'/app/Http/Controllers/ChatController.php']); // the customer-chat path only (AiVerify belongs to order verification, not to chat) $hits = 0;
$hl = []; foreach ($files as $f) { $n = preg_match_all('/ShouldQueue|ShouldBroadcast|::dispatch\(|dispatch\(|DB::transaction|beginTransaction|afterCommit/', (string)file_get_contents($f), $mm); $hits += $n; if ($n) $hl[] = basename($f).':'.implode('|', array_unique($mm[0])).' x'.$n; }
ok($hits === 0, 'chat code contains no queued job, broadcast event, DB::transaction or afterCommit call ('.count($files).' files scanned; queue driver "'.$cfg.'", after_commit='.var_export($ac, true).'): the after-commit rule has nothing to hold back; the screen polls'.($hits === 0 ? '' : ' [found: '.implode('; ', $hl).']'));

// =====================================================================================================
echo "\n4. 20-minute idle flag (exactly once, chat stays with its owner, listed under Overdue)\n";
Sms::setSecret('chat_release_mode', ''); Cache::flush();
$t = thread(['assigned_to'=>$A, 'assigned_at'=>now()->subMinutes(40), 'awaiting_since'=>now()->subMinutes(25)]); $tid = (int)$t->id;
$t5 = thread(['assigned_to'=>$A, 'assigned_at'=>now()->subMinutes(40), 'awaiting_since'=>now()->subMinutes(5)]);
$tr = thread(['assigned_to'=>$A, 'assigned_at'=>now()->subMinutes(40), 'awaiting_since'=>now()->subMinutes(25), 'status'=>'resolved']);
$tn = thread(['awaiting_since'=>now()->subMinutes(25)]);
ChatOwner::releaseAbsent();
ok(idleNotes($tid) === 1 && events($tid, 'idle_alert') === 1 && owner($tid) === $A && events($tid, 'release') === 0, 'owner silent 25 min: one staff note + one audit line, the chat stays with the owner, nothing released');
ChatOwner::releaseAbsent(); ChatOwner::releaseAbsent(); Cache::forget('chat.owner.tick'); ChatOwner::tick();
ok(idleNotes($tid) === 1 && events($tid, 'idle_alert') === 1, 'checked again three more times: still one note, one audit line');
$r = run(['idle', 'idle', 'idle', 'idle']); ok(idleNotes($tid) === 1 && events($tid, 'idle_alert') === 1 && !array_filter($r, fn($x) => !empty($x['exception'])), 'four workers at the same instant: still one note, one audit line, no exception');
Cache::flush(); ChatOwner::releaseAbsent(); $r = run(['idle', 'idle']);
ok(idleNotes($tid) === 1 && events($tid, 'idle_alert') === 1, 'cache wiped completely (restart / cache clear) and checked again: still one note, one audit line (the audit log is the memory)');
ok(idleNotes($t5->id) === 0 && idleNotes($tr->id) === 0 && idleNotes($tn->id) === 0, 'not flagged: 5 minutes silent, a closed chat, a chat nobody owns');
$sup = \App\Models\User::find($S); Auth::setUser($sup); $rq2 = Request::create('/admin/chat/threads', 'GET', ['f'=>'overdue']); $rq2->setUserResolver(fn() => $sup); app()->instance('request', $rq2);
$d = $ctl->threads($rq2)->getData(true); $ids = array_column($d['threads'], 'id');
ok(in_array($tid, $ids) && !in_array($t5->id, $ids) && $d['overdue'] >= 1, 'the flagged chat is in the Overdue list (counter '.$d['overdue'].'); the 5-minute chat is not');
// new waiting episode: the customer writes, the owner answers, the customer waits again -> flagged again, once
DB::table('chat_assign_events')->where('thread_id', $tid)->where('action', 'idle_alert')->update(['created_at'=>now()->subHours(2)]);
DB::table('chat_threads')->where('id', $tid)->update(['awaiting_since'=>now()->subMinutes(22)]); ChatOwner::releaseAbsent(); ChatOwner::releaseAbsent();
ok(idleNotes($tid) === 2 && events($tid, 'idle_alert') === 2, 'a second, later waiting period is flagged once more (2 notes, 2 audit lines in total, not 3)');
// old behaviour is still there when the switch is turned on
Sms::setSecret('chat_release_mode', 'release'); $t2 = thread(['assigned_to'=>$B, 'assigned_at'=>now()->subMinutes(40), 'awaiting_since'=>now()->subMinutes(25)]); ChatOwner::releaseAbsent();
ok(owner($t2->id) === null && events($t2->id, 'release') === 1 && events($t2->id, 'idle_alert') === 0, 'chat_release_mode = release: the old automatic return to the open list still works (for later, after the owner turns it on)');
Sms::setSecret('chat_release_mode', '');

echo "\n".str_repeat('-', 60)."\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
