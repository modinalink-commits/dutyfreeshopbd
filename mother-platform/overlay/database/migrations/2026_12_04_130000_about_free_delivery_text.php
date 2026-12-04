<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Owner 4 Dec 2026: free delivery is only for Cigarette & Vape; every other category pays the location-wise charge. About Us said "FREE delivery across Bangladesh".
 *  Only the exact old sentences are replaced (hand-edited text is left alone); the row is backed up first and down() restores it. */
return new class extends Migration {
  const REP = [
    '<h3>Free Delivery</h3>' => '<h3>Delivery</h3>',
    '<p>Enjoy FREE delivery across Bangladesh — no hidden charges, ever.</p>' => '<p>FREE delivery on Cigarette &amp; Vape products across Bangladesh. For all other products the delivery charge depends on your location and is shown at checkout before you confirm — no hidden charges.</p>',
  ];
  const META_OLD = 'Original products, free delivery and cash on delivery across Bangladesh. Learn about DutyFree BD.';
  const META_NEW = 'Original imported products, free delivery on Cigarette & Vape and cash on delivery across Bangladesh. Learn about DutyFree BD.';
  public function up(): void {
    if (!Schema::hasTable('pages')) return;
    $p = DB::table('pages')->where('slug', 'about-us')->first(); if (!$p) return;
    $body = (string)$p->body; $new = $body;
    if (str_contains($new, array_keys(self::REP)[1])) foreach (self::REP as $o => $n) $new = str_replace($o, $n, $new);
    $upd = []; if ($new !== $body) $upd['body'] = $new;
    if (trim((string)($p->meta_description ?? '')) === self::META_OLD) $upd['meta_description'] = self::META_NEW;
    if (!$upd) return;
    if (!Schema::hasTable('pages_text_backup_about')) DB::statement('CREATE TABLE pages_text_backup_about AS SELECT * FROM pages WHERE false');
    if (!DB::table('pages_text_backup_about')->where('id', $p->id)->exists()) DB::statement('INSERT INTO pages_text_backup_about SELECT * FROM pages WHERE id = ?', [$p->id]);
    DB::table('pages')->where('id', $p->id)->update($upd + ['updated_at' => now()]);
    try { DB::table('audit_logs')->insert(['user_id' => null, 'user_name' => 'system', 'action' => 'page.about_free_delivery', 'subject' => 'About Us: free delivery only Cigarette & Vape', 'meta' => json_encode(['approved_by' => 'Mohammad Faruk', 'backup_table' => 'pages_text_backup_about']), 'ip' => null, 'created_at' => now()]); } catch (\Throwable $e) {}
  }
  public function down(): void {
    if (!Schema::hasTable('pages_text_backup_about')) return;
    foreach (DB::table('pages_text_backup_about')->get() as $b) DB::table('pages')->where('id', $b->id)->update(['body' => $b->body, 'meta_description' => $b->meta_description]);
  }
};
