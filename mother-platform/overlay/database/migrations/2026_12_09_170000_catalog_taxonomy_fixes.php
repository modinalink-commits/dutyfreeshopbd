<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** SEO catalogue clean-up: Pringles snacks out of Beauty > Skincare (301 from old URL), Ralph Lauren brand on Polo products, "cotton" -> "carton" typo in cigarette descriptions. Idempotent and guarded. */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('products') || !Schema::hasTable('categories')) return;
    $beauty = DB::table('categories')->where('slug', 'beauty')->value('id');
    $daily = DB::table('categories')->where('slug', 'daily-needs')->value('id');
    if ($beauty && $daily) {
      $sub = DB::table('products')->where('category_id', $daily)->where('name', 'ilike', 'pringles%')->whereNotNull('sub')->value('sub');
      if ($sub) {
        $cols = ['id', 'name', 'ext_id', 'sub', 'sub_sub', 'path_slug', 'category_id'];
        $hit = DB::table('products')->where('category_id', $beauty)->where('name', 'ilike', 'pringles%')->get($cols);
        $old = []; foreach ($hit as $p) $old[$p->id] = \App\Http\Controllers\StoreController::url($p);
        if ($hit->isNotEmpty()) {
          DB::table('products')->whereIn('id', $hit->pluck('id'))->update(['category_id' => $daily, 'sub' => $sub, 'sub_sub' => null, 'path_slug' => null]);
          \App\Support\Slugs::assignAll();
          if (Schema::hasColumn('order_items', 'cat_id')) DB::table('order_items')->whereIn('product_id', $hit->pluck('id'))->update(['cat_id' => $daily]);
          if (Schema::hasTable('seo_redirects')) foreach (DB::table('products')->whereIn('id', $hit->pluck('id'))->get($cols) as $p) {
            $new = \App\Http\Controllers\StoreController::url($p);
            if (($old[$p->id] ?? '') !== '' && $old[$p->id] !== $new) \App\Support\SeoMgr::addRedirect($old[$p->id], $new, 301, 'taxonomy-fix');
          }
        }
      }
    }
    if (Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id')) {
      $rl = DB::table('brands')->where('name', 'ilike', 'ralph lauren')->value('id');
      if ($rl) DB::table('products')->whereNull('brand_id')->where('name', 'ilike', 'polo %')->update(['brand_id' => $rl]);
    }
    if (Schema::hasColumn('products', 'description')) {
      $smoke = DB::table('categories')->where('slug', 'cigarette-vape')->value('id');
      if ($smoke) foreach (DB::table('products')->where('category_id', $smoke)->where('description', 'ilike', '%cotton%')->get(['id', 'description']) as $p) {
        $n = preg_replace('/\b(\d+|one|1)\s+cotton\b/i', '$1 carton', (string)$p->description);
        if ($n !== $p->description) DB::table('products')->where('id', $p->id)->update(['description' => $n]);
      }
    }
    try { DB::table('audit_logs')->insert(['user_id' => null, 'user_name' => 'system', 'action' => 'seo.taxonomy_fix', 'subject' => 'Pringles category, Polo brand, carton typo', 'meta' => json_encode(['approved_by' => 'Mohammad Faruk 2026-12-09']), 'ip' => null, 'created_at' => now()]); } catch (\Throwable $e) {}
  }
  public function down(): void {}
};
