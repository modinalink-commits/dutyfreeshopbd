<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Incomplete-order calls (4 Dec 2026): one row per AI call attempt for an unfinished website checkout. */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('incomplete_calls')) Schema::create('incomplete_calls', function (Blueprint $t) {
      $t->id(); $t->unsignedBigInteger('incomplete_id')->nullable()->index(); $t->unsignedSmallInteger('attempt')->default(1); $t->string('phone', 15)->index();
      // calling | answered | confirmed (key 1) | cancelled (key 2) | agent (key 3) | no_input | no_answer | busy | failed
      $t->string('status', 20)->default('calling')->index(); $t->string('digit', 3)->nullable(); $t->string('cause', 250)->nullable(); $t->string('issues', 500)->nullable();
      $t->timestamp('started_at')->nullable(); $t->timestamp('answered_at')->nullable(); $t->timestamp('ended_at')->nullable(); $t->unsignedInteger('duration')->default(0);
      $t->timestamp('next_attempt_at')->nullable(); $t->boolean('test')->default(false); $t->text('webhook_payload')->nullable(); $t->timestamps();
    });
  }
  public function down(): void { Schema::dropIfExists('incomplete_calls'); }
};
