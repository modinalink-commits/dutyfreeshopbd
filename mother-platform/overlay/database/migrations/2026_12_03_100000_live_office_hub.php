<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Owner 3 Dec 2026 (Live Office): two small new tables so the last "not connected" desks have a real home.
 *  compliance_documents - company papers (trade licence, TIN, VAT, DBID, bank, certificates) with expiry dates; nothing is pre-filled.
 *  ai_usage_logs        - one row per AI API call (agent, model, tokens, optional cost) written automatically by App\Support\AiUsage.
 *  Rollback: drop both tables (no other table depends on them). */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('compliance_documents')) Schema::create('compliance_documents', function (Blueprint $t) {
      $t->id(); $t->string('name', 160); $t->string('kind', 30)->default('license'); $t->string('number', 120)->nullable(); $t->string('holder', 160)->nullable();
      $t->date('issued_on')->nullable(); $t->date('expires_on')->nullable()->index(); $t->string('file_url', 300)->nullable(); $t->string('note', 300)->nullable();
      $t->string('status', 12)->default('active')->index(); $t->string('created_by', 80)->nullable(); $t->timestamps();
    });
    if (!Schema::hasTable('ai_usage_logs')) Schema::create('ai_usage_logs', function (Blueprint $t) {
      $t->id(); $t->string('agent', 60)->index(); $t->string('provider', 20)->default('anthropic'); $t->string('model', 80)->nullable();
      $t->unsignedInteger('input_tokens')->default(0); $t->unsignedInteger('output_tokens')->default(0); $t->boolean('ok')->default(true); $t->timestamp('created_at')->useCurrent()->index();
    });
  }
  public function down(): void { Schema::dropIfExists('ai_usage_logs'); Schema::dropIfExists('compliance_documents'); }
};
