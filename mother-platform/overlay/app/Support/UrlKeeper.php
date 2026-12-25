<?php
namespace App\Support;

use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 25 Dec 2026: a product or category page never loses its old address. Take before() ahead of a change and call after() behind it: every address that really changed gets a 301 from the old one to the new one. */
class UrlKeeper {
  private const COLS = ['id', 'name', 'ext_id', 'sub', 'sub_sub', 'path_slug', 'category_id'];

  /** @return array<int,string> product id => public address now */
  public static function before($ids): array {
    $o = [];
    try { foreach (array_chunk(array_values(array_unique(array_map('intval', collect($ids)->all()))), 1000) as $c) foreach (DB::table('products')->whereIn('id', $c)->get(self::COLS) as $p) $o[(int)$p->id] = StoreController::url($p); } catch (\Throwable $e) { report($e); }
    return $o;
  }
  /** Number of redirects written. */
  public static function after(array $before, string $src = 'moved'): int {
    $n = 0; $now = self::before(array_keys($before)); $last = fn($u) => substr((string)strrchr($u, '/'), 1); $skip = [];
    if (count($now) > 200) { // a whole category moved: NotFoundWatch finds a product by its unchanged, unique last part on the first visit, so only the others need a row here
      try { foreach (array_chunk($now, 1000, true) as $c) { $own = []; foreach ($c as $id => $u) if ($last($u) === $last($before[$id])) $own[$id] = $last($u);
        $one = DB::table('products')->where('published', true)->whereIn('path_slug', array_values($own))->groupBy('path_slug')->havingRaw('count(*) = 1')->pluck('path_slug')->flip(); foreach ($own as $id => $l) if (isset($one[$l])) $skip[$id] = 1; } } catch (\Throwable $e) { report($e); $skip = []; }
    }
    foreach ($now as $id => $new) if (!isset($skip[$id]) && self::moved($before[$id] ?? '', $new, $src)) $n++;
    return $n;
  }
  /** One address: 301 old -> new. A redirect that starts at the new address is removed, so a page moved back and forth can never loop. */
  public static function moved(string $old, string $new, string $src = 'moved'): bool {
    try {
      $f = fn($u) => '/' . trim(strtolower($u), '/');
      if ($old === '' || $new === '' || $f($old) === $f($new) || str_starts_with($old, '/p/') || str_starts_with($new, '/p/') || !Schema::hasTable('seo_redirects')) return false;
      DB::table('seo_redirects')->whereIn('from_path', [$f($new), $f($new) . '/'])->delete();
      return SeoMgr::addRedirect($old, $new, 301, $src);
    } catch (\Throwable $e) { report($e); return false; }
  }
}
