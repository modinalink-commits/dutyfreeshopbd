<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner instruction 2026-12-09: help Google link every official DutyFreeBD Facebook Page to dutyfreebd.com.
 * Adds a public CMS page /our-facebook-pages/ listing the official Pages (hub for the Google entity).
 * The tobacco-named Page is intentionally left out (tobacco stays off Google). Edit later from Admin > Pages.
 */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('pages') || DB::table('pages')->where('slug', 'our-facebook-pages')->exists()) return;
    $p = [
      ['DutyFreeBD', 'https://www.facebook.com/dutyfreebd.co', 'আমাদের মূল ফেসবুক পেজ — অফিসিয়াল ঘোষণা, অফার ও নতুন পণ্য।'],
      ['Prime Duty Store', 'https://www.facebook.com/profile.php?id=61584184070110', 'ইমপোর্টেড পারফিউম, আতর, স্কিন কেয়ার ও কসমেটিকস।'],
      ['DutyFree Shop BD', 'https://www.facebook.com/profile.php?id=61583853273705', 'ইমপোর্টেড পারফিউম, ওয়াচ, সানগ্লাস, স্কিন কেয়ার ও গ্যাজেট।'],
      ['Bangladesh Duty Free Store', 'https://www.facebook.com/profile.php?id=61583954279351', 'ইমপোর্টেড পারফিউম, আতর, বডি স্প্রে, স্কিন কেয়ার ও কসমেটিকস।'],
      ['DutyFree Club BD', 'https://www.facebook.com/profile.php?id=61583967388288', 'ইমপোর্টেড লাইফস্টাইল ও বিউটি পণ্য।'],
      ['Classy Duty Store', 'https://www.facebook.com/profile.php?id=61583901603086', 'ইমপোর্টেড পারফিউম, আতর, স্কিন কেয়ার, হেয়ার কেয়ার ও কসমেটিকস।'],
      ['Imported Collection BD', 'https://www.facebook.com/profile.php?id=61583681800259', 'ইমপোর্টেড পণ্যের কালেকশন।'],
      ['Premium Duty Store BD', 'https://www.facebook.com/profile.php?id=61584012746242', 'প্রিমিয়াম ইমপোর্টেড লাইফস্টাইল পণ্য।'],
      ['Imported Lifestyle BD', 'https://www.facebook.com/profile.php?id=61583525174492', 'ইমপোর্টেড লাইফস্টাইল পণ্য।'],
      ['Elite Duty BD', 'https://www.facebook.com/profile.php?id=61583518636448', 'ইমপোর্টেড পারফিউম ও লাইফস্টাইল পণ্য।'],
    ];
    $li = '';
    foreach ($p as [$n, $u, $d]) $li .= '<li><a href="' . $u . '" rel="noopener" target="_blank"><b>' . $n . '</b></a> — ' . $d . '</li>';
    $body = '<p>DutyFreeBD (<a href="/">dutyfreebd.com</a>) ইমপোর্টেড পারফিউম, স্কিন কেয়ার, ওয়াচ ও লাইফস্টাইল পণ্য ক্যাশ অন ডেলিভারিতে সারা বাংলাদেশে পৌঁছে দেয়। নিচের ফেসবুক পেজগুলো আমাদের অফিসিয়াল সেলস পেজ — সবগুলোর অর্ডার ও কাস্টমার সার্ভিস এক জায়গা থেকে পরিচালিত হয়।</p>'
      . '<h2>অফিসিয়াল ফেসবুক পেজ</h2><ul>' . $li . '</ul>'
      . '<h2>যোগাযোগ</h2><p>হটলাইন: [[call]] · WhatsApp: [[whatsapp]] · ইমেইল: [[email]]</p>'
      . '<p>অর্ডার ও পেমেন্টের আগে সবসময় পেজের নাম ও ওয়েবসাইট লিংক <a href="/">dutyfreebd.com</a> মিলিয়ে নিন।</p>';
    $row = ['slug' => 'our-facebook-pages', 'title' => 'আমাদের অফিসিয়াল ফেসবুক পেজ', 'body' => $body, 'meta_title' => 'DutyFreeBD অফিসিয়াল ফেসবুক পেজ | DutyFree BD',
      'meta_description' => 'DutyFreeBD-এর সব অফিসিয়াল ফেসবুক পেজের তালিকা। ইমপোর্টেড পারফিউম, স্কিন কেয়ার ও লাইফস্টাইল পণ্য, ক্যাশ অন ডেলিভারি, সারা বাংলাদেশে।', 'active' => true, 'created_at' => now(), 'updated_at' => now()];
    foreach (['page_type' => 'static', 'status' => 'published', 'updated_by' => 'system'] as $c => $v) if (Schema::hasColumn('pages', $c)) $row[$c] = $v;
    DB::table('pages')->insert($row);
    try { DB::table('audit_logs')->insert(['user_id' => null, 'user_name' => 'system', 'action' => 'page.created', 'subject' => 'Page our-facebook-pages: official Facebook Pages hub for Google', 'meta' => json_encode(['approved_by' => 'Mohammad Faruk 2026-12-09']), 'ip' => null, 'created_at' => now(), 'updated_at' => now()]);
    } catch (\Throwable $e) {}
  }
  public function down(): void { if (Schema::hasTable('pages')) DB::table('pages')->where('slug', 'our-facebook-pages')->delete(); }
};
