<?php
namespace App\Support;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/** Marketing desks for the Live Office (owner 3 Dec 2026). Everything here is READ + DRAFT:
 *  - Meta ad insights per ad per day -> ad_insights_daily (ROAS), read-only; no budget/ad is ever changed.
 *  - Claude writes an ad review (recommendations) and creative drafts; drafts need an admin click before anything is posted.
 *  - Facebook page posts go out only when an admin scheduled them (or pressed approve on a draft).
 *  Schedules (all run from the existing background worker via tick(), Dhaka time): insights every 2h, post publisher every tick, post reach every 3h,
 *  ad review daily at 09:00, creative drafts every Monday 10:00. Switch everything off with setting mkt_hub_on=0. */
class MarketingHub {
  public static function on(): bool { return Procure::set('mkt_hub_on', '1') === '1'; }
  public static function ready(): bool { try { return Schema::hasTable('ad_insights_daily') && Schema::hasTable('social_posts'); } catch (\Throwable $e) { return false; } }
  private static function acct(): string { return preg_replace('/\D/', '', (string)Procure::set('meta_ad_account', '2303729536822063')); }

  public static function tick(): void {
    if (!self::on() || !self::ready()) return;
    $n = now('Asia/Dhaka');
    try { self::publishDue(); } catch (\Throwable $e) {}
    if (Cache::add('mkt.insights', 1, 7200)) { try { self::syncInsights(DB::table('ad_insights_daily')->exists() ? 3 : 30); } catch (\Throwable $e) {} }
    if (Cache::add('mkt.reach', 1, 10800)) { try { self::syncReach(); } catch (\Throwable $e) {} }
    if ($n->hour >= 9 && !DB::table('marketing_reports')->where('kind', 'ad_review')->where('for_date', $n->toDateString())->where('status', 'ok')->exists() && Cache::add('mkt.review', 1, 900)) { try { self::adReview(); } catch (\Throwable $e) {} }
    if ($n->dayOfWeekIso === 1 && $n->hour >= 10 && !DB::table('marketing_creatives')->where('made_by', 'AI')->where('created_at', '>=', $n->copy()->startOfDay()->utc())->exists() && Cache::add('mkt.creative', 1, 900)) { try { self::draftCreatives(); } catch (\Throwable $e) {} }
  }

  /** Pull per-ad insights for the last N Dhaka days into ad_insights_daily. Returns rows saved, or null when Meta could not be read. */
  public static function syncInsights(int $days = 3): ?int {
    $acc = self::acct(); if ($acc === '') return null;
    $to = Carbon::now('Asia/Dhaka'); $from = $to->copy()->subDays(max(1, $days) - 1); $n = 0;
    foreach (MetaAdExpense::tokens() as $id => $t) {
      if (++$n > 4) break;
      try {
        $url = 'https://graph.facebook.com/v21.0/act_' . $acc . '/insights';
        $q = ['level' => 'ad', 'fields' => 'ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,spend,impressions,clicks,actions,action_values', 'time_increment' => 1, 'limit' => 500, 'time_range' => json_encode(['since' => $from->toDateString(), 'until' => $to->toDateString()])];
        $saved = 0; $guard = 0;
        while ($url && $guard++ < 20) {
          $r = Http::timeout(30)->withToken($t)->get($url, $q); $q = [];
          if (!$r->ok()) { if ($saved === 0) continue 2; break; }
          foreach ((array)$r->json('data') as $row) {
            $pur = 0; $val = 0.0;
            foreach ((array)($row['actions'] ?? []) as $a) if (in_array($a['action_type'] ?? '', ['omni_purchase'], true)) $pur = (int)$a['value'];
            foreach ((array)($row['action_values'] ?? []) as $a) if (in_array($a['action_type'] ?? '', ['omni_purchase'], true)) $val = (float)$a['value'];
            DB::table('ad_insights_daily')->updateOrInsert(['day' => $row['date_start'], 'ad_id' => $row['ad_id']], ['ad_name' => $row['ad_name'] ?? null, 'adset_id' => $row['adset_id'] ?? null, 'adset_name' => $row['adset_name'] ?? null, 'campaign_id' => $row['campaign_id'] ?? null, 'campaign_name' => $row['campaign_name'] ?? null,
              'spend' => round((float)($row['spend'] ?? 0), 2), 'impressions' => (int)($row['impressions'] ?? 0), 'clicks' => (int)($row['clicks'] ?? 0), 'purchases' => $pur, 'purchase_value' => round($val, 2), 'updated_at' => now(), 'created_at' => now()]);
            $saved++;
          }
          $url = $r->json('paging.next');
        }
        Cache::put('lb.meta.tok', $id, 86400); Cache::put('mkt.insights.last', now()->toDateTimeString(), 86400 * 3); Cache::forget('mkt.insights.err');
        return $saved;
      } catch (\Throwable $e) {}
    }
    Cache::put('mkt.insights.err', 'Meta insights could not be read with any saved token', 86400);
    return null;
  }

