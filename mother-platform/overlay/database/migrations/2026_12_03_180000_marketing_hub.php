<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Owner 3 Dec 2026 (Live Office, Marketing): the "not connected" marketing desks get a real home.
 *  ad_insights_daily   - Meta insights per ad per day (spend, clicks, purchases, purchase value) pulled by App\Support\MarketingHub.
 *  tiktok_spend_daily  - TikTok daily spend (typed in by the admin until a TikTok token is connected).
 *  marketing_creatives - creative pipeline: AI drafts -> admin approves/rejects. Nothing is published from here.
 *  social_posts        - Facebook page posts: draft -> scheduled -> posted/failed, with reach/engagement read back.
 *  marketing_reports   - AI written ad reviews (recommendations only; no budget or ad is changed automatically).
 *  Rollback: drop the five tables (nothing else depends on them). */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('ad_insights_daily')) Schema::create('ad_insights_daily', function (Blueprint $t) {
      $t->id(); $t->date('day'); $t->string('ad_id', 40); $t->string('ad_name', 255)->nullable(); $t->string('adset_id', 40)->nullable(); $t->string('adset_name', 255)->nullable();
      $t->string('campaign_id', 40)->nullable(); $t->string('campaign_name', 255)->nullable();
      $t->decimal('spend', 12, 2)->default(0); $t->unsignedBigInteger('impressions')->default(0); $t->unsignedBigInteger('clicks')->default(0);
      $t->unsignedInteger('purchases')->default(0); $t->decimal('purchase_value', 14, 2)->default(0); $t->timestamps();
      $t->unique(['day', 'ad_id']); $t->index('day'); $t->index('campaign_id');
    });
    if (!Schema::hasTable('tiktok_spend_daily')) Schema::create('tiktok_spend_daily', function (Blueprint $t) {
      $t->id(); $t->date('day')->unique(); $t->decimal('spend', 12, 2)->default(0); $t->string('currency', 8)->default('BDT'); $t->string('source', 20)->default('manual'); $t->string('by', 80)->nullable(); $t->timestamps();
    });
    if (!Schema::hasTable('marketing_creatives')) Schema::create('marketing_creatives', function (Blueprint $t) {
      $t->id(); $t->unsignedBigInteger('product_id')->nullable()->index(); $t->string('product_name', 255)->nullable(); $t->string('angle', 160)->nullable();
      $t->text('copy_bn')->nullable(); $t->text('copy_en')->nullable(); $t->text('visual_brief')->nullable(); $t->string('status', 20)->default('draft')->index();
      $t->string('made_by', 40)->default('AI'); $t->string('decided_by', 80)->nullable(); $t->timestamps();
    });
    if (!Schema::hasTable('social_posts')) Schema::create('social_posts', function (Blueprint $t) {
      $t->id(); $t->string('page_id', 40)->index(); $t->string('page_name', 160)->nullable(); $t->text('message'); $t->string('link', 500)->nullable(); $t->string('image_url', 500)->nullable();
      $t->timestamp('scheduled_at')->nullable()->index(); $t->string('status', 20)->default('draft')->index(); $t->string('fb_post_id', 80)->nullable(); $t->text('error')->nullable();
      $t->unsignedBigInteger('creative_id')->nullable(); $t->unsignedBigInteger('reach')->nullable(); $t->unsignedInteger('reactions')->nullable(); $t->unsignedInteger('comments')->nullable(); $t->unsignedInteger('shares')->nullable();
      $t->timestamp('stats_at')->nullable(); $t->string('stats_error', 200)->nullable(); $t->string('created_by', 80)->nullable(); $t->timestamp('posted_at')->nullable(); $t->timestamps();
    });
    if (!Schema::hasTable('marketing_reports')) Schema::create('marketing_reports', function (Blueprint $t) {
      $t->id(); $t->string('kind', 30)->index(); $t->date('for_date'); $t->text('body'); $t->text('facts')->nullable(); $t->string('status', 12)->default('ok'); $t->string('model', 60)->nullable(); $t->timestamps();
    });
  }
  public function down(): void { foreach (['marketing_reports', 'social_posts', 'marketing_creatives', 'tiktok_spend_daily', 'ad_insights_daily'] as $x) Schema::dropIfExists($x); }
};
