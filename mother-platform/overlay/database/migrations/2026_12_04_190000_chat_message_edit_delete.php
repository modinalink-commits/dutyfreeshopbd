<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// Staff can edit or delete a sent chat message (4 Dec 2026). Soft delete: the row stays for audit, the original wording is kept in orig_body.
return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('chat_messages')) return;
    Schema::table('chat_messages', function (Blueprint $t) {
      if (!Schema::hasColumn('chat_messages', 'deleted_at')) $t->timestamp('deleted_at')->nullable();
      if (!Schema::hasColumn('chat_messages', 'deleted_by')) $t->string('deleted_by', 80)->nullable();
      if (!Schema::hasColumn('chat_messages', 'edited_at')) $t->timestamp('edited_at')->nullable();
      if (!Schema::hasColumn('chat_messages', 'edited_by')) $t->string('edited_by', 80)->nullable();
      if (!Schema::hasColumn('chat_messages', 'orig_body')) $t->text('orig_body')->nullable();
    });
  }
  public function down(): void {
    if (!Schema::hasTable('chat_messages')) return;
    Schema::table('chat_messages', function (Blueprint $t) { foreach (['deleted_at', 'deleted_by', 'edited_at', 'edited_by', 'orig_body'] as $c) if (Schema::hasColumn('chat_messages', $c)) $t->dropColumn($c); });
  }
};