  /** Per ad/campaign totals for the last N days. ROAS = purchase value / spend (Meta-reported purchases, not delivered orders). */
  public static function summary(int $days = 7): array {
    $from = now('Asia/Dhaka')->subDays($days - 1)->toDateString();
    $rows = DB::table('ad_insights_daily')->where('day', '>=', $from)->groupBy('ad_id', 'ad_name', 'campaign_name', 'adset_name')
      ->selectRaw('ad_id, ad_name, campaign_name, adset_name, sum(spend) spend, sum(impressions) imp, sum(clicks) clk, sum(purchases) pur, sum(purchase_value) val')->orderByDesc(DB::raw('sum(spend)'))->limit(60)->get();
    $out = []; $tot = ['spend' => 0, 'val' => 0, 'pur' => 0, 'clk' => 0, 'imp' => 0];
    foreach ($rows as $r) {
      $sp = (float)$r->spend; $v = (float)$r->val;
      $out[] = ['ad' => $r->ad_name ?: $r->ad_id, 'campaign' => $r->campaign_name, 'adset' => $r->adset_name, 'spend' => round($sp), 'imp' => (int)$r->imp, 'clicks' => (int)$r->clk, 'ctr' => $r->imp > 0 ? round($r->clk / $r->imp * 100, 2) : null, 'purchases' => (int)$r->pur, 'value' => round($v), 'roas' => $sp > 0 ? round($v / $sp, 2) : null, 'cpa' => $r->pur > 0 ? round($sp / $r->pur) : null];
      $tot['spend'] += $sp; $tot['val'] += $v; $tot['pur'] += (int)$r->pur; $tot['clk'] += (int)$r->clk; $tot['imp'] += (int)$r->imp;
    }
    $tk = (float)DB::table('tiktok_spend_daily')->where('day', '>=', $from)->sum('spend');
    return ['days' => $days, 'rows' => $out, 'total' => ['spend' => round($tot['spend']), 'value' => round($tot['val']), 'purchases' => $tot['pur'], 'roas' => $tot['spend'] > 0 ? round($tot['val'] / $tot['spend'], 2) : null, 'cpa' => $tot['pur'] > 0 ? round($tot['spend'] / $tot['pur']) : null], 'tiktok' => round($tk), 'last_sync' => Cache::get('mkt.insights.last'), 'error' => Cache::get('mkt.insights.err')];
  }

