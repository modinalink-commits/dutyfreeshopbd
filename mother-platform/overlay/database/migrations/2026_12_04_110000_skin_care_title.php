<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** 4 Dec 2026 SEO audit (P2 metadata): /skin-care/ title was 65 chars and Google/our cutter showed it as "…সিরাম ও". The category is now "Skin & Hair Care" (merge 8 Nov).
 *  Only replaces the old seeded text; a title someone edited by hand is left alone. */
return new class extends Migration {
  const OLD = 'স্কিন কেয়ার – ফেস ওয়াশ, ক্রিম, সিরাম ও ডিওডোরেন্ট | DutyFree BD';
  const NEW = 'স্কিন ও হেয়ার কেয়ার – অরিজিনাল ইমপোর্টেড | DutyFree BD';
  public function up(): void { DB::table('categories')->where('slug', 'skin-care')->where('title', self::OLD)->update(['title' => self::NEW, 'updated_at' => now()]); }
  public function down(): void { DB::table('categories')->where('slug', 'skin-care')->where('title', self::NEW)->update(['title' => self::OLD]); }
};
