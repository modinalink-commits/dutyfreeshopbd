<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Live Office departments (owner, 3 Dec 2026). One place that says, for every desk outside the photo: which real tables/services it reads,
 *  what it analyses, how it is wired, and what is still missing. Everything numeric is a real read (never invented); a source that is absent returns null,
 *  and the screen shows "—". Read-only: nothing here changes data. */
class OfficeDepts {
  private static function q(callable $f) { try { return $f(); } catch (\Throwable $e) { return null; } }
  private static function t(string $tbl): bool { try { return Schema::hasTable($tbl); } catch (\Throwable $e) { return false; } }
  private static function tk($n): string { return $n === null ? '—' : '৳ ' . number_format((float)$n, 0); }
  private static function nn($n): string { return $n === null ? '—' : number_format((float)$n, 0); }
  private static function spend(string $from): ?float {
    return self::q(fn() => (float)DB::table('account_entries as a')->join('expense_purposes as p', 'p.id', '=', 'a.purpose_id')->where('a.direction', 'expense')->where('p.name', 'Meta Ads')->where('a.entry_date', '>=', $from)->sum('a.amount'));
  }

  public static function build(): array {
    $tz = 'Asia/Dhaka'; $m1 = now($tz)->startOfMonth()->toDateString(); $d7 = now($tz)->subDays(6)->toDateString(); $d30 = now($tz)->subDays(29)->toDateString();
    $u7 = now()->subDays(7); $u30 = now()->subDays(30); $out = [];
    $ok = fn($v) => $v !== null; $step = fn(string $s, bool $done) => ['t' => $s, 'ok' => $done];

    // ---- 1. Marketing desk
    $sms7 = self::q(fn() => (int)DB::table('sms_logs')->where('created_at', '>=', $u7)->count());
    $wa7 = self::q(fn() => (int)DB::table('wa_campaign_recipients')->where('created_at', '>=', $u7)->count());
    $push7 = self::q(fn() => (int)DB::table('push_campaigns')->where('created_at', '>=', $u7)->count());
    $run = self::q(fn() => (int)DB::table('sms_campaigns')->whereIn('status', ['running', 'scheduled'])->count());
    $sp30 = self::spend($d30); $ord30 = self::q(fn() => (int)DB::table('orders')->where('created_at', '>=', $u30)->whereNotIn('status', ['Cancel', 'Cancelled', 'Returned'])->count());
    $cpo = ($sp30 !== null && $ord30) ? $sp30 / $ord30 : null;
    $out[] = ['id' => 'marketing', 'name' => 'মার্কেটিং ডেস্ক', 'status' => 'part', 'owner' => 'marketing', 'raw' => ['running' => $run],
      'kpis' => [['গত ৭ দিনে SMS', self::nn($sms7)], ['WhatsApp ক্যাম্পেইন প্রাপক (৭ দিন)', self::nn($wa7)], ['পুশ ক্যাম্পেইন (৭ দিন)', self::nn($push7)], ['চলমান/নির্ধারিত SMS ক্যাম্পেইন', self::nn($run)]],
      'insights' => array_values(array_filter([$cpo !== null ? 'গত ৩০ দিনে Meta খরচ ' . self::tk($sp30) . ' ÷ ' . self::nn($ord30) . 'টি সফল অর্ডার = অর্ডার প্রতি আনুমানিক ' . self::tk($cpo) . ' (সব উৎসের অর্ডার ধরে)' : null])),
      'flow' => ['ক্যাম্পেইন তৈরি (SMS / WhatsApp / Push / ভয়েস)', 'অডিয়েন্স = সেগমেন্ট + অপ্ট-আউট বাদ', 'অ্যাডমিন অনুমোদন', 'পাঠানো → ডেলিভারি স্ট্যাটাস', 'অর্ডার/রাজস্ব মিলিয়ে ফলাফল'],
      'does' => ['সব চ্যানেলের ক্যাম্পেইন এক ডেস্কে দেখায়', 'একই গ্রাহককে বারবার মেসেজ যাচ্ছে কিনা দেখে', 'চলমান ক্যাম্পেইনের অবস্থা জানায়'],
      'analysis' => ['চ্যানেল অনুযায়ী পাঠানো ও ডেলিভার হার', 'অর্ডার প্রতি বিজ্ঞাপন খরচ', 'কোন ক্যাম্পেইনে লাভ হয়েছে (ক্যাম্পেইন লাভ পেজ)'],
      'setup' => [$step('SMS ক্যাম্পেইন', self::t('sms_campaigns')), $step('WhatsApp ক্যাম্পেইন', self::t('wa_campaigns')), $step('Push ক্যাম্পেইন', self::t('push_campaigns')), $step('Meta খরচ লেজারে স্বয়ংক্রিয়', (bool)self::q(fn() => MetaAdExpense::on())), $step('ক্রিয়েটিভ পাইপলাইন (Claude খসড়া → অনুমোদন)', self::t('marketing_creatives')), $step('সাপ্তাহিক খসড়া শিডিউল (সোমবার ১০টা)', self::t('marketing_creatives'))],
      'links' => [['ক্রিয়েটিভ পাইপলাইন', '/admin/marketing-hub'], ['ক্যাম্পেইন', '/admin/campaigns'], ['SMS', '/admin/sms'], ['WhatsApp', '/admin/whatsapp/campaigns'], ['পুশ', '/admin/push']]];

    // ---- 2. SEO
    $gsc = (bool)self::q(fn() => GoogleSeo::key()); $nf = self::q(fn() => (int)DB::table('not_found_log')->where('fixed', false)->where('last_seen', '>=', now()->subDays(7))->count());
    $top = self::q(fn() => DB::table('not_found_log')->where('fixed', false)->where('last_seen', '>=', now()->subDays(7))->orderByDesc('hits')->limit(3)->get(['path', 'hits'])->map(fn($r) => '৪০৪: ' . mb_substr($r->path, 0, 60) . ' (' . $r->hits . ' বার)')->all()) ?? [];
    $red = self::q(fn() => (int)DB::table('seo_redirects')->count());
    $out[] = ['id' => 'seo', 'name' => 'এসইও', 'status' => $gsc ? 'live' : 'ready', 'owner' => 'marketing',
      'kpis' => [['Search Console সংযোগ', $gsc ? 'সংযুক্ত' : 'কী বাকি'], ['অমীমাংসিত ৪০৪ পথ (৭ দিন)', self::nn($nf)], ['সেট করা রিডাইরেক্ট', self::nn($red)]],
      'insights' => $top,
      'flow' => ['Google সার্ভিস অ্যাকাউন্ট কী (একবার বসানো)', 'Search Console থেকে ক্লিক/ইমপ্রেশন/র‍্যাংক পড়া', 'সাইটের ৪০৪ ও রিডাইরেক্ট লগের সাথে মেলানো', 'ঠিক করার তালিকা'],
      'does' => ['ভাঙা লিংক (৪০৪) ধরে রিডাইরেক্টের প্রস্তাব দেয়', 'পেজ/ক্যাটাগরি/ব্র্যান্ডের মেটা-এসইও স্বয়ংক্রিয় ভরে'],
      'analysis' => ['কোন কীওয়ার্ডে র‍্যাংক পড়ছে/উঠছে', 'যে পেজ ইমপ্রেশন পায় কিন্তু ক্লিক পায় না', '৪০৪ থেকে হারানো ট্রাফিক'],
      'setup' => [$step('Search Console সার্ভিস অ্যাকাউন্ট কী', $gsc), $step('৪০৪ লগ চালু', self::t('not_found_log')), $step('রিডাইরেক্ট টেবিল', self::t('seo_redirects')), $step('স্বয়ংক্রিয় মেটা-এসইও', true)],
      'links' => [['Live Dashboard · Google সেটআপ', '/admin/live-dashboard/google'], ['এসইও', '/admin/seo']]];

    // ---- 3. Website & development
    $dep = self::q(fn() => DB::table('deployments')->orderByDesc('id')->first(['version', 'subject', 'status', 'finished_at', 'created_at']));
    $fail7 = self::q(fn() => (int)DB::table('deployments')->where('created_at', '>=', $u7)->whereIn('status', ['Failed', 'failed', 'Error'])->count());
    $iss = self::q(fn() => (int)DB::table('deploy_issues')->where('status', 'open')->count());
    $out[] = ['id' => 'web', 'name' => 'ওয়েবসাইট ও ডেভেলপমেন্ট', 'status' => 'live', 'owner' => 'dev',
      'kpis' => [['সর্বশেষ ডিপ্লয়', $dep ? ($dep->status . ' · ' . ($dep->version ?: '—')) : '—'], ['গত ৭ দিনে ব্যর্থ ডিপ্লয়', self::nn($fail7)], ['খোলা ডিপ্লয় সমস্যা', self::nn($iss)]],
      'insights' => array_values(array_filter([$dep && $dep->subject ? 'শেষ পরিবর্তন: ' . mb_substr($dep->subject, 0, 90) : null, $iss ? $iss . 'টি সমস্যা খোলা — ডিপ্লয় সেন্টারে দেখুন' : null])),
      'flow' => ['কোড পুশ (main)', 'অটো ডিপ্লয় ও স্বাস্থ্য পরীক্ষা', 'সমস্যা হলে ডিপ্লয় ইস্যু তৈরি', 'রোলব্যাক পথ'],
      'does' => ['প্রতিটি রিলিজের স্ট্যাটাস, সময় ও ব্যর্থতা ধরে রাখে', 'সাইট স্বাস্থ্য সমস্যা আগে ধরে'],
      'analysis' => ['ব্যর্থ ডিপ্লয়ের হার', 'কোন সার্ভিসে বারবার সমস্যা', 'পেজ স্পিড ও ত্রুটি (Sentry সংযুক্ত হলে)'],
      'setup' => [$step('ডিপ্লয় লগ', self::t('deployments')), $step('ডিপ্লয় ইস্যু ট্র্যাকার', self::t('deploy_issues')), $step('Sentry এরর রিপোর্ট', true)],
      'links' => [['ডিপ্লয় সেন্টার', '/admin/deploy']]];

    // ---- 4. Returns & complaints
    $om = self::q(fn() => (int)DB::table('orders')->where('created_at', '>=', now($tz)->startOfMonth()->utc())->count());
    $rm = self::q(fn() => (int)DB::table('orders')->where('created_at', '>=', now($tz)->startOfMonth()->utc())->where('status', 'Returned')->count());
    $cm = self::q(fn() => (int)DB::table('orders')->where('created_at', '>=', now($tz)->startOfMonth()->utc())->whereIn('status', ['Cancel', 'Cancelled'])->count());
    $newMsg = self::q(fn() => (int)DB::table('contact_messages')->where('status', 'new')->count());
    $pr = self::q(fn() => (int)DB::table('order_past_returns')->count());
    $out[] = ['id' => 'returns', 'name' => 'রিটার্ন ও অভিযোগ', 'status' => 'live', 'owner' => 'support',
      'kpis' => [['এই মাসে রিটার্ন', self::nn($rm) . ($om ? ' (' . round($rm / max(1, $om) * 100, 1) . '%)' : '')], ['এই মাসে বাতিল', self::nn($cm) . ($om ? ' (' . round($cm / max(1, $om) * 100, 1) . '%)' : '')], ['নতুন যোগাযোগ বার্তা', self::nn($newMsg)], ['আগের রিটার্ন রেকর্ড', self::nn($pr)]],
      'insights' => array_values(array_filter([$om && $rm !== null ? 'এই মাসের ' . $om . 'টি অর্ডারের মধ্যে ' . $rm . 'টি ফেরত, ' . $cm . 'টি বাতিল' : null])),
      'flow' => ['অর্ডার স্ট্যাটাস Returned/Cancel', 'আংশিক রিটার্ন (খুচরা প্যাকেট) নিয়ম', 'কুরিয়ার রিটার্ন ইভেন্ট মেলানো', 'কারণ ধরে বিশ্লেষণ'],
      'does' => ['রিটার্ন ও বাতিলের হার মাসিক দেখায়', 'যোগাযোগ ফর্মের অভিযোগ জমা রাখে'],
      'analysis' => ['কোন কুরিয়ার/এলাকা/প্রোডাক্টে রিটার্ন বেশি', 'বাতিলের কারণ', 'অভিযোগের উত্তর সময়'],
      'setup' => [$step('অর্ডার স্ট্যাটাস লগ', self::t('order_status_logs')), $step('আগের রিটার্ন', self::t('order_past_returns')), $step('যোগাযোগ বার্তা', self::t('contact_messages')), $step('রিটার্নের কারণ আলাদা ফিল্ড', false)],
      'links' => [['রিটার্ন', '/admin/returns'], ['অর্ডার', '/admin/orders']]];

    // ---- 5. Referral & affiliate
    $rf = self::q(fn() => (int)DB::table('referrals')->count()); $rf30 = self::q(fn() => (int)DB::table('referrals')->where('created_at', '>=', $u30)->count());
    $rw = self::q(fn() => (float)DB::table('referrals')->where('status', 'rewarded')->sum('reward'));
    $wd = self::q(fn() => DB::table('withdraw_requests')->where('status', 'pending')->selectRaw('count(*) n, coalesce(sum(amount),0) s')->first());
    $out[] = ['id' => 'referral', 'name' => 'রেফারেল ও অ্যাফিলিয়েট', 'status' => 'live', 'owner' => 'marketing',
      'kpis' => [['মোট রেফারেল', self::nn($rf)], ['গত ৩০ দিনে', self::nn($rf30)], ['দেওয়া রিওয়ার্ড', self::tk($rw)], ['পেন্ডিং উইথড্র', $wd ? self::nn($wd->n) . ' · ' . self::tk($wd->s) : '—']],
      'insights' => array_values(array_filter([$wd && $wd->n > 0 ? $wd->n . 'টি উইথড্র অনুরোধ অনুমোদনের অপেক্ষায়' : null])),
      'flow' => ['গ্রাহকের নিজস্ব রেফারেল লিংক', 'নতুন গ্রাহকের প্রথম অর্ডার', 'সফল ডেলিভারির পর রিওয়ার্ড লেজারে', 'উইথড্র অনুরোধ → অনুমোদন'],
      'does' => ['রেফারেল থেকে আসা অর্ডার ও রিওয়ার্ড হিসাব করে', 'প্রতারণা এড়াতে প্রথম অর্ডার/ডেলিভারি দেখে রিওয়ার্ড দেয়'],
      'analysis' => ['কোন রেফারার সবচেয়ে বেশি সফল অর্ডার আনে', 'রেফারেল থেকে রাজস্ব বনাম রিওয়ার্ড খরচ', 'পেন্ডিং বনাম দেওয়া রিওয়ার্ড'],
      'setup' => [$step('রেফারেল টেবিল', self::t('referrals')), $step('রিওয়ার্ড লেজার', self::t('referral_ledger')), $step('উইথড্র অনুরোধ', self::t('withdraw_requests'))],
      'links' => [['রেফারেল', '/admin/referral']]];

    // ---- 6. Campaign analysis (Meta)
    $sp7 = self::spend($d7); $spm = self::spend($m1);
    $out[] = ['id' => 'adsan', 'name' => 'ক্যাম্পেইন অ্যানালাইসিস', 'status' => $sp30 !== null && $sp30 > 0 ? 'part' : 'ready', 'owner' => 'marketing',
      'kpis' => [['Meta খরচ (৭ দিন)', self::tk($sp7)], ['Meta খরচ (এই মাস)', self::tk($spm)], ['সফল অর্ডার (৩০ দিন)', self::nn($ord30)], ['অর্ডার প্রতি খরচ (৩০ দিন)', self::tk($cpo)]],
      'insights' => array_values(array_filter([$cpo !== null ? 'অর্ডার প্রতি বিজ্ঞাপন খরচ ' . self::tk($cpo) . ' — প্রোডাক্টের মার্জিনের সাথে মিলিয়ে দেখুন' : null, 'TikTok বিজ্ঞাপনের খরচ এখনো লেজারে আসে না'])),
      'flow' => ['বিজ্ঞাপন-ওয়ারি ROAS: Meta Insights প্রতি ২ ঘণ্টায় ডেটাবেসে, সকাল ৯টায় Claude রিভিউ (শুধু পরামর্শ)', 'Meta বিজ্ঞাপন অ্যাকাউন্ট থেকে দৈনিক খরচ (স্বয়ংক্রিয়, লেজারে "Meta Ads")', 'অর্ডারের উৎস ও Pixel/CAPI ইভেন্ট', 'খরচ ÷ সফল (ডেলিভার্ড) অর্ডার', 'দুর্বল বিজ্ঞাপনের তালিকা (অনুমোদনসহ)'],
      'does' => ['দৈনিক বিজ্ঞাপন খরচ হিসাবের খাতায় তোলে', 'বিজ্ঞাপন খরচ লাভ থেকে বাদ দেয়'],
      'analysis' => ['ROAS ও অর্ডার প্রতি খরচ', 'ডেলিভার্ড বনাম রিটার্ন/বাতিল অর্ডার (গুণগত মান)', 'বিজ্ঞাপন-ওয়ারি ফলাফল — Meta Insights সংযোগে'],
      'setup' => [$step('Meta খরচ লেজারে স্বয়ংক্রিয়', (bool)self::q(fn() => MetaAdExpense::on())), $step('Meta Pixel + CAPI', true), $step('বিজ্ঞাপন-ওয়ারি ROAS পাইপলাইন (Insights → ডেটাবেস, প্রতি ২ ঘণ্টায়)', self::t('ad_insights_daily')), $step('দৈনিক AI বিজ্ঞাপন রিভিউ (সকাল ৯টা)', self::t('marketing_reports')), $step('TikTok খরচ হাতে এন্ট্রি', self::t('tiktok_spend_daily')), $step('TikTok খরচ স্বয়ংক্রিয় (টোকেন সংযুক্ত নয়)', false)],
      'links' => [['মার্কেটিং হাব (ROAS · TikTok)', '/admin/marketing-hub'], ['ক্যাম্পেইন লাভ', '/admin/campaigns'], ['Sales Funnel', '/admin/funnel']]];

    // ---- 7. Social posts
    $cm7 = self::q(fn() => DB::table('chat_comments')->where('created_at', '>=', $u7)->selectRaw("count(*) n, sum(case when status='replied' then 1 else 0 end) r")->first());
    $pg = self::q(fn() => (int)DB::table('chat_pages')->count()); $bl = self::q(fn() => (int)DB::table('posts')->where('active', true)->where('published_at', '>=', $u30)->count());
    $out[] = ['id' => 'social', 'name' => 'সোশ্যাল পোস্ট', 'status' => 'part', 'owner' => 'marketing',
      'kpis' => [['সংযুক্ত Facebook পেজ', self::nn($pg)], ['কমেন্ট (৭ দিন)', $cm7 ? self::nn($cm7->n) . ' · উত্তর ' . self::nn($cm7->r) : '—'], ['ব্লগ পোস্ট (৩০ দিন)', self::nn($bl)]],
      'insights' => array_values(array_filter([$cm7 && $cm7->n > 0 ? 'কমেন্টে উত্তর হার ' . round(($cm7->r / max(1, $cm7->n)) * 100) . '%' : null])),
      'flow' => ['পেজ সংযোগ (আছে) → কমেন্ট ও মেসেজ ইনবক্সে', 'কমেন্ট স্বয়ংক্রিয় উত্তর নিয়ম', 'পোস্ট পরিকল্পনা → অনুমোদন → শিডিউল (বাকি)'],
      'does' => ['পেজের কমেন্ট ধরে টেমপ্লেট অনুযায়ী উত্তর দেয়', 'ব্লগ স্বয়ংক্রিয় প্রকাশ'],
      'analysis' => ['কোন পোস্টে বেশি কমেন্ট/লিড', 'কমেন্ট থেকে অর্ডারে রূপান্তর', 'উত্তর দেওয়ার গড় সময়'],
      'setup' => [$step('Facebook পেজ সংযোগ', (bool)$pg), $step('কমেন্ট স্বয়ংক্রিয় উত্তর', self::t('chat_comments')), $step('পোস্ট শিডিউলার (পেজে পোস্ট, প্রতি মিনিটে)', self::t('social_posts')), $step('পোস্ট-ওয়ারি রিচ/এনগেজমেন্ট পড়া (প্রতি ৩ ঘণ্টায়)', self::t('social_posts'))],
      'links' => [['পোস্ট শিডিউলার', '/admin/marketing-hub'], ['কমেন্ট', '/admin/chat/comments'], ['চ্যাট সেটিংস', '/admin/chat-settings']]];

    // ---- 8. Compliance & legal
    $cd = self::q(fn() => DB::table('compliance_documents')->where('status', 'active')->get(['id', 'name', 'kind', 'number', 'expires_on']));
    $today = now($tz)->toDateString(); $in60 = now($tz)->addDays(60)->toDateString();
    $exp = $cd ? $cd->filter(fn($r) => $r->expires_on && $r->expires_on < $today)->count() : null;
    $soon = $cd ? $cd->filter(fn($r) => $r->expires_on && $r->expires_on >= $today && $r->expires_on <= $in60)->count() : null;
    $out[] = ['id' => 'legal', 'name' => 'আইন ও কমপ্লায়েন্স', 'status' => ($cd && $cd->count() > 0) ? 'live' : 'ready', 'owner' => 'cao',
      'kpis' => [['নথি', self::nn($cd ? $cd->count() : null)], ['মেয়াদ শেষ', self::nn($exp)], ['৬০ দিনের মধ্যে শেষ হবে', self::nn($soon)]],
      'insights' => array_values(array_filter([$exp ? $exp . 'টি নথির মেয়াদ শেষ — নবায়ন দরকার' : null, $soon ? $soon . 'টি নথির মেয়াদ ৬০ দিনের মধ্যে শেষ' : null])),
      'flow' => ['নথি যোগ (ট্রেড লাইসেন্স, TIN, VAT, DBID, ব্যাংক...)', 'মেয়াদ তারিখ থেকে স্বয়ংক্রিয় সতর্কতা', 'নবায়নের পর তারিখ হালনাগাদ'],
      'does' => ['প্রতিষ্ঠানের কাগজপত্রের মেয়াদ ট্র্যাক করে', '৬০ দিন আগে থেকে সতর্ক করে'],
      'analysis' => ['কোন নথির মেয়াদ কবে শেষ', 'নবায়ন বাকি তালিকা'],
      'setup' => [$step('নথি টেবিল তৈরি', self::t('compliance_documents')), $step('প্রথম নথি যোগ করা হয়েছে', (bool)($cd && $cd->count())), $step('মেয়াদ সতর্কতা অ্যাডমিন অ্যালার্টে', true)],
      'docs' => $cd ? $cd->map(fn($r) => ['id' => (int)$r->id, 'name' => $r->name, 'kind' => $r->kind, 'number' => $r->number, 'expires' => $r->expires_on])->all() : [],
      'links' => []];

    // ---- 9. AI follow-up
    $fe = self::q(fn() => DB::table('chat_follow_events')->where('created_at', '>=', now()->subDay())->groupBy('event')->selectRaw('event, count(*) n')->pluck('n', 'event')->all()) ?? [];
    $out[] = ['id' => 'followai', 'name' => 'ফলো-আপ AI', 'status' => self::t('chat_follow_events') ? 'live' : 'ready', 'owner' => 'followai',
      'kpis' => [['২৪ ঘণ্টায় নির্ধারিত', self::nn($fe['set'] ?? 0)], ['পাঠানো', self::nn($fe['sent'] ?? 0)], ['ব্যর্থ', self::nn($fe['failed'] ?? 0)], ['শেষ/বাতিল', self::nn(($fe['ended'] ?? 0) + ($fe['cancelled'] ?? 0))]],
      'insights' => [],
      'flow' => ['চ্যাটে ফলো-আপ সময় নির্ধারণ', 'সময় হলে স্বয়ংক্রিয় মেসেজ', 'গ্রাহক উত্তর দিলে বন্ধ', 'প্রতিটি ঘটনা লগে'],
      'does' => ['উত্তর না পাওয়া গ্রাহককে নির্ধারিত সময়ে মনে করায়'],
      'analysis' => ['ফলো-আপের পর উত্তর/অর্ডার হার', 'ব্যর্থ হওয়ার কারণ'],
      'setup' => [$step('ফলো-আপ ইভেন্ট লগ', self::t('chat_follow_events'))], 'links' => [['চ্যাট', '/admin/chat']]];

    // ---- 10. AI / API usage
    $au = self::q(fn() => AiUsage::month());
    $out[] = ['id' => 'aiapi', 'name' => 'AI / API খরচ', 'status' => ($au && $au['calls'] > 0) ? 'live' : 'ready', 'owner' => 'admin',
      'kpis' => [['এই মাসে AI কল', self::nn($au['calls'] ?? null)], ['মোট টোকেন', self::nn($au['tokens'] ?? null)], ['খরচ (USD)', $au && $au['usd_total'] !== null ? '$ ' . $au['usd_total'] : 'দাম সেট করুন'], ['খরচ (৳)', $au && $au['bdt_total'] !== null ? self::tk($au['bdt_total']) : 'রেট সেট করুন']],
      'insights' => array_values(array_filter([$au && !$au['priced'] ? 'টোকেন গোনা চালু। খরচ দেখতে সেটিংসে ai_price_in_usd, ai_price_out_usd (প্রতি ১০ লক্ষ টোকেনের দাম) ও usd_bdt রেট দিন — আমি কোনো দাম আন্দাজ করিনি' : null])),
      'flow' => ['প্রতিটি Anthropic API কল স্বয়ংক্রিয় ধরা পড়ে', 'এজেন্ট, মডেল, ইনপুট/আউটপুট টোকেন লগে', 'দাম সেট থাকলে ডলার ও টাকায় খরচ', 'খরচ কেন্দ্রের AI/API ট্যাবে'],
      'does' => ['কোন AI এজেন্ট কত টোকেন খরচ করছে দেখায়'],
      'analysis' => ['এজেন্ট অনুযায়ী খরচ', 'অস্বাভাবিক বাড়তি ব্যবহার', 'ব্যর্থ কল'],
      'setup' => [$step('ব্যবহার লগ টেবিল', self::t('ai_usage_logs')), $step('স্বয়ংক্রিয় টোকেন গণনা', true), $step('টোকেন-মূল্য সেট করা', (bool)($au && $au['priced'])), $step('ডলার→টাকা রেট', (bool)($au && $au['rate']))],
      'links' => [['সেটিংস', '/admin/settings']]];
    return $out;
  }
}
