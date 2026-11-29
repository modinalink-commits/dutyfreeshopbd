<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Support\Sms;
/**
 * Owner 30 Nov 2026: "DUTYFREEBD FINAL MASTER KNOWLEDGE BASE" goes into Box 1 (Admin > AI Chat > Knowledge base) EXACTLY as the owner wrote it, word for word.
 * The text is copied byte for byte from resources/ai/kb_master_2026_11_30.txt. The knowledge base that was saved before is kept in the setting
 * ai_kb_backup_20261130, so down() (or a copy-paste from that setting) brings it back. Runs once: the md5 of the applied text is remembered.
 */
return new class extends Migration {
  public function up(): void {
    $f = resource_path('ai/kb_master_2026_11_30.txt'); if (!is_file($f)) return;
    $new = (string)file_get_contents($f); if (trim($new) === '') return;
    if ((string)Sms::secret('ai_kb_master_applied') === md5($new)) return;
    $old = (string)Sms::secret('ai_kb');
    if (trim($old) !== '' && trim($old) !== trim($new)) Sms::setSecret('ai_kb_backup_20261130', $old);
    Sms::setSecret('ai_kb', $new);
    Sms::setSecret('ai_kb_master_applied', md5($new));
    Cache::forget('ai.facts4');
    try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'Claude (owner request)', 'action'=>'ai.kb', 'subject'=>'Knowledge base replaced with the owner\'s FINAL MASTER text, word for word ('.mb_strlen($new).' characters). Previous text kept in ai_kb_backup_20261130.', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
  }
  public function down(): void {
    $bk = Sms::secret('ai_kb_backup_20261130');
    if ($bk !== null && trim((string)$bk) !== '') Sms::setSecret('ai_kb', (string)$bk); else Sms::setSecret('ai_kb', null);
    Sms::setSecret('ai_kb_master_applied', null); Cache::forget('ai.facts4');
  }
};
