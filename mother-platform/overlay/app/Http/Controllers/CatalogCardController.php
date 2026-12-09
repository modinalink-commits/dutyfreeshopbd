<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
/** Admin: 600x600 catalogue cards (logo, pack, name, info label, 18+ warning) for Cigarette & Vape products. Drawn in the browser from the product's own image and name; nothing is stored or invented. */
class CatalogCardController extends Controller {
  public function index(Request $r) {
    $q = trim((string)$r->query('q', ''));
    $cats = DB::table('categories')->get(['id', 'slug', 'name']);
    $smokeIds = $cats->filter(fn($x) => StoreController::isSmokeCat($x))->pluck('id')->all();
    if ($r->query('cat', 'sample') === 'sample') { // one product from each of 5 main categories
      $rows = collect();
      foreach (['cigarette-vape', 'perfume', 'skin-care', 'watch', 'gadget-electronics'] as $slug) {
        $cid = $cats->firstWhere('slug', $slug)->id ?? null; if (!$cid) continue;
        $p = DB::table('products')->where('category_id', $cid)->where('published', true)->whereNotNull('image')->where('image', '<>', '')->orderByDesc('id')->first(['id', 'name', 'sub', 'sku', 'image', 'category_id']);
        if ($p) $rows->push($p);
      }
      return view('catalog_cards', ['prods' => new \Illuminate\Pagination\LengthAwarePaginator($rows, $rows->count(), 24), 'q' => $q, 'smokeIds' => $smokeIds]);
    }
    $prods = DB::table('products')->whereNotNull('image')->where('image', '<>', '')
      ->where(function ($w) use ($smokeIds) { $w->where('group_key', 'smoke'); if ($smokeIds) $w->orWhereIn('category_id', $smokeIds); })
      ->when($q !== '', function ($w) use ($q) { $l = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%'; $w->where(fn($x) => $x->where('name', 'ilike', $l)->orWhere('sub', 'ilike', $l)->orWhere('sku', 'ilike', $l)); })
      ->orderByDesc('id')->paginate(24, ['id', 'name', 'sub', 'sku', 'image', 'category_id'])->withQueryString();
    return view('catalog_cards', ['prods' => $prods, 'q' => $q, 'smokeIds' => $smokeIds]);
  }
}
