(function () {
  var D = window.DFD, esc = D.esc;
  var SORTS = [['name', 'Name'], ['lo', 'Price: low to high'], ['hi', 'Price: high to low'], ['stock', 'Most in stock']];
  /* Owner 29 Nov 2026: Filters split into Category (one choice), Brand (many), Price range, In stock only.
     The channel has one top category, so the product type is read from each sub-category's own name. */
  var TYPES = [['cig', 'Cigarettes'], ['cigar', 'Cigars'], ['paper', 'Rolling Papers'], ['vape', 'Vapes'], ['lighter', 'Lighters'], ['other', 'Others']];
  var FIRST = 6;
  function typeOf(c) {
    var s = (c.id + ' ' + c.name).toLowerCase();
    if (/lighter/.test(s)) return 'lighter';
    if (/rolling|paper/.test(s)) return 'paper';
    if (/(^|[^a-z])cigars?([^a-z]|$)/.test(s)) return 'cigar';
    if (/vape|voltbar|bang ?king|elf ?bar|pod|puff/.test(s)) return 'vape';
    if (/^others?$/.test(c.id)) return 'other';
    return 'cig';
  }
  var CHEV = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>';
  function num(v) { var n = parseInt(String(v == null ? '' : v).replace(/[^0-9]/g, ''), 10); return isNaN(n) ? '' : n; }

  D.route(/^\/store$/, function (app, m, q) {
    var tmap = {}, used = {};
    D.categories.forEach(function (c) { tmap[c.id] = typeOf(c); });
    D.products.forEach(function (p) { used[tmap[p.category]] = 1; });
    var types = TYPES.filter(function (t) { return used[t[0]]; });
    var S = { type: used[q.type] ? q.type : '', brands: (q.brand || '').split(',').filter(function (b) { return tmap[b]; }),
      pmin: num(q.pmin), pmax: num(q.pmax), stock: q.stock === '1', sort: q.sort || 'name', q: q.q || '', top: q.top || '' };
    if (q.cat && tmap[q.cat]) { S.type = tmap[q.cat]; S.brands = [q.cat]; }   /* old ?cat= links from Home and product pages */
    var open = { cat: true, brand: true, price: S.pmin !== '' || S.pmax !== '' }, showAll = false, bq = '';

    function brandsFor() { return D.categories.filter(function (c) { return !S.type || tmap[c.id] === S.type; }); }
    function list() {
      var term = S.q.toLowerCase().trim();
      var l = D.products.filter(function (p) {
        if (S.type && tmap[p.category] !== S.type) return false;
        if (S.brands.length && S.brands.indexOf(p.category) < 0) return false;
        if (S.top && p.top !== S.top) return false;
        if (S.pmin !== '' || S.pmax !== '') { if (!D.priced(p)) return false; if (S.pmin !== '' && p.price < S.pmin) return false; if (S.pmax !== '' && p.price > S.pmax) return false; }
        if (S.stock && p.stock <= 0) return false;
        if (term && (p.name + ' ' + D.catName(p.category) + ' ' + p.description).toLowerCase().indexOf(term) < 0) return false;
        return true;
      });
      var s = S.sort;
      l.sort(function (a, b) {
        if (s === 'lo' || s === 'hi') { var pa = D.priced(a) ? a.price : (s === 'lo' ? 1e12 : -1), pb = D.priced(b) ? b.price : (s === 'lo' ? 1e12 : -1); return s === 'lo' ? pa - pb : pb - pa; }
        if (s === 'stock') return b.stock - a.stock;
        return a.name.localeCompare(b.name);
      });
      return l;
    }
    function active() { return (S.type ? 1 : 0) + S.brands.length + (S.pmin !== '' || S.pmax !== '' ? 1 : 0) + (S.stock ? 1 : 0); }

    function sec(key, title, body) {
      return '<section class="fsec"><h3><button class="fsec-h" type="button" data-sec="' + key + '" aria-expanded="' + open[key] + '" aria-controls="fsec-' + key + '"><span>' + title + '</span>' + CHEV + '</button></h3>' +
        '<div class="fsec-b" id="fsec-' + key + '"' + (open[key] ? '' : ' hidden') + '>' + body + '</div></section>';
    }
    var h = D.crumbs([{ label: 'Home', href: '#/' }, { label: 'Store' }]) + '<h1 class="pagehead">Store</h1>';
    h += '<div class="shop"><div class="fback" id="fback"></div><aside class="fpanel" id="filters" aria-label="Filters">' +
      '<div class="fp-head"><h2>Filters</h2><button class="fp-clear" id="fclear" type="button">Clear all</button><button class="fp-x" id="fclose" type="button" aria-label="Close filters">×</button></div><div class="fp-body">';
    h += sec('cat', 'Category', '<div role="radiogroup" aria-label="Category" id="f-types">' +
      [['', 'All products']].concat(types).map(function (t) { return '<label class="fopt"><input type="radio" name="f-type" value="' + t[0] + '"><span>' + t[1] + '</span></label>'; }).join('') + '</div>');
    h += '<div id="f-brandsec">' + sec('brand', 'Brand', '<label class="fsearch" id="f-bsearch"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="f-bq" placeholder="Search brands" aria-label="Search brands" autocomplete="off"></label><div id="f-brands"></div><button class="fp-more" id="f-more" type="button"></button>') + '</div>';
    h += sec('price', 'Price range', '<div class="fprice"><label><span>Min price</span><input type="text" inputmode="numeric" id="f-pmin" placeholder="0"></label><label><span>Max price</span><input type="text" inputmode="numeric" id="f-pmax" placeholder="Any"></label></div>');
    h += '<label class="fopt fstock"><input type="checkbox" id="f-stock"><span>In stock only</span></label>';
    h += '</div><div class="fp-foot"><button class="btn" id="fshow" type="button"></button></div></aside>';
    h += '<section class="listing" aria-label="Products"><div class="lhead"><button class="fp-open" id="fopen" type="button" aria-haspopup="dialog"></button><p class="result" id="result" role="status"></p>' +
      '<label class="lsort"><span>Sort by</span><select class="sel" id="sort">' + SORTS.map(function (s) { return '<option value="' + s[0] + '">' + s[1] + '</option>'; }).join('') + '</select></label></div><div class="grid" id="grid"></div></section></div>';
    app.innerHTML = h;
    var $ = function (id) { return document.getElementById(id); }, panel = $('filters');

    function drawBrands() {
      var all = brandsFor(), term = bq.toLowerCase().trim();
      $('f-brandsec').hidden = all.length < 2;
      $('f-bsearch').hidden = all.length <= FIRST;
      var vis = all.filter(function (c, i) { return term ? c.name.toLowerCase().indexOf(term) >= 0 : (showAll || i < FIRST || S.brands.indexOf(c.id) >= 0); });
      $('f-brands').innerHTML = vis.length ? vis.map(function (c) { return '<label class="fopt"><input type="checkbox" value="' + esc(c.id) + '"' + (S.brands.indexOf(c.id) >= 0 ? ' checked' : '') + '><span>' + esc(c.name) + '</span></label>'; }).join('') : '<p class="fnone">No brand found</p>';
      var more = $('f-more'); more.hidden = !!term || all.length <= FIRST; more.textContent = showAll ? 'Show fewer brands' : 'Show all brands';
    }
    function drawForm() {
      app.querySelectorAll('input[name="f-type"]').forEach(function (r) { r.checked = r.value === S.type; });
      $('f-pmin').value = S.pmin; $('f-pmax').value = S.pmax; $('f-stock').checked = S.stock; $('sort').value = S.sort;
      drawBrands();
    }
    function apply() {
      var l = list(), n = active();
      var what = [S.type ? TYPES.filter(function (t) { return t[0] === S.type; })[0][1] : '', S.q ? '“' + S.q + '”' : ''].filter(Boolean).join(' · ');
      $('result').textContent = l.length + (l.length === 1 ? ' product' : ' products') + (what ? ' · ' + what : '');
      $('grid').innerHTML = l.length ? l.map(D.card).join('') : '<div class="empty"><b>No products match</b><br>Try another search or clear the filters.</div>';
      $('fshow').textContent = 'Show ' + l.length + (l.length === 1 ? ' product' : ' products');
      $('fopen').textContent = 'Filters' + (n ? ' (' + n + ')' : '');
      $('fclear').disabled = !n && !S.q;
      try { history.replaceState(null, '', D.href('/store', { type: S.type, brand: S.brands.join(','), pmin: S.pmin, pmax: S.pmax, stock: S.stock ? '1' : '', sort: S.sort === 'name' ? '' : S.sort, q: S.q, top: S.top })); } catch (e) {}
    }

    $('f-types').addEventListener('change', function (e) {
      S.type = e.target.value; S.brands = S.brands.filter(function (b) { return !S.type || tmap[b] === S.type; });
      showAll = false; bq = ''; $('f-bq').value = ''; drawBrands(); apply();
    });
    $('f-brands').addEventListener('change', function (e) {
      var v = e.target.value, i = S.brands.indexOf(v);
      if (e.target.checked && i < 0) S.brands.push(v); else if (!e.target.checked && i >= 0) S.brands.splice(i, 1);
      apply();
    });
    $('f-bq').addEventListener('input', function (e) { bq = e.target.value; drawBrands(); });
    $('f-more').addEventListener('click', function () { showAll = !showAll; drawBrands(); });
    var pt;
    function price() { clearTimeout(pt); pt = setTimeout(function () { S.pmin = num($('f-pmin').value); S.pmax = num($('f-pmax').value); apply(); }, 350); }
    $('f-pmin').addEventListener('input', price); $('f-pmax').addEventListener('input', price);
    $('f-stock').addEventListener('change', function (e) { S.stock = e.target.checked; apply(); });
    $('sort').addEventListener('change', function (e) { S.sort = e.target.value; apply(); });
    $('fclear').addEventListener('click', function () {
      S.type = ''; S.brands = []; S.pmin = ''; S.pmax = ''; S.stock = false; S.q = ''; S.top = ''; showAll = false; bq = ''; $('f-bq').value = '';
      var sq = document.getElementById('q'); if (sq) sq.value = '';
      drawForm(); apply();
    });
    app.querySelectorAll('.fsec-h').forEach(function (b) {
      b.addEventListener('click', function () { var k = b.dataset.sec; open[k] = !open[k]; b.setAttribute('aria-expanded', String(open[k])); $('fsec-' + k).hidden = !open[k]; });
    });

    /* Mobile: the panel opens from the bottom. */
    function sheet(on) {
      panel.classList.toggle('open', on); $('fback').classList.toggle('open', on); document.body.classList.toggle('fp-lock', on);
      if (on) $('fclose').focus(); else $('fopen').focus();
    }
    $('fopen').addEventListener('click', function () { sheet(true); });
    $('fclose').addEventListener('click', function () { sheet(false); });
    $('fback').addEventListener('click', function () { sheet(false); });
    $('fshow').addEventListener('click', function () { sheet(false); window.scrollTo(0, 0); });
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel.classList.contains('open')) sheet(false); });
    window.addEventListener('hashchange', function () { document.body.classList.remove('fp-lock'); }, { once: true });

    drawForm(); apply();
    return 'Store';
  });
})();
