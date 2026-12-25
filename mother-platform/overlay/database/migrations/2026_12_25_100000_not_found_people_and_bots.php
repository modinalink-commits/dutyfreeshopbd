<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 25 Dec 2026: broken addresses met by real visitors and by crawlers are counted apart. Adds one column and one table; no existing number is changed or removed. */
return new class extends Migration {
  public function up(): void {
    if (Schema::hasTable('not_found_log') && !Schema::hasColumn('not_found_log', 'human_hits')) Schema::table('not_found_log', fn(Blueprint $t) => $t->unsignedInteger('human_hits')->default(0));
    if (!Schema::hasTable('not_found_bots')) Schema::create('not_found_bots', function (Blueprint $t) {
      $t->id(); $t->string('path', 400); $t->string('bot', 40); $t->unsignedInteger('hits')->default(1); $t->string('last_ua', 200)->nullable();
      $t->timestamp('first_seen')->nullable(); $t->timestamp('last_seen')->nullable()->index(); $t->unique(['path', 'bot']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('not_found_bots');
    if (Schema::hasColumn('not_found_log', 'human_hits')) Schema::table('not_found_log', fn(Blueprint $t) => $t->dropColumn('human_hits'));
  }
};
