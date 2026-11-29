<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Support\Sms;
/**
 * Owner 30 Nov 2026 (approved in chat): ONE sentence of the knowledge base changes. A returning customer who is verified by the system is now told his last
 * delivery address and asked whether to send there again; without that verification the old rule stays (never read an old address aloud).
 * Only this sentence is replaced; every other word of the owner's text stays as it is. The text before the change is kept in ai_kb_backup_20261130b.
 */
return new class extends Migration {
  const OLD = 'পুরোনো গ্রাহকের আগের ঠিকানা/বিল না পড়ে শুধু জিজ্ঞেস করো: "আগের অর্ডারের ঠিকানাতেই পাঠাবো কি?"।';
  const NEW = 'পুরোনো গ্রাহক নতুন অর্ডার করতে চাইলে, শুধু তাঁর নিজের যাচাইকৃত একান্ত চ্যাটে (সিস্টেম যখন "RETURNING CUSTOMER" তথ্য দেয়) আগের ডেলিভারির ঠিকানাটি লিখে জিজ্ঞেস করো: "স্যার, আগেরবার আপনার অর্ডার [আগের ডেলিভারি ঠিকানা]-তে পাঠানো হয়েছিল। এবারও কি এই ঠিকানাতেই পাঠাব?" সম্মতি দিলে ঠিকানা ও ফোন আবার চাইবে না; কিছু বদলাতে চাইলে শুধু সেটিই নেবে; এই ধাপে পুরো ফোন নম্বর দেখাবে না; অর্ডার জমা দেওয়ার আগে পূর্ণ সারাংশ দেখিয়ে স্পষ্ট সম্মতি নেবে। সিস্টেম যাচাইকৃত তথ্য না দিলে আগের ঠিকানা/বিল কখনো পড়বে না, শুধু জিজ্ঞেস করবে: "আগের অর্ডারের ঠিকানাতেই পাঠাবো কি?"।';
  public function up(): void {
    $kb = (string)Sms::secret('ai_kb'); if ($kb === '' || mb_strpos($kb, self::OLD) === false) return;
    Sms::setSecret('ai_kb_backup_20261130b', $kb);
    Sms::setSecret('ai_kb', str_replace(self::OLD, self::NEW, $kb)); Cache::forget('ai.facts4');
    try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'Claude (owner request)', 'action'=>'ai.kb', 'subject'=>'Knowledge base: the old-address sentence replaced by the verified returning-customer rule (backup: ai_kb_backup_20261130b)', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
  }
  public function down(): void {
    $kb = (string)Sms::secret('ai_kb'); if ($kb !== '' && mb_strpos($kb, self::NEW) !== false) { Sms::setSecret('ai_kb', str_replace(self::NEW, self::OLD, $kb)); Cache::forget('ai.facts4'); }
  }
};
