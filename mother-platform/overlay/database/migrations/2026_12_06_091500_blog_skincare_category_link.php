<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
// SEO re-check 6 Dec 2026 (P2): the skincare routine post had no link to the canonical skincare category.
return new class extends Migration {
  const SLUG = 'simple-daily-skincare-routine';
  const P = '<p>আপনার routine-এর জন্য cleanser, serum, moisturizer ও sunscreen দেখতে পারেন আমাদের <a href="/skin-care/">স্কিন ও হেয়ার কেয়ার</a> ক্যাটাগরিতে।</p>';
  public function up(): void {
    if (!Schema::hasTable('posts')) return;
    $p = DB::table('posts')->where('slug', self::SLUG)->first(['id', 'body']); if (!$p || str_contains((string)$p->body, 'href="/skin-care/"')) return;
    DB::table('posts')->where('id', $p->id)->update(['body' => rtrim((string)$p->body)."\n".self::P, 'updated_at' => now()]);
  }
  public function down(): void {
    if (!Schema::hasTable('posts')) return;
    $p = DB::table('posts')->where('slug', self::SLUG)->first(['id', 'body']); if (!$p) return;
    DB::table('posts')->where('id', $p->id)->update(['body' => rtrim(str_replace(self::P, '', (string)$p->body)), 'updated_at' => now()]);
  }
};
