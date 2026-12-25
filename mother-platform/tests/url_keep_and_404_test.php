<?php
/**
 * Product and category addresses survive a save (301 from the old one), and broken addresses are counted apart for people and crawlers.
 * Not deployed: this file is outside overlay/. Runs the real routes and controllers against a throw-away PostgreSQL database.
 * Run:  TEST_APP=/path/to/laravel-app-with-overlay php url_keep_and_404_test.php     (APP_ENV must be 'testing')
 */
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$APP = getenv('TEST_APP') ?: getcwd(); chdir($APP);
require $APP . '/vendor/autoload.php'; $app = require $APP . '/bootstrap/app.php';
$K = $app->make(Illuminate\Contracts\Http\Kernel::class); $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing') { fwrite(STDERR, "Refusing to run: APP_ENV is not 'testing'.\n"); exit(2); }
$pass = 0; $fail = 0;
function ok(string $what, bool $c, string $got = ''): void { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? 'PASS  ' : 'FAIL  ') . $what . ($c || $got === '' ? '' : '  -> ' . $got) . "\n"; }

const PHONE = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/159.0.0.0 Mobile Safari/537.36 [FB_IAB/FB4A;FBAV/540.0;]';
const DESK = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36';
function hit(string $method, string $path, array $in = [], array $h = []) {
  global $K; $srv = ['HTTP_HOST' => 'dutyfreebd.com', 'HTTPS' => 'on', 'HTTP_USER_AGENT' => $h['ua'] ?? PHONE, 'REMOTE_ADDR' => '127.0.0.1'];
  $srv += array_filter(['HTTP_ACCEPT_LANGUAGE' => array_key_exists('lang', $h) ? $h['lang'] : 'bn-BD,bn;q=0.9', 'HTTP_REFERER' => $h['ref'] ?? null, 'HTTP_CF_IPCOUNTRY' => $h['cc'] ?? null]);
  $r = Request::create('https://dutyfreebd.com' . $path, $method, $in, [], [], $srv); if (!array_key_exists('HTTP_ACCEPT_LANGUAGE', $srv)) $r->headers->remove('accept-language');
  return $K->handle($r);
}
function to($res): string { $l = (string)$res->headers->get('Location'); return $res->getStatusCode() . ' ' . (parse_url($l, PHP_URL_PATH) ?: ''); }

DB::beginTransaction(); Cache::flush();
$u = DB::table('users')->insertGetId(['name' => 'T', 'email' => 't' . mt_rand() . '@t.t', 'password' => 'x', 'role' => 'super', 'created_at' => now(), 'updated_at' => now()]);
$login = fn() => Auth::loginUsingId($u); $logout = fn() => Auth::logout();
$cat = function (string $n, string $s) { DB::table('categories')->where('slug', $s)->delete(); return DB::table('categories')->insertGetId(['name' => $n . ' T', 'slug' => $s, 'active' => true, 'position' => 1, 'created_at' => now(), 'updated_at' => now()]); };
$beauty = $cat('Beauty', 'beauty'); $skin = $cat('Skin', 'skin-care');
$prod = fn(string $name, string $ps, int $c, string $sub, array $x = []) => DB::table('products')->insertGetId($x + ['name' => $name, 'slug' => $ps, 'path_slug' => $ps, 'category_id' => $c, 'sub' => $sub, 'price' => 500, 'stock' => 5, 'stock_status' => 'in_stock', 'published' => true, 'created_at' => now(), 'updated_at' => now()]);
$long = 'crest-baking-soda-peroxide-whitening-toothpaste-with-tartar-protection-fresh-mint-68g-pack-of-1';
$gone = 'sensodyne-toothpaste-for-sensitive-teeth-cavity-prevention-with-fluoride-extra-whitening-170g'; $cut = App\Support\Slugs::slug($gone);
$p1 = $prod('Crest Baking Soda', $long, $beauty, 'Oral Care'); $p2 = $prod('Sensodyne', $cut, $skin, 'Toothpaste'); $p3 = $prod('Plain Soap', 'plain-soap', $beauty, 'Bath');
$old = fn($id) => App\Http\Controllers\StoreController::url(DB::table('products')->find($id));
$save = function (int $id, array $ch = []) use ($login, $logout) { $p = DB::table('products')->find($id); $login(); $r = hit('POST', '/admin/products/' . $id, $ch + ['name' => $p->name, 'category_id' => $p->category_id, 'sub' => $p->sub, 'regular_price' => 500, 'stock' => 5, 'stock_status' => 'in_stock', 'slug' => $p->path_slug, 'status' => 'published', 'act' => 'publish', 'description' => 'x', 'images' => ['/a.jpg']]); $logout(); return $r; };

