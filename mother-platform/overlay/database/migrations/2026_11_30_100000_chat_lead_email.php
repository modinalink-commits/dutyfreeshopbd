<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Owner 30 Nov 2026: everyone who writes on WhatsApp / Facebook / Instagram is kept as a lead. The chat already stores name, user name, photo, channel and mobile;
 *  this adds the e-mail address a person writes in the chat. Nothing else changes; rollback drops the column. */
return new class extends Migration {
  public function up(): void {
    if (Schema::hasTable('chat_threads') && !Schema::hasColumn('chat_threads', 'email')) Schema::table('chat_threads', function (Blueprint $t) { $t->string('email', 160)->nullable(); });
  }
  public function down(): void {
    if (Schema::hasTable('chat_threads') && Schema::hasColumn('chat_threads', 'email')) Schema::table('chat_threads', function (Blueprint $t) { $t->dropColumn('email'); });
  }
};
