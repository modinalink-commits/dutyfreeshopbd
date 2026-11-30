<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// Owner 30 Nov 2026: every chat is a lead - keep the address the customer writes and remember when we last tried to read the Facebook/Instagram profile name.
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('chat_threads')) return;
    if (!Schema::hasColumn('chat_threads', 'address')) Schema::table('chat_threads', function (Blueprint $t) { $t->text('address')->nullable(); });
    if (!Schema::hasColumn('chat_threads', 'profile_tried_at')) Schema::table('chat_threads', function (Blueprint $t) { $t->timestamp('profile_tried_at')->nullable(); });
  }
  public function down(): void {
    if (!Schema::hasTable('chat_threads')) return;
    foreach (['address', 'profile_tried_at'] as $c) if (Schema::hasColumn('chat_threads', $c)) Schema::table('chat_threads', function (Blueprint $t) use ($c) { $t->dropColumn($c); });
  }
};
