<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/**
 * AI Memory v2 (owner 30 Nov 2026): what the AI learns from chats no longer goes live by itself.
 *  - ai_learn_candidates: the review queue (a new word / question, how often and in how many different conversations it was seen, a masked sample, approve / edit / reject).
 *  - ai_learn_versions: every change of the live learned list keeps the list as it was before, so a wrong line can be taken back.
 *  - ai_learn_runs: one row per learning run (checkpoint, counts, failure reason): the daily report.
 * Additive only: nothing existing is read or changed. Rollback: down() drops the three tables.
 */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('ai_learn_candidates')) Schema::create('ai_learn_candidates', function (Blueprint $t) {
      $t->id(); $t->string('hash', 32)->unique(); $t->string('kind', 12); $t->text('line'); $t->string('status', 12)->default('pending')->index();
      $t->integer('hits')->default(0); $t->integer('threads')->default(0); $t->string('sample', 400)->nullable();
      $t->timestamp('first_seen_at')->nullable(); $t->timestamp('last_seen_at')->nullable();
      $t->string('decided_by', 120)->nullable(); $t->timestamp('decided_at')->nullable(); $t->timestamps();
    });
    if (!Schema::hasTable('ai_learn_versions')) Schema::create('ai_learn_versions', function (Blueprint $t) {
      $t->id(); $t->string('reason', 200); $t->string('by', 120)->nullable(); $t->integer('lines')->default(0); $t->longText('body')->nullable(); $t->timestamp('created_at')->nullable();
    });
    if (!Schema::hasTable('ai_learn_runs')) Schema::create('ai_learn_runs', function (Blueprint $t) {
      $t->id(); $t->timestamp('started_at')->nullable(); $t->timestamp('finished_at')->nullable(); $t->unsignedBigInteger('from_id')->default(0); $t->unsignedBigInteger('to_id')->default(0);
      $t->integer('messages')->default(0); $t->integer('conversations')->default(0); $t->integer('masked')->default(0); $t->integer('new_candidates')->default(0); $t->integer('seen_again')->default(0);
      $t->boolean('ok')->default(false); $t->string('error', 300)->nullable(); $t->integer('attempt')->default(1);
    });
  }
  public function down(): void { Schema::dropIfExists('ai_learn_runs'); Schema::dropIfExists('ai_learn_versions'); Schema::dropIfExists('ai_learn_candidates'); }
};
