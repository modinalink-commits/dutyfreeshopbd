<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 404 watch: counts public addresses that answered "not found" and, when the last part of the address is the exact slug of one current product or category, redirects it there (301) and remembers the redirect. Anything unclear stays a 404 and is listed on Pages & SEO > Redirects.
 *  25 Dec 2026: real visitors and crawlers are kept apart. People go to not_found_log (human_hits), crawlers to not_found_bots (one row per address and crawler). The old "hits" number holds both together up to that day and cannot be split afterwards. */
class NotFoundWatch {
  /** Scanner noise that is not a broken link of ours. */
  private static function junk(string $p): bool { return (bool)preg_match('#(^|/)(wp-|xmlrpc|\.env|\.git|phpmyadmin|admin/|vendor/|cgi-bin|boaform|actuator|\.well-known)|\.(php|asp|aspx|jsp|env|sql|zip|bak|ini)$#i', $p) || strlen($p) > 300; }
  private static function norm(string $path): string { return '/' . trim(strtolower(rawurldecode($path)), '/'); }

  /** Files no page of ours links to and no customer opens: settings, backups, data files (/config.yml, /secrets.json, /backup.sql.gz, /meta.json). */
  private const FILES = '#\.(json|ya?ml|toml|conf|cfg|log|gz|tgz|tar|rar|7z|old|orig|save|swp|pem|key|db|sqlite)$#i';
  private const NAMED = ['Facebook' => '/facebookexternalhit|facebot|facebookcatalog|meta-webindexer|meta-external/i', 'Google' => '/googlebot|google-|googleother|apis-google|adsbot|mediapartners/i', 'Bing' => '/bingbot|bingpreview|adidxbot/i'];

  /** Name of the crawler behind this request, or null for a real visitor. A crawler that gives a normal browser name is recognised by what a real browser always sends (language), or by a desktop visit from abroad with no referring page (same rule as ProductTrack::view). */
  public static function crawler(string $path, $r = null): ?string {
    $r = $r ?: request(); $ua = (string)$r->headers->get('user-agent', '');
    foreach (self::NAMED as $n => $re) if (preg_match($re, $ua)) return $n;
    if (ProductTrack::isBot($ua) || preg_match('/indexer|fetcher|scanner|scrap|archiver|nvidia|http-?client|okhttp|libwww|ruby|perl/i', $ua)) return 'Other crawler';
    if (preg_match(self::FILES, self::norm($path))) return 'File scanner';
    if (trim((string)$r->headers->get('accept-language', '')) === '') return 'Browser name, no language';
    $cc = strtoupper((string)$r->headers->get('CF-IPCountry', ''));
    if ($cc !== '' && !in_array($cc, ['BD', 'XX', 'T1'], true) && ProductTrack::device($ua) === 'desktop' && (string)$r->headers->get('referer', '') === '') return 'Desktop from abroad, no referrer';
    return null;
  }

  public static function seen(string $path): void {
    try {
      if (!Schema::hasTable('not_found_log')) return;
      $p = self::norm($path); if ($p === '/' || self::junk($p)) return;
      $ref = mb_substr((string)request()->headers->get('referer', ''), 0, 300); $ua = mb_substr((string)request()->headers->get('user-agent', ''), 0, 200); // no IP, no cookies
      if (self::split()) {
        if (($bot = self::crawler($path)) !== null) {
          $n = DB::table('not_found_bots')->where('path', $p)->where('bot', $bot)->update(['hits' => DB::raw('hits + 1'), 'last_seen' => now(), 'last_ua' => $ua]);
          if (!$n) DB::table('not_found_bots')->insertOrIgnore(['path' => $p, 'bot' => $bot, 'hits' => 1, 'last_ua' => $ua, 'first_seen' => now(), 'last_seen' => now()]);
          if (mt_rand(1, 2000) === 1) DB::table('not_found_bots')->where('last_seen', '<', now()->subDays(60))->delete(); // scanners invent addresses all day: forget the old ones
          return;
        }
        $n = DB::table('not_found_log')->where('path', $p)->update(['hits' => DB::raw('hits + 1'), 'human_hits' => DB::raw('human_hits + 1'), 'last_seen' => now(), 'last_ref' => $ref ?: DB::raw('last_ref'), 'last_ua' => $ua]);
        if (!$n) DB::table('not_found_log')->insertOrIgnore(['path' => $p, 'hits' => 1, 'human_hits' => 1, 'last_ref' => $ref ?: null, 'last_ua' => $ua, 'first_seen' => now(), 'last_seen' => now()]);
        return;
      }
      $hasUa = Schema::hasColumn('not_found_log', 'last_ua');
      $x = ['hits' => DB::raw('hits + 1'), 'last_seen' => now(), 'last_ref' => $ref ?: DB::raw('last_ref')]; if ($hasUa) $x['last_ua'] = $ua;
      $n = DB::table('not_found_log')->where('path', $p)->update($x);
      if (!$n) DB::table('not_found_log')->insertOrIgnore(['path' => $p, 'hits' => 1, 'last_ref' => $ref ?: null, 'first_seen' => now(), 'last_seen' => now()] + ($hasUa ? ['last_ua' => $ua] : []));
    } catch (\Throwable $e) {}
  }
  /** True once the 25 Dec 2026 migration has run. */
  public static function split(): bool { static $ok = null; return $ok ??= Schema::hasTable('not_found_bots') && Schema::hasColumn('not_found_log', 'human_hits'); }

