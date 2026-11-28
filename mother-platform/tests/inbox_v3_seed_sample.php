<?php
/**
 * Sample (made-up) conversations for the staging screenshots - never customer data. Idempotent: run again to refresh.
 * Run: TEST_APP=/srv/app APP_ENV=testing php inbox_v3_seed_sample.php
 */
use Illuminate\Support\Facades\DB;
use App\Support\Sms;
$APP = getenv('TEST_APP') ?: getcwd();
require $APP.'/vendor/autoload.php';
$app = require $APP.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing') { fwrite(STDERR, "Refusing to run: APP_ENV is not 'testing'.\n"); exit(2); }
$pw = getenv('STG_STAFF_PW') ?: 'Stg-test-pass-1';
$rid = DB::table('roles')->where('name', 'Test Agent')->value('id') ?: DB::table('roles')->insertGetId(['name'=>'Test Agent', 'permissions'=>json_encode(['orders'=>'edit']), 'created_at'=>now(), 'updated_at'=>now()]);
$mk = function (string $name, string $role, ?int $roleId) use ($pw) { $e = strtolower(str_replace(' ', '', $name)).'@v3-test.local'; $id = DB::table('users')->where('email', $e)->value('id');
  if ($id) return (int)$id; return (int)DB::table('users')->insertGetId(['name'=>$name, 'email'=>$e, 'password'=>bcrypt($pw), 'role'=>$role, 'role_id'=>$roleId, 'active'=>true, 'created_at'=>now(), 'updated_at'=>now()]); };
$A = $mk('Rahim', 'staff', $rid); $B = $mk('Karim', 'staff', $rid); $S = $mk('Supervisor', 'admin', null);
DB::table('chat_messages')->where('ext_id', 'like', 'sample.%')->delete(); DB::table('chat_threads')->where('external_id', 'like', 'sample%')->delete();
$rows = [ // name, channel, state, customer text, extras
  ['রফিক আহমেদ', 'facebook', 'new', 'ভাই Marlboro Gold এর কার্টনের দাম কত?', []],
  ['Nusrat Jahan', 'whatsapp', 'new', 'Perfume ache? Dior Sauvage', []],
  ['তানভীর হোসেন', 'web', 'overdue', 'আমার অর্ডারটা কবে পাব?', ['assigned_to'=>$A, 'since'=>35]],
  ['Mahmudul Hasan', 'facebook', 'overdue', 'delivery charge koto?', ['assigned_to'=>$B, 'since'=>22]],
  ['সাবিনা ইয়াসমিন', 'whatsapp', 'ourpending', 'পণ্যটা ফেরত দিতে চাই', ['intent'=>'refund', 'since'=>6]],
  ['Arif Billah', 'web', 'ourpending', 'Payment hoyeche kintu confirm hoy nai', ['intent'=>'payment', 'since'=>4]],
  ['জাহিদ করিম', 'facebook', 'waitcust', 'ঠিক আছে, ভেবে জানাচ্ছি', ['out'=>'অবশ্যই স্যার, আপনার সিদ্ধান্তের অপেক্ষায় থাকলাম।', 'outmin'=>9]],
  ['Shirin Akter', 'whatsapp', 'waitcust', 'Ok', ['out'=>'ধন্যবাদ আপু! আর কিছু লাগলে জানাবেন।', 'outmin'=>3]],
  ['মেহেদী হাসান', 'web', 'reopened', 'আবার একটা প্রশ্ন ছিল', ['reopened'=>true]],
  ['Rubel Mia', 'facebook', 'followup', 'কাল সকালে জানাব', ['assigned_to'=>$A, 'follow'=>true, 'out'=>'ঠিক আছে স্যার, কাল সকালে আমি ফোন দেব।', 'outmin'=>30]],
  ['ফারজানা ইসলাম', 'whatsapp', 'resolved', 'ধন্যবাদ', ['status'=>'resolved', 'out'=>'আপনাকেও ধন্যবাদ আপু!', 'outmin'=>120]],
];
$n = 0;
foreach ($rows as [$name, $ch, $state, $text, $x]) { $n++; $ext = 'sample'.$n; $since = (int)($x['since'] ?? 1); $aw = in_array($state, ['new', 'overdue', 'ourpending', 'reopened'], true);
  $tid = DB::table('chat_threads')->insertGetId(['channel'=>$ch, 'external_id'=>$ext, 'name'=>$name, 'phone'=>'01700'.str_pad((string)(100000 + $n), 6, '0', STR_PAD_LEFT), 'status'=>$x['status'] ?? ($aw ? 'open' : ($state === 'waitcust' || $state === 'followup' ? 'waiting' : 'open')),
    'assigned_to'=>$x['assigned_to'] ?? null, 'assigned_at'=>isset($x['assigned_to']) ? now()->subMinutes($since + 5) : null, 'unread'=>$aw ? 1 : 0, 'awaiting_reply'=>$aw, 'awaiting_since'=>$aw ? now()->subMinutes($since) : null,
    'last_customer_message_at'=>now()->subMinutes($aw ? $since : ($x['outmin'] ?? 5) + 1), 'last_message'=>$x['out'] ?? $text, 'last_dir'=>isset($x['out']) ? 'out' : 'in', 'last_at'=>now()->subMinutes($aw ? $since : ($x['outmin'] ?? 1)),
    'intent'=>$x['intent'] ?? null, 'reopened_at'=>!empty($x['reopened']) ? now()->subMinutes(2) : null,
    'follow_up_at'=>!empty($x['follow']) ? now()->addMinutes(45) : null, 'follow_up_note'=>!empty($x['follow']) ? 'কাল সকালে ফোন' : null, 'follow_up_by'=>!empty($x['follow']) ? $A : null, 'follow_up_set_at'=>!empty($x['follow']) ? now()->subMinutes(30) : null,
    'created_at'=>now()->subDay(), 'updated_at'=>now()]);
  DB::table('chat_messages')->insert(['thread_id'=>$tid, 'dir'=>'in', 'kind'=>'text', 'body'=>$text, 'ext_id'=>'sample.in.'.$n, 'created_at'=>now()->subMinutes($aw ? $since : ($x['outmin'] ?? 5) + 1), 'updated_at'=>now()]);
  if (isset($x['out'])) DB::table('chat_messages')->insert(['thread_id'=>$tid, 'dir'=>'out', 'kind'=>'text', 'body'=>$x['out'], 'user_name'=>isset($x['assigned_to']) ? 'Rahim' : 'Claude AI', 'is_ai'=>!isset($x['assigned_to']), 'status'=>'sent', 'ext_id'=>'sample.out.'.$n, 'created_at'=>now()->subMinutes($x['outmin']), 'updated_at'=>now()]);
  if (!empty($x['follow'])) DB::table('chat_follow_events')->insert(['thread_id'=>$tid, 'event'=>'set', 'due_at'=>now()->addMinutes(45), 'reason'=>'Set by Rahim', 'note'=>'কাল সকালে ফোন', 'user_id'=>$A, 'user_name'=>'Rahim', 'created_at'=>now()->subMinutes(30)]);
}
echo "sample conversations: $n (staff: rahim(sample)@v3-test.local style accounts: ".DB::table('users')->where('email', 'like', '%@v3-test.local')->count()." users)\n";
