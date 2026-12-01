{{-- Duty Free Dubai storefront: the approved prototype design (same CSS and JS as the ZIP), filled with this channel's real products. Used only by this channel's home, category, product and search pages. Orders stay closed (liveOrders false). --}}
@php
  $A = fn($f) => \App\Support\ChannelScope::asset($f);
  $ch = \App\Support\ChannelScope::cur();
  $json = \Illuminate\Support\Facades\Cache::remember('dfd.app2.' . \App\Support\ChannelScope::key() . (\Illuminate\Support\Facades\Cache::get('store.ver') ?: 0), 300, function () {
    $SC = \App\Http\Controllers\StoreController::class;
    $cats = \Illuminate\Support\Facades\DB::table('categories')->whereNotNull('slug')->get(['id', 'slug', 'name'])->keyBy('id');
    $rows = \App\Support\StockGuard::listable(\Illuminate\Support\Facades\DB::table('products')->where('published', true))->orderBy('name')->limit(1500)->get();
    $C = []; $P = []; $T = [];
    foreach ($rows as $p) {
      $top = $cats[$p->category_id] ?? null; if (!$top) continue;
      \App\Support\ChannelScope::adjust($p); // 30 Nov 2026: show the channel's own price rule here too, so the store price equals the checkout price (checkout already applied it: 1,208 shown vs 1,268 quoted)
      $sub = trim((string)($p->sub ?? ''));
      $cid = $sub !== '' ? (string)\App\Support\Slugs::subSlug($sub) : (string)$top->slug; if ($cid === '') $cid = (string)$top->slug;
      $cname = $sub !== '' ? $sub : (string)$top->name;
      if (!isset($C[$cid])) $C[$cid] = ['id' => $cid, 'name' => $cname, 'glyph' => mb_strtoupper(mb_substr($cname, 0, 1)), 'sort' => count($C) + 1, 'top' => (string)$top->slug, 'sum' => 0, 'n' => 0];
      if ((float)$p->price > 0) { $C[$cid]['sum'] += (float)$p->price; $C[$cid]['n']++; }
      $T[(string)$top->slug] = (string)$top->name;
      $ps = (string)($p->path_slug ?? '');
      $desc = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($p->description ?? ''))));
      $specs = [['Category', $cname]]; if ($sub !== '') $specs[] = ['Section', (string)$top->name];
      $P[] = ['id' => (int)$p->id, 'slug' => (preg_match('/^[a-z0-9-]+$/', $ps) ? $ps . '-' : 'p') . $p->id, 'name' => (string)$p->name, 'category' => $cid, 'top' => (string)$top->slug,
        'price' => (float)$p->price > 0 ? (int)round((float)$p->price) : 0, 'currency' => 'BDT', 'unit' => '', 'stock' => \App\Support\StockGuard::sellable($p) ? 99 : 0,
        'description' => mb_substr($desc, 0, 320), 'specs' => $specs, 'image' => (string)($p->image ?: '/product-placeholder'), 'url' => $SC::url($p)];
    }
    // Order (owner, 28 Nov 2026, from his screenshot): exact names and sequence below; anything not listed follows (lighters & accessories always last)
    $ORDER = ['Dunhill','Benson','555 Express','Marlboro','Manchester','Mevius','Davidoff','Double Happiness','Camel','Winston','LM','Regular Cigarette Brand','Oris','Patron','Milano','Mond','Esse','XSO','Nano Cigarette Brands','Cigars','Rolling Papers','VOLTBAR Switch','Bangking 60k','Elfbar','Single Packet'];
    $nz = function ($x) { return preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string)$x)); };
    $rank = []; foreach ($ORDER as $i => $n) $rank[$nz($n)] = $i;
    $C = array_values($C);
    foreach ($C as &$c) {
      $k = $nz($c['name']); $hit = $rank[$k] ?? null;
      if ($hit === null) foreach ($rank as $rk => $ri) { if (strlen($k) >= 4 && strlen($rk) >= 4 && (str_starts_with($k, $rk) || str_starts_with($rk, $k))) { $hit = $ri; break; } }
      $c['rank'] = $hit === null ? 1000 : $hit;
      if ($hit !== null) { $c['name'] = $ORDER[$hit]; $c['glyph'] = mb_strtoupper(mb_substr($ORDER[$hit], 0, 1)); }
    } unset($c);
    usort($C, function ($a, $b) {
      if ($a['rank'] !== $b['rank']) return $a['rank'] <=> $b['rank'];
      $la = str_contains($a['top'], 'lighter') ? 1 : 0; $lb = str_contains($b['top'], 'lighter') ? 1 : 0; if ($la !== $lb) return $la <=> $lb;
      $aa = $a['n'] ? $a['sum'] / $a['n'] : 0; $ab = $b['n'] ? $b['sum'] / $b['n'] : 0; return $ab <=> $aa ?: strcmp($a['name'], $b['name']);
    });
    foreach ($C as $i => &$c) { $c['sort'] = $i + 1; unset($c['sum'], $c['n'], $c['rank']); } unset($c);
    return json_encode(['c' => $C, 'p' => $P, 't' => $T], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
  });
  $homeTitle = trim((string)($ch->cfg['home_title'] ?? '')) ?: 'Duty Free Dubai';
  if (mb_stripos($homeTitle, 'Duty Free Dubai') === false) $homeTitle .= ' | Duty Free Dubai'; // SEO (1 Dec 2026): the brand always appears in the home title
  // SEO (owner 1 Dec 2026, paid ads not possible so organic search is the only channel): the app below is client-rendered (hash routes), so every page also carries real, crawlable HTML:
  // one H1, an intro, real links to categories and products, plus JSON-LD. The app replaces this block as soon as it starts, visitors see no change.
  $D = json_decode($json, true) ?: ['c' => [], 'p' => [], 't' => []];
  $host = rtrim(\App\Support\Domain::main(), '/'); $brand = \App\Support\ChannelScope::brand();
  $abs = fn($u) => preg_match('#^https?://#i', (string)$u) ? (string)$u : $host . '/' . ltrim((string)$u, '/');
  $catHref = fn($c) => $host . '/' . $c['top'] . '/' . ($c['id'] !== $c['top'] ? $c['id'] : '');
  $pg = isset($p) && is_object($p) ? $p : null; $cg = isset($c) && is_object($c) ? $c : null;
  $kind = $pg ? 'product' : ($cg ? 'category' : 'home');
  $crumbs = [['Home', $host . '/']]; $list = []; $h1 = $brand; $intro = ''; $ld = [];
  $org = ['@type' => 'Organization', '@id' => $host . '/#org', 'name' => $brand, 'url' => $host . '/', 'logo' => $abs(\App\Support\ChannelScope::asset('logo/header-light@2x.png'))];
  if ($kind === 'home') {
    $h1 = $brand . ' – Original Cigarettes & Vape in Bangladesh';
    $intro = $brand . ' sells original imported cigarettes, cigars, rolling papers, vape and lighters in Bangladesh. Browse the brands below. Cash on delivery across Bangladesh. Adults 18+ only. Smoking is harmful to health.';
    $list = array_slice($D['p'], 0, 60);
    $ld[] = $org + ['@context' => 'https://schema.org'];
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => $host . '/#site', 'name' => $brand, 'url' => $host . '/', 'inLanguage' => 'en', 'publisher' => ['@id' => $host . '/#org']];
  } elseif ($kind === 'category') {
    $sn = !empty($subSlug) ? (string)($subName ?? '') : '';
    $h1 = ($sn !== '' ? $sn . ' – ' : '') . $cg->name . ' | ' . $brand;
    if ($sn === '') $h1 = $cg->name . ' | ' . $brand;
    $crumbs[] = [$cg->name, $host . '/' . $cg->slug . '/']; if ($sn !== '') $crumbs[] = [$sn, $host . '/' . $cg->slug . '/' . $subSlug];
    $intro = ($sn !== '' ? $sn : $cg->name) . ' – original imported products at ' . $brand . '. Cash on delivery across Bangladesh. Adults 18+ only.';
    $list = array_values(array_filter($D['p'], fn($x) => !empty($subSlug) ? $x['category'] === (string)$subSlug : $x['top'] === (string)$cg->slug)); $list = array_slice($list, 0, 80);
  } else {
    $row = null; foreach ($D['p'] as $x) { if ((int)$x['id'] === (int)$pg->id) { $row = $x; break; } }
    $h1 = $pg->name;
    foreach ($D['c'] as $cc) { if ($row && $cc['id'] === $row['category']) { $crumbs[] = [$cc['name'], $catHref($cc)]; break; } }
    $crumbs[] = [$pg->name, $abs($row['url'] ?? ($canon ?? ''))];
    $price = $row['price'] ?? (int)round((float)$pg->price); $ok = $row ? ($row['stock'] > 0) : true;
    $img = (string)($pg->image ?? ''); $img = $img !== '' ? $abs($img) : $abs('/og.png');
    $intro = trim((string)($row['description'] ?? '')) ?: ($pg->name . ' – original imported product at ' . $brand . '.');
    $pd = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => (string)$pg->name, 'image' => [$img], 'description' => mb_substr($intro, 0, 300), 'url' => $canon ?? $abs($row['url'] ?? ''), 'brand' => ['@type' => 'Brand', 'name' => (string)(($brandName ?? '') ?: $brand)]];
    if (!empty($pg->sku)) $pd['sku'] = (string)$pg->sku;
    if ($price > 0) $pd['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => (string)$price, 'availability' => 'https://schema.org/' . ($ok ? 'InStock' : 'OutOfStock'), 'url' => $canon ?? $abs($row['url'] ?? ''), 'seller' => ['@id' => $host . '/#org']];
    $ld[] = $pd;
  }
  if ($kind !== 'home') {
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($i, $b) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $b[0], 'item' => $b[1]], array_keys($crumbs), $crumbs)];
  }
  if ($kind !== 'product' && $list) $ld[] = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => array_map(fn($i, $x) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $abs($x['url']), 'name' => $x['name']], array_keys($list), $list)];
  $seoDesc = ($kind !== 'home' ? ($desc ?? null) : null) ?? ($kind === 'home' ? ('Buy original imported cigarettes, cigars, rolling papers, vape and lighters in Bangladesh at ' . $brand . '. Cash on delivery. Adults 18+ only.') : mb_substr($intro, 0, 158));
  $seoTitle = $kind === 'home' ? $homeTitle : ($title ?? $homeTitle);
  $seoUrl = $canon ?? ($host . '/');
  $ogImg = $kind === 'product' ? $img : $abs(\App\Support\ChannelScope::asset('logo/header-light@2x.png'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ $seoUrl }}">