echo "--- product save\n"; $a = $old($p1);
$r = $save($p1); ok('save answers', str_contains((string)$r->headers->get('Location'), 'saved=1'), $r->getStatusCode() . ' ' . $r->headers->get('Location') . ' ' . json_encode(session('errors')?->all()));
ok('a 95-character address is unchanged after a plain save', $old($p1) === $a, $old($p1));
ok('... and still opens', ($s = hit('GET', $a))->getStatusCode() === 200, to($s));
$save($p1); $save($p1, ['name' => 'Crest New Name']); ok('... also after a second save and a new name', $old($p1) === $a, $old($p1));
$save($p1, ['slug' => '']); ok('... also when the address box is empty', $old($p1) === $a, $old($p1));
$b = $old($p3); $save($p3, ['category_id' => $skin, 'sub' => 'Soap']); $n = $old($p3);
ok('category changed: new address', $n === '/skin-care/soap/plain-soap', $n); ok('... old one answers 301 to it', to($s = hit('GET', $b)) === '301 ' . $n, to($s));
$save($p3, ['slug' => 'olive-soap']); $n2 = $old($p3); ok('address typed by hand: new address', $n2 === '/skin-care/soap/olive-soap', $n2);
ok('... 301 from the last one', to($s = hit('GET', $n)) === '301 ' . $n2, to($s)); ok('... and from the first one, in one step', to($s = hit('GET', $b)) === '301 ' . $n2, to($s));
$save($p3, ['category_id' => $beauty, 'sub' => 'Bath', 'slug' => 'plain-soap']); ok('moved back: first address opens again', hit('GET', $b)->getStatusCode() === 200); ok('... no redirect starts at it', !DB::table('seo_redirects')->where('from_path', $b)->exists());

echo "--- addresses that were cut before\n";
ok('old long address of a cut product answers 301', to($s = hit('GET', '/beauty/oral-care/' . $gone)) === '301 ' . $old($p2), to($s));
$prod('A', App\Support\Slugs::slug(str_repeat('abcdefghi-', 9) . 'one'), $beauty, 'X'); $prod('B', App\Support\Slugs::slug(str_repeat('abcdefghi-', 9) . 'one') . '-2', $beauty, 'X');
ok('two products share the cut form: no guess, stays 404', ($s = hit('GET', '/beauty/x/' . str_repeat('abcdefghi-', 9) . 'one'))->getStatusCode() === 404, to($s));