  /** Current address for an old one, or null. Only an exact, unique slug match counts. */
  public static function guess(string $path): ?string {
    try {
      $segs = array_values(array_filter(explode('/', trim(strtolower(rawurldecode($path)), '/')), 'strlen')); if (self::junk($path)) return null;
      if (count($segs) === 1 && in_array($segs[0], ['about', 'contact', 'privacy', 'delivery', 'shipping', 'return', 'returns', 'refund', 'terms'], true)) { // short names of our own pages: /about -> /about-us/
        $pg = DB::table('pages')->where('active', true)->where('slug', 'like', preg_replace('/^returns$/', 'return', $segs[0]) . '%')->limit(2)->pluck('slug'); return $pg->count() === 1 && $pg[0] !== $segs[0] ? '/' . $pg[0] . '/' : null;
      }
      if (count($segs) < 2) return null;
      $last = end($segs); if (!preg_match('/^[a-z0-9][a-z0-9\-]{2,199}$/', $last)) return null;
      $prod = DB::table('products')->where('published', true)->where('path_slug', $last)->limit(2)->get();
      if ($prod->count() === 1) return \App\Http\Controllers\StoreController::url($prod->first());
      if ($prod->count() > 1) return null;
      // Until 25 Dec 2026 a product save cut the last part at 80 characters without leaving a redirect: an old longer address belongs to the one product that carries its cut form.
      if (strlen($last) > 80 && ($cut = Slugs::slug($last)) !== '') {
        $c = DB::table('products')->where('published', true)->where(fn($q) => $q->where('path_slug', $cut)->orWhereRaw('path_slug ~ ?', ['^' . $cut . '-[0-9]+$']))->limit(2)->get();
        if ($c->count() === 1 && $c->first()->path_slug === $cut) return \App\Http\Controllers\StoreController::url($c->first());
        return null;
      }
      if (count($segs) === 2) { $c = DB::table('categories')->where('slug', $last)->limit(2)->get(); if ($c->count() === 1) return '/' . $last . '/'; }
    } catch (\Throwable $e) {}
    return null;
  }

  /** Called from the 404 page. Returns the target address to redirect to, or null. */
  public static function handle(string $path): ?string {
    $to = self::guess($path);
    if ($to) {
      try { if (Schema::hasTable('seo_redirects')) SeoMgr::addRedirect('/' . trim($path, '/'), $to, 301, 'auto-404'); if (Schema::hasTable('not_found_log')) DB::table('not_found_log')->where('path', self::norm($path))->update(['fixed' => true]); if (self::split()) DB::table('not_found_bots')->where('path', self::norm($path))->delete(); } catch (\Throwable $e) {}
      return $to;
    }
    self::seen($path); return null;
  }

  /** Broken addresses of the last $days days that real visitors met, most hits first ("n" = the number to show). */
  public static function top(int $n = 40, int $days = 30): \Illuminate\Support\Collection {
    try {
      if (!Schema::hasTable('not_found_log')) return collect(); $s = self::split();
      return DB::table('not_found_log')->where('fixed', false)->where('last_seen', '>=', now()->subDays($days))->when($s, fn($q) => $q->where('human_hits', '>', 0))->orderByDesc($s ? 'human_hits' : 'hits')->limit($n)->get()->each(function ($x) use ($s) { $x->n = (int)($s ? $x->human_hits : $x->hits); });
    } catch (\Throwable $e) { return collect(); }
  }
  /** The same for crawlers. */
  public static function topBots(int $n = 40, int $days = 30): \Illuminate\Support\Collection {
    try { return self::split() ? DB::table('not_found_bots')->where('last_seen', '>=', now()->subDays($days))->orderByDesc('hits')->limit($n)->get() : collect(); } catch (\Throwable $e) { return collect(); }
  }
  /** Rows counted before people and crawlers were kept apart: shown as they were, for reference. */
  public static function oldMixed(int $n = 40): \Illuminate\Support\Collection {
    try { return self::split() ? DB::table('not_found_log')->where('fixed', false)->where('human_hits', 0)->where('last_seen', '>=', now()->subDays(30))->orderByDesc('hits')->limit($n)->get() : collect(); } catch (\Throwable $e) { return collect(); }
  }
}
