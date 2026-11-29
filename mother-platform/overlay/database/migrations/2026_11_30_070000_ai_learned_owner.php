<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Support\Sms;
/**
 * Owner 30 Nov 2026: the words he gave for Box 2 (Admin > AI Chat > "What the AI has learned by itself", the Learn automatically list) are added EXACTLY as written,
 * line for line, on top of the list. Two sets were given and both are kept word for word: A (the 12 lines typed in the message) and B (the 14-line attached file).
 * Nothing that is already in the list is removed or changed; a line that is already there is not added twice. The list that was saved before is kept in
 * ai_kb_learned_backup_20261130. Runs once (the md5 of the applied lines is remembered).
 */
return new class extends Migration {
  private function fileLines(string $name): array { $f = resource_path('ai/'.$name); if (!is_file($f)) return []; return array_values(array_filter(array_map('rtrim', preg_split('/\R/u', (string)file_get_contents($f))), fn($l) => trim($l) !== '')); }
  public function up(): void {
    $new = array_merge($this->fileLines('learned_owner_a_2026_11_30.txt'), $this->fileLines('learned_owner_b_2026_11_30.txt')); if (!$new) return;
    $mark = md5(implode("\n", $new)); if ((string)Sms::secret('ai_learned_owner_applied') === $mark) return;
    $old = trim((string)Sms::secret('ai_kb_learned')); $oldLines = $old === '' ? [] : array_values(array_filter(array_map('rtrim', preg_split('/\R/u', $old)), fn($l) => trim($l) !== ''));
    if ($old !== '') Sms::setSecret('ai_kb_learned_backup_20261130', $old);
    $have = array_flip($oldLines); $add = []; foreach ($new as $l) { if (isset($have[$l]) || isset($add[$l])) continue; $add[$l] = 1; }
    Sms::setSecret('ai_kb_learned', implode("\n", array_merge(array_keys($add), $oldLines)));
    Sms::setSecret('ai_learned_owner_applied', $mark);
    Cache::forget('ai.facts4');
    try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'Claude (owner request)', 'action'=>'ai.learn', 'subject'=>'Owner words added word for word to the learned list: '.count($add).' lines added, '.count($oldLines).' existing lines kept (backup: ai_kb_learned_backup_20261130)', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
  }
  public function down(): void {
    $bk = Sms::secret('ai_kb_learned_backup_20261130'); Sms::setSecret('ai_kb_learned', ($bk !== null && trim((string)$bk) !== '') ? (string)$bk : null);
    Sms::setSecret('ai_learned_owner_applied', null); Cache::forget('ai.facts4');
  }
};
