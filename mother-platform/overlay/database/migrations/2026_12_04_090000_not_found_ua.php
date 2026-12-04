<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 4 Dec 2026: remember the last user-agent of each broken address so the caller of /meta.json and the /null addresses can be identified (bot or real browser). */
return new class extends Migration {
  public function up(): void { if (Schema::hasTable('not_found_log') && !Schema::hasColumn('not_found_log', 'last_ua')) Schema::table('not_found_log', fn(Blueprint $t) => $t->string('last_ua', 200)->nullable()); }
  public function down(): void { if (Schema::hasColumn('not_found_log', 'last_ua')) Schema::table('not_found_log', fn(Blueprint $t) => $t->dropColumn('last_ua')); }
};
