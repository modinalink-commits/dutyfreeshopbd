<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 4 Dec 2026 (SEO remediation, priority 3): three blazers (ids 39081 Navy DX039081, 39080 Black DX039080, 39079 Black DX039079, three separate records) sat under Fashion > Men's Panjabi.
 *  They move to the live "Men's Blazers & Suits" sub-category (the exact sub text is copied from the existing Safari Blazer record, id 37796). Only rows that still say Men's Panjabi and still carry these exact SKUs/names are touched.
 *  The old addresses answer with the existing one-step 301 (NotFoundWatch exact unique slug match). Rollback puts them back under Men's Panjabi. */
return new class extends Migration {
  private const IDS = [39081 => 'DX039081', 39080 => 'DX039080', 39079 => 'DX039079'];
  public function up(): void {
    if (!Schema::hasTable('products') || !Schema::hasColumn('products', 'sub')) return;
    $to = DB::table('products')->where('id', 37796)->value('sub');
    if (!$to || stripos((string)$to, 'blazer') === false) return; // reference record missing or changed: do nothing
    foreach (self::IDS as $id => $sku) {
      $p = DB::table('products')->where('id', $id)->where('sku', $sku)->where('name', 'ilike', '%blazer%')->where('sub', "Men's Panjabi")->first();
      if (!$p) continue;
      DB::table('products')->where('id', $id)->update(['sub' => $to, 'updated_at' => now()]);
      try { // explicit one-step 301 from the old address to the new canonical one
        $cs = DB::table('categories')->where('id', $p->category_id)->value('slug');
        if ($cs && $p->path_slug && Schema::hasTable('seo_redirects')) \App\Support\SeoMgr::addRedirect('/' . $cs . '/' . \App\Support\Slugs::subSlug("Men's Panjabi") . '/' . $p->path_slug, '/' . $cs . '/' . \App\Support\Slugs::subSlug($to) . '/' . $p->path_slug, 301, 'blazer-fix');
      } catch (\Throwable $e) {}
    }
  }
  public function down(): void {
    if (!Schema::hasTable('products')) return;
    $to = DB::table('products')->where('id', 37796)->value('sub');
    if ($to) foreach (self::IDS as $id => $sku) DB::table('products')->where('id', $id)->where('sku', $sku)->where('sub', $to)->update(['sub' => "Men's Panjabi", 'updated_at' => now()]);
  }
};
