<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** SEO: fix obvious spelling typos in product names (and their URL slugs) with a 301 from the old URL. Idempotent; only touches products that still contain a typo. */
return new class extends Migration {
  private array $map = ['expresss' => 'express', 'marlboloro' => 'marlboro', 'strwberry' => 'strawberry', 'daimond' => 'diamond', 'germeny' => 'germany'];
  public function up(): void {
    if (!Schema::hasTable('products')) return;
    $cols = ['id', 'name', 'ext_id', 'sub', 'sub_sub', 'path_slug', 'category_id'];
    $hit = DB::table('products')->where(function ($q) { foreach ($this->map as $bad => $_) $q->orWhere('name', 'ilike', '%' . $bad . '%'); })->get($cols);
    if ($hit->isEmpty()) return;
    $old = []; $ids = [];
    foreach ($hit as $p) { $old[$p->id] = \App\Http\Controllers\StoreController::url($p); $ids[] = $p->id; }
    foreach ($hit as $p) {
      $n = $p->name;
      foreach ($this->map as $bad => $good) $n = preg_replace_callback('/' . $bad . '/i', fn($m) => ctype_upper($m[0][0]) ? ucfirst($good) : $good, $n);
      $u = ['name' => $n, 'path_slug' => null];
      if (Schema::hasColumn('products', 'meta_title')) { $mt = (string)DB::table('products')->where('id', $p->id)->value('meta_title'); foreach ($this->map as $bad => $good) $mt = preg_replace_callback('/' . $bad . '/i', fn($m) => ctype_upper($m[0][0]) ? ucfirst($good) : $good, $mt); $u['meta_title'] = $mt; }
      DB::table('products')->where('id', $p->id)->update($u);
    }
    \App\Support\Slugs::assignAll();
    if (Schema::hasTable('seo_redirects')) foreach (DB::table('products')->whereIn('id', $ids)->get($cols) as $p) {
      $new = \App\Http\Controllers\StoreController::url($p);
      if (($old[$p->id] ?? '') !== '' && $old[$p->id] !== $new) \App\Support\SeoMgr::addRedirect($old[$p->id], $new, 301, 'typo-fix');
    }
    if (Schema::hasTable('audit_logs')) { try { DB::table('audit_logs')->insert(['user_id' => null, 'user_name' => 'system', 'action' => 'seo.typo_fix', 'subject' => 'Product name/slug typos fixed with 301', 'meta' => json_encode(['approved_by' => 'Mohammad Faruk 2026-12-09']), 'ip' => null, 'created_at' => now()]); } catch (\Throwable $e) {} }
  }
  public function down(): void {}
};
