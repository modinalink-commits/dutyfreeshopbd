<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Sales Channel report (owner 7 Dec 2026): each visit now remembers which storefront domain it landed on (without www), so a channel's visitors, search (organic) visits and funnel can be shown on its own report page. Old rows stay empty (host is null = visit before this change, mostly the main site). Additive and nullable. */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('visit_sessions') || Schema::hasColumn('visit_sessions', 'host')) return;
    Schema::table('visit_sessions', function (Blueprint $t) { $t->string('host', 80)->nullable(); $t->index(['host', 'day'], 'visit_sessions_host_day_idx'); });
  }
  public function down(): void {
    if (!Schema::hasTable('visit_sessions') || !Schema::hasColumn('visit_sessions', 'host')) return;
    Schema::table('visit_sessions', function (Blueprint $t) { $t->dropIndex('visit_sessions_host_day_idx'); $t->dropColumn('host'); });
  }
};