  // ---------- Facebook page posts
  private static function pageToken(string $pageId): ?string {
    $tok = DB::table('chat_pages')->where('page_id', $pageId)->value('token'); if (!$tok) return null;
    try { return Crypt::decryptString($tok); } catch (\Throwable $e) { return null; }
  }
  /** Post every scheduled post that is due. A failure is stored on the row (never retried in a loop). */
  public static function publishDue(): void {
    $due = DB::table('social_posts')->where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->limit(5)->get();
    foreach ($due as $p) {
      if (!DB::table('social_posts')->where('id', $p->id)->where('status', 'scheduled')->update(['status' => 'posting', 'updated_at' => now()])) continue;
      $tok = self::pageToken($p->page_id);
      if (!$tok) { DB::table('social_posts')->where('id', $p->id)->update(['status' => 'failed', 'error' => 'Page token not found', 'updated_at' => now()]); continue; }
      try {
        $img = (string)$p->image_url !== '';
        $r = Http::timeout(40)->withToken($tok)->asForm()->post('https://graph.facebook.com/v21.0/' . $p->page_id . ($img ? '/photos' : '/feed'), $img ? ['url' => $p->image_url, 'caption' => $p->message . ($p->link ? "\n" . $p->link : '')] : array_filter(['message' => $p->message, 'link' => $p->link]));
        $id = $r->json('post_id') ?: $r->json('id');
        if ($r->ok() && $id) { DB::table('social_posts')->where('id', $p->id)->update(['status' => 'posted', 'fb_post_id' => (string)$id, 'posted_at' => now(), 'error' => null, 'updated_at' => now()]); self::audit('post.sent', '#' . $p->id . ' ' . $p->page_name); }
        else { DB::table('social_posts')->where('id', $p->id)->update(['status' => 'failed', 'error' => mb_substr('HTTP ' . $r->status() . ' ' . ($r->json('error.message') ?? ''), 0, 300), 'updated_at' => now()]); }
      } catch (\Throwable $e) { DB::table('social_posts')->where('id', $p->id)->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 300), 'updated_at' => now()]); }
    }
  }
  /** Reactions / comments / shares (and reach when Meta still allows it) for posts of the last 14 days. */
  public static function syncReach(): void {
    foreach (DB::table('social_posts')->where('status', 'posted')->whereNotNull('fb_post_id')->where('posted_at', '>=', now()->subDays(14))->limit(40)->get() as $p) {
      $tok = self::pageToken($p->page_id); if (!$tok) continue;
      try {
        $r = Http::timeout(20)->withToken($tok)->get('https://graph.facebook.com/v21.0/' . $p->fb_post_id, ['fields' => 'reactions.summary(true).limit(0),comments.summary(true).limit(0),shares']);
        $u = ['stats_at' => now(), 'updated_at' => now()];
        if ($r->ok()) { $u += ['reactions' => (int)$r->json('reactions.summary.total_count'), 'comments' => (int)$r->json('comments.summary.total_count'), 'shares' => (int)$r->json('shares.count'), 'stats_error' => null]; } else { $u['stats_error'] = mb_substr('HTTP ' . $r->status() . ' ' . ($r->json('error.message') ?? ''), 0, 190); }
        $ins = Http::timeout(20)->withToken($tok)->get('https://graph.facebook.com/v21.0/' . $p->fb_post_id . '/insights', ['metric' => 'post_impressions_unique']);
        if ($ins->ok() && isset($ins->json('data')[0]['values'][0]['value'])) $u['reach'] = (int)$ins->json('data')[0]['values'][0]['value'];
        DB::table('social_posts')->where('id', $p->id)->update($u);
      } catch (\Throwable $e) {}
    }
  }

  // ---------- Claude (recommendations and drafts only)
  private static function claude(string $system, string $user, int $max = 2500): ?string {
    $key = Sms::secret('ai_key'); if (!$key) return null;
    try {
      $res = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])->timeout(90)->post('https://api.anthropic.com/v1/messages', ['model' => AiBrief::model(), 'max_tokens' => $max, 'system' => $system, 'messages' => [['role' => 'user', 'content' => $user]]]);
      if (!$res->ok()) { Cache::put('mkt.ai.err', 'HTTP ' . $res->status() . ' ' . mb_substr((string)($res->json('error.message') ?? ''), 0, 200), 3600); return null; }
      return trim(collect($res->json('content') ?? [])->where('type', 'text')->pluck('text')->implode("\n")) ?: null;
    } catch (\Throwable $e) { Cache::put('mkt.ai.err', mb_substr($e->getMessage(), 0, 200), 3600); return null; }
  }
  /** Daily review of the last 7 days of ads. Recommendations only: no budget, status or ad is changed. */
  public static function adReview(): ?int {
    $S = self::summary(7); if (empty($S['rows'])) return null;
    $sys = "তুমি DutyFreeBD-এর মার্কেটিং বিশ্লেষক। শুধু FACTS-এর সংখ্যা ব্যবহার করো, কোনো সংখ্যা বানাবে না। সহজ বাংলায়, প্লেইন টেক্সটে লেখো। ROAS মানে Meta-র রিপোর্ট করা ক্রয়-মূল্য ÷ খরচ (ডেলিভারি/রিটার্ন ধরা নেই—এটা উল্লেখ করো)। কাঠামো: (১) এক লাইন সারসংক্ষেপ (২) সেরা ৩টি বিজ্ঞাপন (৩) দুর্বল বিজ্ঞাপন ও কী করা যায়—শুধু পরামর্শ, বাজেট বা বিজ্ঞাপনে নিজে কিছু বদলানোর কথা বলবে না (৪) পরীক্ষা করার একটি আইডিয়া। কম ডেটায় (কম খরচ/কম ক্রয়) সিদ্ধান্ত না নিতে বলো।";
    $body = self::claude($sys, "FACTS:\n" . json_encode($S, JSON_UNESCAPED_UNICODE), 2000);
    $id = DB::table('marketing_reports')->insertGetId(['kind' => 'ad_review', 'for_date' => now('Asia/Dhaka')->toDateString(), 'body' => $body ?: 'AI রিপোর্ট তৈরি হয়নি: ' . (Cache::get('mkt.ai.err') ?: 'Claude API কী নেই'), 'facts' => json_encode($S, JSON_UNESCAPED_UNICODE), 'status' => $body ? 'ok' : 'failed', 'model' => AiBrief::model(), 'created_at' => now(), 'updated_at' => now()]);
    return $id;
  }
  /** Weekly creative DRAFTS for the best-selling in-stock products. Status "draft": an admin must approve; nothing is posted. */
  public static function draftCreatives(): int {
    $q = DB::table('order_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.created_at', '>=', now()->subDays(30));
    if (Schema::hasColumn('products', 'stock')) $q->where('p.stock', '>', 0);
    $top = $q->groupBy('p.id', 'p.name')->selectRaw('p.id, p.name, sum(i.qty) q')->orderByDesc(DB::raw('sum(i.qty)'))->limit(5)->get(); $n = 0;
    foreach ($top as $p) {
      $txt = self::claude("তুমি DutyFreeBD-এর বিজ্ঞাপন কপিরাইটার। পণ্যের নাম ছাড়া অন্য কোনো তথ্য (দাম, ডিসকাউন্ট, স্পেসিফিকেশন, উৎস, মজুত, ডেলিভারি সময়) নিজে বানাবে না। ছোট, বিশ্বাসযোগ্য, মিথ্যা তাড়া/অতিরঞ্জন ছাড়া। শুধু এই JSON দাও: {\"angle\":\"\",\"copy_bn\":\"\",\"copy_en\":\"\",\"visual_brief\":\"\"} — visual_brief: সাদা ব্যাকগ্রাউন্ড, মাঝখানে পণ্য, ক্লিন প্রিমিয়াম।", 'পণ্য: ' . $p->name, 900);
      if (!$txt) continue; $j = json_decode(trim(preg_replace('/^```(?:json)?|```$/m', '', $txt)), true); if (!is_array($j) || empty($j['copy_bn'])) continue;
      DB::table('marketing_creatives')->insert(['product_id' => $p->id, 'product_name' => $p->name, 'angle' => mb_substr((string)($j['angle'] ?? ''), 0, 160), 'copy_bn' => (string)$j['copy_bn'], 'copy_en' => (string)($j['copy_en'] ?? ''), 'visual_brief' => (string)($j['visual_brief'] ?? ''), 'status' => 'draft', 'made_by' => 'AI', 'created_at' => now(), 'updated_at' => now()]); $n++;
    }
    return $n;
  }
  public static function audit(string $action, string $subject): void {
    try { DB::table('audit_logs')->insert(['user_id' => auth()->id(), 'user_name' => auth()->user()->name ?? 'Marketing Hub', 'action' => 'marketinghub.' . $action, 'subject' => mb_substr($subject, 0, 200), 'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}
  }
}
