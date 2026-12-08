<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Owner 8 Dec 2026: the old hotline must not exist anywhere. Removes the saved previous-hotline value. */
return new class extends Migration {
  public function up(): void { DB::table('settings')->where('key', 'hotline_previous')->delete(); }
  public function down(): void {}
};
