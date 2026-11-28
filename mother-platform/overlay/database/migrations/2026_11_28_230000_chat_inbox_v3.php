<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Inbox v3 (owner 28 Nov 2026, step 1): `reopened_at` marks a closed conversation that the customer reopened by writing again (cleared on Close chat),
 * and `chat_follow_events` is the history of every follow-up: set, sent, ended, cancelled, with the reason. Both are additive: nothing existing is read or changed.
 */
return new class extends Migration {
  /** The index is built CONCURRENTLY (takes no write lock on chat_threads while customers are writing), which PostgreSQL does not allow inside a transaction. */
  public $withinTransaction = false;
  public function up(): void {
    if (Schema::hasTable('chat_threads') && !Schema::hasColumn('chat_threads', 'reopened_at')) {
      Schema::table('chat_threads', fn(Blueprint $t) => $t->timestamp('reopened_at')->nullable());
    }
    if (Schema::hasTable('chat_threads') && Schema::hasColumn('chat_threads', 'reopened_at') && DB::connection()->getDriverName() === 'pgsql') DB::statement('create index concurrently if not exists chat_threads_reopened_at_ix on chat_threads (reopened_at)');
    if (!Schema::hasTable('chat_follow_events')) {
      Schema::create('chat_follow_events', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('thread_id');
        $t->string('event', 20);            // set | sent | failed | ended | cancelled
        $t->timestamp('due_at')->nullable(); // the time the follow-up was planned for
        $t->string('reason', 200)->nullable();
        $t->string('note', 300)->nullable();
        $t->unsignedBigInteger('user_id')->nullable();
        $t->string('user_name', 120)->nullable();
        $t->timestamp('created_at')->useCurrent();
        $t->index(['thread_id', 'id'], 'chat_follow_events_thread_ix');
      });
    }
  }
  public function down(): void {
    Schema::dropIfExists('chat_follow_events');
    if (Schema::hasTable('chat_threads') && Schema::hasColumn('chat_threads', 'reopened_at')) {
      { DB::statement('drop index if exists chat_threads_reopened_at_ix'); Schema::table('chat_threads', fn(Blueprint $t) => $t->dropColumn('reopened_at')); }
    }
  }
};
