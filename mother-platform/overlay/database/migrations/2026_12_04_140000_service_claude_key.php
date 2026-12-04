<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 4 Dec 2026: the Claude key used by the AI chat expired on 30 Nov and the AI chat silently stopped for 4 days.
 *  The existing typed-in "Anthropic API" row becomes an automatic check (key accepted or not, every 30 minutes) with a critical alert when Claude refuses the key. */
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('service_accounts') || DB::table('service_accounts')->where('code', 'claude')->exists()) return;
    $u = ['code' => 'claude', 'kind' => 'auto', 'name' => 'Claude AI key (AI chat)', 'category' => 'AI', 'remind_days' => 14, 'note' => 'Checked automatically: is the key in AI Chat settings still accepted? Type the key expiry date here if it is not set to Never.', 'updated_at' => now()];
    $row = DB::table('service_accounts')->whereNull('code')->where('name', 'Anthropic API')->first();
    if ($row) DB::table('service_accounts')->where('id', $row->id)->update($u);
    else DB::table('service_accounts')->insert($u + ['unit' => 'USD', 'sort' => 90, 'active' => true, 'created_at' => now()]);
  }
  public function down(): void {
    if (Schema::hasTable('service_accounts')) DB::table('service_accounts')->where('code', 'claude')->update(['code' => null, 'kind' => 'manual', 'name' => 'Anthropic API', 'last_ok' => null, 'last_text' => null, 'checked_at' => null]);
  }
};
