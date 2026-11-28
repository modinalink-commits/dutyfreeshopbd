<?php
/**
 * Inbox v3 SQL performance on the real app (not deployed): the REAL Inbox endpoint is called for the list and every filter; every query it runs on
 * chat_threads (list + the counters: waiting-customer, our-action-pending, overdue, reopened, ...) is captured and run again under
 * EXPLAIN (ANALYZE, BUFFERS) with the real bindings, on SAMPLE rows generated here (never customer data).
 * Run: TEST_APP=/srv/app APP_ENV=testing ROWS=200000 php inbox_v3_explain.php   (full plans are written to $OUT, default /srv/results/explain.txt)
 */
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$APP = getenv('TEST_APP') ?: getcwd();
require $APP.'/vendor/autoload.php';
$app = require $APP.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing') { fwrite(STDERR, "Refusing to run: APP_ENV is not 'testing'.\n"); exit(2); }
$ROWS = (int)(getenv('ROWS') ?: 200000); $OUT = getenv('OUT') ?: '/srv/results/explain.txt'; @mkdir(dirname($OUT), 0777, true);

$have = (int)DB::table('chat_threads')->where('external_id', 'like', 'bulk%')->count();
if ($have < $ROWS) {
  $n = $ROWS - $have; $t0 = microtime(true);
  DB::statement("insert into chat_threads (channel, external_id, name, phone, status, unread, awaiting_reply, awaiting_since, last_customer_message_at, last_message, last_dir, last_at, assigned_to, assigned_at, needs_human, handoff_at, intent, follow_up_at, reopened_at, created_at, updated_at)
    select (array['facebook','whatsapp','web','instagram'])[1 + i % 4], 'bulk'||(?::int + i), 'Sample '||i, '017'||lpad((i % 100000000)::text, 8, '0'),
      case when i % 100 < 55 then 'resolved' when i % 100 < 85 then 'open' else 'waiting' end,
      (i % 7 = 0)::int, (i % 100 < 8), case when i % 100 < 8 then now() - ((i % 600) || ' minutes')::interval end,
      now() - ((i % 40000) || ' minutes')::interval, 'sample', case when i % 3 = 0 then 'out' else 'in' end, now() - ((i % 40000) || ' minutes')::interval,
      case when i % 5 = 0 then (select min(id) from users) end, case when i % 5 = 0 then now() end,
      (i % 100 = 3), case when i % 100 = 3 then now() end,
      case when i % 50 = 7 then 'complaint' end, case when i % 100 = 9 then now() - interval '5 minutes' end, case when i % 100 = 11 then now() end, now(), now()
    from generate_series(1, ?::int) i", [$have, $n]);
  echo "seeded $n sample threads in ".round(microtime(true) - $t0, 1)." s\n";
}
DB::statement('analyze chat_threads');
$total = (int)DB::table('chat_threads')->count(); echo "chat_threads rows: $total\n";

$u = \App\Models\User::where('role', 'super')->orWhere('role', 'admin')->first(); Auth::setUser($u);
$ctl = app(\App\Http\Controllers\ChatController::class);
$bind = function (string $sql, array $b) { $pdo = DB::getPdo(); $i = 0;
  return preg_replace_callback('/\?/', function () use (&$i, $b, $pdo) { $v = $b[$i++] ?? null; if ($v === null) return 'null'; if (is_bool($v)) return $v ? 'true' : 'false'; if (is_int($v) || is_float($v)) return (string)$v; if ($v instanceof \DateTimeInterface) $v = $v->format('Y-m-d H:i:s'); return $pdo->quote((string)$v); }, $sql); };
$full = fopen($OUT, 'w'); $seen = []; $rows = [];
foreach (['all', 'late', 'waitcust', 'ourpending', 'overdue', 'reopened'] as $f) {
  $log = []; DB::listen(function ($q) use (&$log) { $log[] = $q; });
  $req = Request::create('/admin/chat/threads', 'GET', ['f'=>$f]); $req->setUserResolver(fn() => $u); app()->instance('request', $req);
  $t0 = microtime(true); $d = $ctl->threads($req)->getData(true); $ms = round((microtime(true) - $t0) * 1000);
  echo sprintf("endpoint f=%-10s %4d ms  returned %3d cards   counters: wait_cust=%d our_pending=%d overdue=%d reopened=%d\n", $f, $ms, count($d['threads']), $d['wait_cust'], $d['our_pending'], $d['overdue'], $d['reopened']);
  foreach ($log as $q) {
    if (!preg_match('/from "chat_threads"/i', $q->sql)) continue;
    $sql = $bind($q->sql, $q->connection->prepareBindings($q->bindings)); $key = md5($sql); if (isset($seen[$key])) continue; $seen[$key] = true;
    $label = $f.': '.preg_replace('/\s+/', ' ', mb_substr(preg_replace('/^select (count\(\*\) as aggregate|\*)?.*?from/is', '$1 from', $q->sql), 0, 110));
    $plan = array_map(fn($r) => (string)reset($r), DB::select('EXPLAIN (ANALYZE, BUFFERS) '.$sql));
    fwrite($full, "=== $label\n$sql\n".implode("\n", $plan)."\n\n");
    $exec = ''; $scans = []; $buf = '';
    foreach ($plan as $l) { if (preg_match('/Execution Time: ([\d.]+) ms/', $l, $m)) $exec = $m[1]; if (preg_match('/(Seq Scan|Index Only Scan|Index Scan|Bitmap Heap Scan|Bitmap Index Scan) (using|on) (\S+)/', $l, $m)) $scans[] = $m[1].' '.$m[3]; if ($buf === '' && preg_match('/Buffers: (shared[^\n]*)/', $l, $m)) $buf = trim($m[1]); }
    $rows[] = [$label, $exec, array_values(array_unique($scans)), $buf];
  }
}
fclose($full);
echo "\n".count($rows)." distinct chat_threads queries, EXPLAIN (ANALYZE, BUFFERS) at $total rows:\n";
foreach ($rows as [$l, $e, $s, $b]) echo sprintf("  %7s ms | %s\n          scans: %s | buffers: %s\n", $e, $l, implode(', ', $s) ?: '-', $b ?: '-');
$max = max(array_map(fn($r) => (float)$r[1], $rows) ?: [0]); echo "slowest query: $max ms  (full plans: $OUT)\n";
