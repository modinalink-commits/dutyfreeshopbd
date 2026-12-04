<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/** 4 Dec 2026: removes the temporary how-to video folder (public/tmpv) that was briefly published for a voice-over step and is no longer needed. Deploys add files but never delete them. */
return new class extends Migration {
  public function up(): void { try { foreach ([public_path('tmpv'), base_path('public/tmpv')] as $p) if (File::isDirectory($p)) File::deleteDirectory($p); } catch (\Throwable $e) { report($e); } }
  public function down(): void {}
};
