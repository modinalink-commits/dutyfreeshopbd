<?php
namespace App\Support;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Safeguards (owner, 30 Nov 2026), run by the worker every few minutes. Nothing here touches orders, money or prices.
 *  1. Stock arrived but the product is still hidden: a product with stock, a price and a picture that is Unpublished WITHOUT a manual lock is published (the stock-in rule: stock arrives -> published).
 *     A product with stock that cannot be published (no picture or no price) raises one Issues Center alert naming it, and the alert closes itself when fixed. Manual locks are never touched.
 *  2. After every new release: the home page, the health check and the admin login page are opened once from inside; a failure raises an alert (closed by itself when they work again). */
class StockGuardWatch {
  public static function stock(): array {
    $pub = 0; $stuck = [];
    try {
      $cols = Schema::getColumnListing('products'); $lock = in_array('manual_unpublish_lock', $cols, true); $twin = in_array('parent_product_id', $cols, true);
      $q = DB::table('products')->where('published', false)->where('stock', '>', 0);
      if ($lock) $q->where(fn($w) => $w->whereNull('manual_unpublish_lock')->orWhere('manual_unpublish_lock', false));
      if ($twin) $q->whereNull('parent_product_id'); // Single Packet twins have their own check (SinglePacket::publishReady)
      foreach ($q->limit(200)->get(['id', 'name', 'price', 'image']) as $p) {
        if ((float)$p->price > 0 && trim((string)$p->image) !== '') {
          DB::table('products')->where('id', $p->id)->update(['published' => true, 'updated_at' => now()]); $pub++;
          try { Procure::audit('Auto-published (stock safeguard)', (string)$p->name, ['published' => false], ['published' => true]); } catch (\Throwable $e) {}
        } else $stuck[] = trim((string)$p->name) . ((float)$p->price > 0 ? ' (no picture)' : ' (no price)');
      }
      if ($stuck) DeployHealth::raise('stock_unpublishable', 'warning', 'Catalog', count($stuck) . ' product(s) have stock but cannot be published', 'These products have stock but no ' . 'picture or no price, so they stay hidden: ' . implode('; ', array_slice($stuck, 0, 8)), 'Stock arrived on a product that has no picture or price yet.', 'Add the picture or price on the product page; it is published automatically within minutes.');
      else DeployHealth::resolve('stock_unpublishable');
    } catch (\Throwable $e) { report($e); }
    return [$pub, $stuck];
  }
  /** Once per release: the main pages must answer. */
  public static function smoke(): void {
    try {
      $id = (string)Deployer::liveId(); if ($id === '' || Cache::get('smoke.rel') === $id) return;
      if (!Cache::add('smoke.rel.lock', 1, 50)) return;
      $bad = [];
      foreach (['/' => 'home page', '/_health' => 'health check', '/admin/login' => 'admin login'] as $path => $label) { $r = DeployHealth::probe($path, 10); if (!$r['ok']) $bad[] = $label . ' (' . $path . ' → ' . ($r['code'] ?: ($r['err'] ?? 'no answer')) . ')'; }
      if ($bad) { DeployHealth::raise('post_deploy_smoke', 'critical', 'Release', 'After release ' . $id . ': ' . count($bad) . ' main page(s) failed', 'Failed: ' . implode('; ', $bad), 'The new release broke a main page.', 'Open the Issues Center, check the error log and roll back if needed.'); }
      else { DeployHealth::resolve('post_deploy_smoke'); Cache::put('smoke.rel', $id, 2592000); }
    } catch (\Throwable $e) { report($e); }
  }
  public static function tick(): void {
    try { if (!Cache::add('stockguard.watch', 1, 240)) return; } catch (\Throwable $e) { return; }
    self::stock(); self::smoke();
  }
}