echo "--- category moves\n"; $login();
$node = fn($c, $name) => DB::table('category_nodes')->insertGetId(['category_id' => $c, 'level' => 2, 'name' => $name, 'slug' => App\Support\Slugs::subSlug($name), 'position' => 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
$n1 = $node($beauty, 'Oral Care'); $r = hit('POST', '/admin/taxonomy/save', ['type' => 'sub', 'id' => $n1, 'parent_id' => $skin, 'name' => 'Dental Care']); Auth::logout();
ok('sub category moved and renamed', $r->getStatusCode() === 200, substr($r->getContent(), 0, 200)); ok('... product keeps its last part', $old($p1) === '/skin-care/dental-care/' . $long, $old($p1));
Cache::flush(); ok('... old product address 301', to($s = hit('GET', $a)) === '301 ' . $old($p1), to($s)); ok('... old sub category page 301', to($s = hit('GET', '/beauty/oral-care')) === '301 /skin-care/dental-care', to($s));
$login(); $r = hit('POST', '/admin/taxonomy/save', ['type' => 'main', 'id' => $skin, 'name' => 'Skin T', 'slug' => 'skin-and-hair']); Auth::logout();
ok('main category address changed: page, sub and product 301', to(hit('GET', '/skin-care')) === '301 /skin-and-hair' && to(hit('GET', '/skin-care/toothpaste')) === '301 /skin-and-hair/toothpaste' && to(hit('GET', '/skin-care/toothpaste/' . $cut)) === '301 ' . $old($p2), to(hit('GET', '/skin-care')) . ' | ' . to(hit('GET', '/skin-care/toothpaste')) . ' | ' . to(hit('GET', '/skin-care/toothpaste/' . $cut)));

echo "--- people and crawlers\n"; $bots = Schema::hasTable('not_found_bots');
DB::table('not_found_log')->delete(); DB::table('not_found_log')->insert(['path' => '/meta.json', 'hits' => 152497, 'first_seen' => now(), 'last_seen' => now()]);
$x = '/daily-needs/tang/gone-item'; hit('GET', $x, [], ['ref' => 'https://l.facebook.com/', 'cc' => 'BD']); hit('GET', $x, [], ['ref' => 'https://l.facebook.com/', 'cc' => 'BD']);
foreach (['facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)', 'meta-webindexer/1.1', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Mozilla/5.0 (compatible; PetalBot;+https://webmaster.petalsearch.com/site/petalbot)'] as $ua) hit('GET', $x, [], ['ua' => $ua, 'lang' => null]);
hit('GET', '/meta.json', [], ['ua' => 'facebookexternalhit/1.1', 'lang' => null]); hit('GET', '/config.yml', [], ['ua' => DESK, 'cc' => 'US', 'ref' => 'https://dutyfreebd.store/config.yml']);
hit('GET', '/a/b/no-lang', [], ['ua' => DESK, 'lang' => null]); hit('GET', '/a/b/abroad', [], ['ua' => DESK, 'cc' => 'US']); hit('GET', '/a/b/abroad-google', [], ['ua' => DESK, 'cc' => 'AE', 'ref' => 'https://www.google.com/']);
$row = DB::table('not_found_log')->where('path', $x)->first(); ok('2 visitors + 4 crawlers on one address: visitors = 2', $bots && (int)$row->human_hits === 2, 'hits ' . $row->hits);
ok('... crawlers by name', $bots && DB::table('not_found_bots')->where('path', $x)->orderBy('bot')->pluck('hits', 'bot')->all() == ['Facebook' => 2, 'Google' => 1, 'Other crawler' => 1]);
ok('old mixed number of /meta.json untouched', (int)DB::table('not_found_log')->where('path', '/meta.json')->value('hits') === 152497, (string)DB::table('not_found_log')->where('path', '/meta.json')->value('hits'));
$top = App\Support\NotFoundWatch::top(50)->pluck('path')->all(); sort($top); ok('visitor list holds only what visitors met', $top === ['/a/b/abroad-google', $x], json_encode($top));
$login(); $r = hit('GET', '/admin/seo', ['tab' => 'redirects']); $h = $r->getContent(); ok('admin page opens with the three lists', $r->getStatusCode() === 200 && str_contains($h, 'real visitors met') && str_contains($h, 'Crawler log') && str_contains($h, 'Old mixed count') && !str_contains($h, '@if') , (string)$r->getStatusCode()); if (getenv('OUT')) file_put_contents(getenv('OUT'), $h);
$o = collect(App\Support\OfficeDepts::build())->firstWhere('id', 'seo'); ok('office board counts visitors only', str_contains(json_encode($o['kpis'], JSON_UNESCAPED_UNICODE), '২') || str_contains(json_encode($o['kpis']), '"2"'), json_encode($o['kpis'] ?? null, JSON_UNESCAPED_UNICODE)); ok('... with visitor hits in its list', str_contains(json_encode($o['insights'], JSON_UNESCAPED_UNICODE), 'gone-item (2 বার)'), json_encode($o['insights'], JSON_UNESCAPED_UNICODE));
echo "--- second copy of the site under /index.php/\n"; Cache::flush(); if (!$K->hasMiddleware(App\Http\Middleware\CanonicalHost::class)) $K->pushMiddleware(App\Http\Middleware\CanonicalHost::class); // left out in console runs
$raw = function (string $uri, string $m = 'GET', bool $front = true) use ($K) { // as PHP-FPM sends it: the script name stays in the address
  $r = Request::create('https://dutyfreebd.com' . $uri, $m, [], [], [], ['HTTP_HOST' => 'dutyfreebd.com', 'HTTPS' => 'on', 'HTTP_USER_AGENT' => PHONE, 'HTTP_ACCEPT_LANGUAGE' => 'bn', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => public_path('index.php'), 'PHP_SELF' => '/index.php']); return $K->handle($r); };
$u3 = $old($p3);
foreach ([['/index.php' . $u3, 'https://dutyfreebd.com' . $u3], ['/index.php', 'https://dutyfreebd.com/'], ['/index.php/', 'https://dutyfreebd.com/'], ['/index.php?utm_source=a&x=1', 'https://dutyfreebd.com/?utm_source=a&x=1'], ['/index.php' . $u3 . '?fbclid=9', 'https://dutyfreebd.com' . $u3 . '?fbclid=9'], ['/index.php//evil.example/x', 'https://dutyfreebd.com/evil.example/x']] as [$f, $t]) { $r = $raw($f); ok("$f -> 301 clean address", $r->getStatusCode() === 301 && $r->headers->get('Location') === $t, $r->getStatusCode() . ' ' . $r->headers->get('Location')); }
$r = $raw($u3); $h = (string)$r->getContent(); ok('the clean address opens, no /index.php in its page', $r->getStatusCode() === 200 && !str_contains($h, 'index.php'), $r->getStatusCode() . ' ' . substr_count($h, 'index.php'));
ok('a form post is not redirected', $raw('/index.php/order', 'POST')->getStatusCode() !== 301);
ok('a webhook check is not redirected', $raw('/index.php/webhooks/none')->getStatusCode() !== 301);

echo "--- category page whose products are all out of stock\n"; $logout();
$smoke = $cat('Cigarette and Vape', 'cigarette-vape');
DB::table('categories')->where('id', $smoke)->update(['inventory_mode' => 'STOCK_CONTROLLED']);
$l1 = $prod('Lamer Blue', 'lamer-blue', $smoke, 'Lamer', ['stock' => 0, 'stock_status' => 'out_of_stock']); $l2 = $prod('Oris Blue', 'oris-blue', $smoke, 'Oris'); $l3 = $prod('Pine', 'pine-red', $smoke, 'x', ['sub' => null, 'stock' => 0]);
$l4 = $prod('Oris Slim', 'oris-slim', $smoke, 'Oris', ['sub_sub' => 'Slim', 'stock' => 0]);
Cache::flush();
ok('its product page opens', ($r = hit('GET', '/cigarette-vape/lamer/lamer-blue'))->getStatusCode() === 200, to($r));
ok('/cigarette-vape/lamer -> 302 to the main category', to($r = hit('GET', '/cigarette-vape/lamer')) === '302 /cigarette-vape', to($r));
ok('/cigarette-vape/other (products without a sub category) -> 302 too', to($r = hit('GET', '/cigarette-vape/other')) === '302 /cigarette-vape', to($r));
ok('a brand with stock still opens', hit('GET', '/cigarette-vape/oris')->getStatusCode() === 200);
ok('a sub category that never existed stays 404', ($r = hit('GET', '/cigarette-vape/no-such-brand'))->getStatusCode() === 404, to($r));
ok('a wrong product name in a sold-out brand stays 404', ($r = hit('GET', '/cigarette-vape/lamer/no-such-product'))->getStatusCode() === 404, to($r));
App\Support\SeoMgr::addRedirect('/cigarette-vape/lamer', '/cigarette-vape/oris', 301, 'manual'); ok('a redirect set by hand wins', to($r = hit('GET', '/cigarette-vape/lamer')) === '301 /cigarette-vape/oris', to($r)); DB::table('seo_redirects')->where('from_path', '/cigarette-vape/lamer')->delete();
DB::table('products')->where('id', $l1)->update(['stock' => 4]); Cache::flush(); ok('back in stock: the page opens again', ($r = hit('GET', '/cigarette-vape/lamer'))->getStatusCode() === 200, to($r));

echo "--- short names of our own pages\n";
DB::table('pages')->where('slug', 'like', 'about%')->delete(); DB::table('pages')->where('slug', 'like', 'contact%')->delete();
DB::table('pages')->insert(['slug' => 'about-us', 'title' => 'About Us', 'body' => 'x', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
ok('/about -> 301 /about-us', to($r = hit('GET', '/about')) === '301 /about-us', to($r)); ok('/about-us/ opens', hit('GET', '/about-us/')->getStatusCode() === 200);
ok('/contact with no such page stays 404', ($r = hit('GET', '/contact'))->getStatusCode() === 404, to($r));

DB::rollBack(); Cache::flush(); echo "\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0);
