(function () {
  var D = window.DFD;
  // Hero picture (owner, 29 Nov 2026): the supplied product-display photo replaces the old drawing.
  function heroArt() {
    return '<img src="/channels/duty-free-dubai/img/hero.webp" width="1200" height="900" alt="Original cigarettes display" fetchpriority="high" decoding="async">';
  }
  function count(cat) { return D.products.filter(function (p) { return p.category === cat; }).length; }
  D.route(/^\/$/, function (app) {
    var order = ['c-hard', 'c-slim', 'c-nano', 'c-cigar', 'c-vape'];
    // Owner, 28 Nov 2026: every category in the owner's screenshot order (D.categories is already sorted server-side). Under each title: a slider with the first five products of that category's list
    // (same default order as the Store list: name A-Z; fewer than five = show what exists). View All opens the full category list. Lighters & accessories stay off the home page.
    var brands = '';
    D.categories.forEach(function (c) {
      if (/lighter/i.test(c.top || '') || /^lighters?$/i.test(c.name)) return;
      var l = D.products.filter(function (p) { return p.category === c.id; }).sort(function (x, y) { return x.name.localeCompare(y.name); });
      if (!l.length) return;
      var href = '#/store?cat=' + encodeURIComponent(c.id);
      brands += '<section class="catrow" aria-label="' + D.esc(c.name) + '"><div class="crow-h"><h2>' + D.esc(c.name) + '</h2><a class="viewall" href="' + href + '">View All <span aria-hidden="true">\u2192</span><span class="vn">' + l.length + '</span></a></div>' +
        '<div class="slider"><button class="sbtn prev" type="button" aria-label="Previous ' + D.esc(c.name) + '">\u2039</button><div class="strack" tabindex="-1">' +
        l.slice(0, 5).map(function (p) { return D.card(p).replace('loading="lazy"', 'loading="eager"'); }).join('') +
        '</div><button class="sbtn next" type="button" aria-label="Next ' + D.esc(c.name) + '">\u203a</button></div></section>';
    });
    var tiles = '';
    tiles += '<div class="t i-1"><span class="ico" aria-hidden="true">৳</span><div><h3 style="font-size:1.1rem">Cash on delivery</h3><small>Pay when it arrives</small></div></div>' +
      '<div class="t i-2"><span class="ico" aria-hidden="true">→</span><div><h3 style="font-size:1.1rem">Nationwide delivery</h3><small>Across Bangladesh</small></div></div>' +
      '<div class="t i-3"><span class="ico" aria-hidden="true">✓</span><div><h3 style="font-size:1.1rem">' + (D.config.ageGate ? 'Age verification' : 'Easy ordering') + '</h3><small>' + (D.config.ageGate ? 'For adults 18 and over' : 'Confirmed by phone') + '</small></div></div>';
    app.innerHTML = '<section class="hero" aria-label="Hero"><div class="txt"><span class="crumb">Home</span><h1>Duty free, <em>delivered</em></h1><p>' + D.esc(D.config.heroText) + '</p><div class="acts"><a class="btn" href="#/store">Shop now</a>' + (D.config.cta2 ? '<a class="btn line" href="' + D.config.cta2.href + '">' + D.esc(D.config.cta2.label) + '</a>' : '') + '</div></div><div class="art" aria-hidden="true">' + heroArt() + '</div></section>' +
      (brands ? '<div class="catrows">' + brands + '</div>' : '') +
      '<section class="bento" aria-label="Delivery and payment">' + tiles + '</section>';

    // Sliders (owner, 28 Nov 2026): slow smooth auto-advance with a pause on every view so each picture can be seen; swipe / arrows always work.
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var DWELL = 4500, SLIDE_MS = 1100, RESUME = 7000;
    function ease(t) { return t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; }
    var rowIx = 0;
    [].forEach.call(app.querySelectorAll('.slider'), function (root) {
      var tr = root.querySelector('.strack'), sl = [].slice.call(tr.children), prev = root.querySelector('.prev'), next = root.querySelector('.next');
      var raf = 0, timer = null, inView = false, held = false, resumeAt = 0, me = rowIx++;
      function maxL() { return tr.scrollWidth - tr.clientWidth; }
      function mark() { prev.disabled = tr.scrollLeft <= 2; next.disabled = tr.scrollLeft >= maxL() - 2; root.classList.toggle('nomore', maxL() <= 2); }
      function idx() { var best = 0, bd = 1e9; sl.forEach(function (e, i) { var d = Math.abs(e.offsetLeft - tr.offsetLeft - tr.scrollLeft); if (d < bd) { bd = d; best = i; } }); return best; }
      function glide(to, ms) {
        to = Math.max(0, Math.min(maxL(), to));
        if (reduce) { tr.scrollLeft = to; mark(); return; }
        cancelAnimationFrame(raf);
        var from = tr.scrollLeft, t0 = performance.now(); if (Math.abs(to - from) < 2) return;
        tr.style.scrollSnapType = 'none'; tr.style.scrollBehavior = 'auto';
        (function step(now) {
          var k = Math.min(1, (now - t0) / ms); tr.scrollLeft = from + (to - from) * ease(k);
          if (k < 1) raf = requestAnimationFrame(step); else { tr.style.scrollSnapType = ''; tr.style.scrollBehavior = ''; mark(); }
        })(t0);
      }
      function stopAnim() { cancelAnimationFrame(raf); tr.style.scrollSnapType = ''; tr.style.scrollBehavior = ''; }
      function page(dir) { // one view forward/back, ends clamp to the last card
        var i = idx(), perView = Math.max(1, Math.round(tr.clientWidth / sl[0].offsetWidth)), j = Math.max(0, Math.min(sl.length - 1, i + dir * perView));
        glide(sl[j].offsetLeft - tr.offsetLeft, 800);
      }
      prev.addEventListener('click', function () { hold(); page(-1); });
      next.addEventListener('click', function () { hold(); page(1); });
      tr.addEventListener('scroll', function () { clearTimeout(tr._t); tr._t = setTimeout(mark, 50); }, { passive: true });
      mark(); window.addEventListener('resize', mark);
      // auto-advance
      function hold() { resumeAt = Date.now() + RESUME; }
      ['touchstart', 'pointerdown', 'wheel', 'focusin'].forEach(function (ev) { root.addEventListener(ev, function () { hold(); if (ev !== 'wheel') stopAnim(); }, { passive: true }); });
      root.addEventListener('mouseenter', function () { held = true; }); root.addEventListener('mouseleave', function () { held = false; hold(); });
      function tick() {
        if (!document.body.contains(root)) { clearInterval(timer); return; }
        if (!inView || held || document.hidden || Date.now() < resumeAt || maxL() <= 2) return;
        if (tr.scrollLeft >= maxL() - 2) glide(0, SLIDE_MS + 400); else { var i = idx(), perView = Math.max(1, Math.round(tr.clientWidth / sl[0].offsetWidth)); glide(Math.min(maxL(), sl[Math.min(sl.length - 1, i + perView)].offsetLeft - tr.offsetLeft), SLIDE_MS); }
      }
      if (!reduce) {
        if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { inView = en[0].isIntersecting; }, { threshold: .5 }).observe(root); else inView = true;
        setTimeout(function () { timer = setInterval(tick, DWELL); }, (me % 5) * 700); // stagger rows so they do not all move together
      }
    });

    return 'Home';
  });
})();
