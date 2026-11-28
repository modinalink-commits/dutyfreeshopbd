<?php
/**
 * Inbox v4 search on the REAL Laravel app and a REAL PostgreSQL database (not deployed: outside overlay/).
 * The real Inbox endpoint (ChatController::threads) is called with different spellings of the same phone number, Bengali digits, partial numbers,
 * #invoice, a Bengali name and a closed chat; the expected conversation must be in the answer and the others must not.
 * Run: TEST_APP=/srv/app APP_ENV=testing php inbox_v4_search_test.php   (refuses to run unless APP_ENV=testing)
 */
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
$APP = getenv('TEST_APP') ?: getcwd();
require $APP.'/vendor/autoload.php';
$app = require $APP.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing') { fwrite(STDERR, "Refusing to run: APP_ENV is not 'testing'.\n"); exit(2); }
$pass = 0; $fail = 0;
function ok(string $m, bool $c, string $extra = ''): void { global $pass, $fail; if ($c) { $pass++; echo "PASS  $m\n"; } else { $fail++; echo "FAIL  $m".($extra ? "  [$extra]" : '')."\n"; } }

$u = \App\Models\User::where('role', 'super')->orWhere('role', 'admin')->first(); Auth::setUser($u);
$ctl = app(\App\Http\Controllers\ChatController::class);
$search = function (string $q) use ($ctl, $u) { $req = Request::create('/admin/chat/threads', 'GET', ['f'=>'all', 'q'=>$q]); $req->setUserResolver(fn() => $u); app()->instance('request', $req); $t0 = microtime(true); $d = $ctl->threads($req)->getData(true); return [array_column($d['threads'], 'id'), round((microtime(true) - $t0) * 1000)]; };

DB::table('chat_messages')->where('ext_id', 'like', 'v4s.%')->delete(); DB::table('chat_threads')->where('external_id', 'like', 'v4s%')->delete();
$mk = fn(string $ext, string $name, string $phone, string $status = 'open', string $last = 'hello') => DB::table('chat_threads')->insertGetId(['channel'=>'whatsapp', 'external_id'=>$ext, 'name'=>$name, 'phone'=>$phone, 'status'=>$status, 'unread'=>0, 'awaiting_reply'=>false, 'last_message'=>$last, 'last_dir'=>'in', 'last_at'=>now(), 'created_at'=>now(), 'updated_at'=>now()]);
$A = $mk('v4s1', 'V4S Alpha', '01884808080'); $B = $mk('v4s2', 'V4S Beta', '01712345678'); $C = $mk('v4s3', 'রফিক আহমেদ V4S', '01912345678'); $D = $mk('v4s4', 'V4S Closed', '01555123456', 'resolved');
// an order with an invoice number for Beta's phone (columns filled from the table definition, so the test does not depend on the exact schema)
$inv = 'V4S-INV-7001'; $cols = DB::select("select column_name, data_type, is_nullable, column_default from information_schema.columns where table_name = 'orders' and table_schema = current_schema()");
$row = []; foreach ($cols as $c) { $n = $c->column_name; if ($n === 'id') continue; if ($n === 'invoice') $row[$n] = $inv; elseif ($n === 'phone') $row[$n] = '01712345678'; elseif ($c->is_nullable === 'NO' && $c->column_default === null) { $row[$n] = match (true) { str_contains($c->data_type, 'int') || in_array($c->data_type, ['numeric', 'double precision', 'real', 'bigint', 'smallint']) => 0, str_contains($c->data_type, 'timestamp') || $c->data_type === 'date' => now(), $c->data_type === 'boolean' => false, in_array($c->data_type, ['json', 'jsonb']) => '{}', default => 'v4s' }; } }
$haveOrder = true; try { DB::table('orders')->where('invoice', $inv)->delete(); DB::table('orders')->insert($row); } catch (\Throwable $e) { $haveOrder = false; echo "NOTE  could not create a test order (".substr($e->getMessage(), 0, 120).") - invoice checks skipped\n"; }

echo "1. one phone number, many spellings -> Alpha only\n";
foreach (['01884808080'=>'plain', '+8801884808080'=>'+880', '880 1884-808080'=>'880 with space and dash', '8801884808080'=>'880', '1884808080'=>'without the 0', '০১৮৮৪৮০৮০৮০'=>'Bengali digits', '+৮৮০ ১৮৮৪-৮০৮০৮০'=>'Bengali with +880', '(0188) 4808080'=>'brackets and space'] as $q => $lbl) { [$ids, $ms] = $search($q); ok("$lbl: '$q' finds Alpha, not Beta/Gamma/Closed-other", in_array($A, $ids, true) && !in_array($B, $ids, true) && !in_array($C, $ids, true), 'ids='.implode(',', array_slice($ids, 0, 8))); }
echo "\n2. partial numbers\n";
foreach (['884808'=>'6 digits in the middle', '0188480'=>'7 digits from the start', '01884'=>'5 digits (below the phone rule, plain text match)', '4808080'=>'last 7 digits'] as $q => $lbl) { [$ids] = $search($q); ok("$lbl: '$q' finds Alpha", in_array($A, $ids, true) && !in_array($B, $ids, true), 'ids='.implode(',', array_slice($ids, 0, 8))); }
echo "\n3. #invoice\n";
if ($haveOrder) { foreach (['#V4S-INV-7001', 'V4S-INV-7001', '#v4s-inv-7001', '7001'] as $q) { [$ids] = $search($q); ok("invoice '$q' finds Beta (the order's phone), not Alpha", in_array($B, $ids, true) && !in_array($A, $ids, true), 'ids='.implode(',', array_slice($ids, 0, 8))); } }
echo "\n4. names, closed chats, empty result\n";
[$ids] = $search('রফিক'); ok("Bengali name 'রফিক' finds Gamma", in_array($C, $ids, true));
[$ids] = $search('01555123456'); ok('a closed chat is found by its phone (search covers closed chats)', in_array($D, $ids, true));
[$ids] = $search('V4S Alpha'); ok('name search still works', in_array($A, $ids, true) && !in_array($B, $ids, true));
[$ids] = $search('01999999999'); ok('a number nobody has returns nothing from the test set', !array_intersect([$A, $B, $C, $D], $ids));
[$ids] = $search("0188'; drop table chat_threads; --"); ok('quotes/SQL in the box are harmless (no exception, table still there)', is_array($ids) && DB::table('chat_threads')->exists());
[$ids] = $search('%'); ok("'%' is not a wildcard that returns everything of the test set", count(array_intersect([$A, $B, $C, $D], $ids)) < 4);
echo "\n5. speed at ".number_format(DB::table('chat_threads')->count())." chat_threads rows\n";
$worst = 0; foreach (['+8801884808080', '884808', 'V4S Alpha', '#V4S-INV-7001', 'রফিক'] as $q) { [$ids, $ms] = $search($q); $worst = max($worst, $ms); echo "      '$q' -> $ms ms\n"; }
ok("slowest search under 2000 ms (plain ILIKE scan; measured $worst ms)", $worst < 2000);
DB::table('chat_messages')->whereIn('thread_id', [$A, $B, $C, $D])->delete(); DB::table('chat_threads')->whereIn('id', [$A, $B, $C, $D])->delete(); if ($haveOrder) DB::table('orders')->where('invoice', $inv)->delete();
echo "\n------------------------------------------------------------\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0);
