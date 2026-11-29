<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Closed conversations in the order they were CLOSED (owner 30 Nov 2026): the chat closed last is on top, the one closed first at the bottom.
 * `closed_at` is set by a database trigger the moment a conversation becomes resolved (whoever closes it: staff, the AI, or any automatic rule)
 * and cleared when it is reopened, so no closing code had to be touched. Additive: nothing existing is read or changed.
 * Existing closed chats get their last update time as the best available closing time. Rollback: down() drops the triggers, the function and the column.
 */
return new class extends Migration {
  /** The index is built CONCURRENTLY (no write lock on chat_threads while customers are writing), which PostgreSQL does not allow inside a transaction. */
  public $withinTransaction = false;
  public function up(): void {
    if (!Schema::hasTable('chat_threads') || DB::connection()->getDriverName() !== 'pgsql') return;
    if (!Schema::hasColumn('chat_threads', 'closed_at')) Schema::table('chat_threads', fn(Blueprint $t) => $t->timestamp('closed_at')->nullable());
    DB::unprepared("create or replace function df_chat_closed_at() returns trigger as \$\$ begin
      if tg_op = 'INSERT' then
        if new.status = 'resolved' and new.closed_at is null then new.closed_at := now(); end if;
      elsif new.status = 'resolved' and old.status is distinct from 'resolved' then new.closed_at := now();
      elsif new.status <> 'resolved' then new.closed_at := null;
      end if; return new; end \$\$ language plpgsql");
    DB::unprepared("drop trigger if exists df_chat_closed_at_t on chat_threads");
    DB::unprepared("create trigger df_chat_closed_at_t before insert or update of status on chat_threads for each row execute function df_chat_closed_at()");
    // best available closing time for the conversations that are already closed (this update does not touch `status`, so the trigger does not run)
    DB::unprepared("update chat_threads set closed_at = coalesce(updated_at, last_at, created_at) where status = 'resolved' and closed_at is null");
    DB::statement('create index concurrently if not exists chat_threads_closed_at_idx on chat_threads (closed_at desc) where status = \'resolved\'');
  }
  public function down(): void {
    if (!Schema::hasTable('chat_threads') || DB::connection()->getDriverName() !== 'pgsql') return;
    DB::unprepared("drop trigger if exists df_chat_closed_at_t on chat_threads");
    DB::unprepared("drop function if exists df_chat_closed_at()");
    DB::statement('drop index if exists chat_threads_closed_at_idx');
    if (Schema::hasColumn('chat_threads', 'closed_at')) Schema::table('chat_threads', fn(Blueprint $t) => $t->dropColumn('closed_at'));
  }
};