<meta property="og:site_name" content="{{ $brand }}"><meta property="og:type" content="{{ $kind === 'product' ? 'product' : 'website' }}"><meta property="og:title" content="{{ $seoTitle }}"><meta property="og:description" content="{{ $seoDesc }}"><meta property="og:url" content="{{ $seoUrl }}"><meta property="og:image" content="{{ $ogImg }}">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $seoTitle }}"><meta name="twitter:description" content="{{ $seoDesc }}"><meta name="twitter:image" content="{{ $ogImg }}">
@foreach($ld as $__j)<script type="application/ld+json">{!! json_encode($__j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
<meta name="robots" content="{{ $robots ?? (!empty($noindex) ? 'noindex,follow' : 'index,follow,max-image-preview:large') }}">
<meta name="theme-color" content="#c9000b">
<link rel="icon" href="{{ $A('logo/favicon-32x32.png') }}" sizes="32x32" type="image/png">
<link rel="icon" href="{{ $A('logo/favicon-16x16.png') }}" sizes="16x16" type="image/png">
<link rel="icon" href="{{ $A('logo/favicon-48x48.png') }}" sizes="48x48" type="image/png">
<link rel="shortcut icon" href="{{ $A('logo/favicon.ico') }}">
<link rel="apple-touch-icon" href="{{ $A('logo/apple-touch-icon.png') }}">
<link rel="preload" href="/channels/duty-free-dubai/fonts/plus-jakarta-sans-latin-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $A('css/base.css') }}">
<link rel="stylesheet" href="{{ $A('css/flow.css') }}">
</head>
<body>
<dialog id="gate" aria-labelledby="gate-t" data-age>
  <h2 id="gate-t">Are you 18 years or older?</h2>
  <p id="gate-p">This store lists tobacco products. Smoking is harmful to health. Products are not sold to anyone under 18.</p>
  <div class="acts" id="gate-a"><button class="btn" id="gate-yes" type="button">Yes, I am 18 or older</button><button class="btn line" id="gate-no" type="button">No</button></div>
</dialog>
<header class="top">
  <div class="top-in glass">
    <a class="logo" href="#/" aria-label="Duty Free Dubai, home"><img src="{{ $A('logo/header-light@2x.png') }}" alt="Duty Free Dubai" width="200" height="54"></a>
    <nav class="nav" aria-label="Main"><a href="#/" data-nav="/">Home</a><a href="#/store" data-nav="/store">Store</a><a href="#/cart" data-nav="/cart">Cart</a><a href="#/account" data-nav="/account">My Account</a></nav>
    <form class="search" id="searchform" role="search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="q" type="search" placeholder="Search products" aria-label="Search products" autocomplete="off"></form>
    <button class="cartbtn" id="open-cart" type="button" aria-haspopup="dialog">Cart <span class="badge" id="count">0</span></button>
    <nav class="mnav" aria-label="Main (mobile)"><a href="#/" data-nav="/">Home</a><a href="#/store" data-nav="/store">Store</a><a href="#/cart" data-nav="/cart">Cart</a><a href="#/account" data-nav="/account">My Account</a></nav>
  </div>
</header>
<main class="wrap page" id="app" aria-live="off">
  <article data-ssr>
    @if(count($crumbs) > 1)<nav aria-label="Breadcrumb">@foreach($crumbs as $__i => $__b)@if($__i)<span> › </span>@endif<a href="{{ $__b[1] }}">{{ $__b[0] }}</a>@endforeach</nav>@endif
    <h1>{{ $h1 }}</h1>
    <p>{{ $intro }}</p>
    @if($kind === 'product' && !empty($price))<p><strong>BDT {{ number_format($price) }}</strong> · {{ $ok ? 'In stock' : 'Out of stock' }}</p>@endif
    @if($kind !== 'product')
    <h2>Brands and categories</h2>
    <ul>@foreach($D['c'] as $__c)<li><a href="{{ $catHref($__c) }}">{{ $__c['name'] }}</a></li>@endforeach</ul>
    @if($list)<h2>{{ $kind === 'home' ? 'Popular products' : 'Products' }}</h2>
    <ul>@foreach($list as $__x)<li><a href="{{ $abs($__x['url']) }}">{{ $__x['name'] }}</a>@if($__x['price'] > 0) – BDT {{ number_format($__x['price']) }}@endif</li>@endforeach</ul>@endif
    @endif
  </article>
</main>
<footer class="wrap"><img class="flogo" src="{{ $A('logo/footer-light@2x.png') }}" alt="Duty Free Dubai" width="320" height="86"><p>&copy; {{ date('Y') }} Duty Free Dubai. Smoking is harmful to health. Not sold to anyone under 18.</p></footer>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<dialog id="cart" aria-labelledby="cart-t">
  <div class="c-head"><h2 id="cart-t">Your cart</h2><button class="btn line" id="close-cart" type="button" style="min-height:42px;padding:0 16px">Close</button></div>
  <div class="c-body">
    <div id="lines"></div>
    <div class="sum"><span>Total</span><span id="total">BDT 0</span></div>
    <div class="c-foot"><a class="btn" id="go-cart" href="#/cart" hidden>View cart</a><a class="btn navy" id="go-checkout" href="#/checkout" hidden>Order now</a></div>
  </div>
</dialog>
<script>
window.DFD = window.DFD || {};
(function () {
  var d = {!! $json !!};
  DFD.categories = d.c; DFD.products = d.p; DFD.tops = d.t;
  var tk = Object.keys(d.t), vape = d.c.filter(function (c) { return /vape/i.test(c.name); })[0];
  DFD.config = { brand: 'Duty Free Dubai', currency: 'BDT', ageGate: true, coupon: {{ (\App\Http\Controllers\StoreController::set()['co_coupon'] ?? '0') === '1' ? 'true' : 'false' }}, liveOrders: {{ \App\Support\ChannelScope::ordersOpen() ? 'true' : 'false' }}, storageKey: 'dfd-cart-v1',
    homeTitle: @json($homeTitle), heroText: 'Order by the carton. Cash on delivery across Bangladesh.',
    cta2: vape ? { label: vape.name, href: '#/store?cat=' + encodeURIComponent(vape.id) } : (tk[1] ? { label: d.t[tk[1]], href: '#/store?top=' + encodeURIComponent(tk[1]) } : null) };
  var boot = @json($boot ?? '');
  if (boot && (!location.hash || location.hash === '#' || location.hash === '#/')) { try { history.replaceState(null, '', location.pathname + location.search + '#' + boot); } catch (e) { location.hash = boot; } }
})();
</script>
<script src="{{ $A('js/core.js') }}"></script>
<script src="{{ $A('js/pages/shared.js') }}"></script>
<script src="{{ $A('js/pages/home.js') }}"></script>
<script src="{{ $A('js/pages/store.js') }}"></script>
<script src="{{ $A('js/pages/product.js') }}"></script>
<script src="{{ $A('js/pages/cart.js') }}"></script>
<script src="{{ $A('js/pages/checkout.js') }}"></script>
<script src="{{ $A('js/pages/account.js') }}"></script>
<script src="{{ $A('js/app.js') }}"></script>
</body>
</html>
