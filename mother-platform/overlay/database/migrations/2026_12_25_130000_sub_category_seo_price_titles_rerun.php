<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Re-run, 25 Dec 2026: the first run (120000) stopped at its first row on a PHP error in the description text (Bengali letter read as part of a variable name), so no row was changed; fixed in SeoAutoGenerator. Same backup part, rows already copied are not copied again.
 *  25 Dec 2026 (owner's yes to the SEO corrections): sub categories get "<name> Price in Bangladesh" titles, a focus keyword that is in the title, and a description that names the main category,
 *  so the 219 pages flagged in Pages & SEO > Sub Categories no longer share one template text. Cigarette & Vape sub categories are left as they are.
 *  Only fields in 'auto' mode change (SeoAutoGenerator::apply); manual and older hand-written text is never touched.
 *  Way back: every row's previous values are copied to seo_change_backups (part 'sub_titles_2026_12_25') first; down() puts them back. */
return new class extends Migration {
  private string $part = 'sub_titles_2026_12_25';
  private array $cols = ['meta_title', 'meta_description', 'focus_keyword', 'meta_keywords', 'og_title', 'og_description', 'seo_modes', 'seo_auto_at'];
  public function up(): void {
    if (!Schema::hasTable('seo_change_backups')) Schema::create('seo_change_backups', function (Blueprint $t) {
      $t->id(); $t->string('part', 60)->index(); $t->string('tbl', 60); $t->unsignedBigInteger('row_id'); $t->text('data'); $t->timestamp('created_at')->nullable();
    });
    try {
      if (!\App\Support\SeoAutoGenerator::ready()) return;
      $cig = DB::table('categories')->where('slug', 'cigarette-vape')->value('id');
      $q = DB::table('category_nodes')->where('level', 2); if ($cig) $q->where('category_id', '!=', $cig);
      foreach ($q->orderBy('id')->get() as $n) {
        if (!DB::table('seo_change_backups')->where('part', $this->part)->where('tbl', 'category_nodes')->where('row_id', $n->id)->exists()) {
          $d = []; foreach ($this->cols as $c) if (property_exists($n, $c)) $d[$c] = $n->$c;
          DB::table('seo_change_backups')->insert(['part' => $this->part, 'tbl' => 'category_nodes', 'row_id' => $n->id, 'data' => json_encode($d, JSON_UNESCAPED_UNICODE), 'created_at' => now()]);
        }
        \App\Support\SeoAutoGenerator::apply('sub', (int)$n->id, true);
      }
    } catch (\Throwable $e) { report($e); }
  }
  public function down(): void {
    if (!Schema::hasTable('seo_change_backups')) return;
    foreach (DB::table('seo_change_backups')->where('part', $this->part)->get() as $b) { $d = json_decode((string)$b->data, true); if (is_array($d) && $d) DB::table($b->tbl)->where('id', $b->row_id)->update($d); }
  }
};
