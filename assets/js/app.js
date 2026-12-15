(function () {
  var root = document.documentElement, body = document.body;
  var osReduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
  // OS setting keeps gentle fades (handled in CSS); only the in-app switch removes motion entirely.
  function noMotion() { return root.getAttribute('data-reduce-motion') === 'true' || window.__reduceMotion === true; }
  function raf(fn) { return (window.requestAnimationFrame || function (f) { return setTimeout(f, 16); })(fn); }
  var hasVT = 'onpagereveal' in window; // cross-document view transitions handle page changes natively

  // soft fade between pages — only where view transitions aren't available
  window.addEventListener('pageshow', function () { body.classList.remove('leaving'); });
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (hasVT || noMotion() || !a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
    var u = new URL(a.href, location.href);
    if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search && u.hash)) return;
    e.preventDefault(); body.classList.add('leaving');
    setTimeout(function () { location.href = a.href; }, 130);
  });

  // light / dark, remembered, with a soft colour cross-fade
  [].forEach.call(document.querySelectorAll('.theme-toggle'), function (b) {
    b.addEventListener('click', function () {
      var t = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      if (!noMotion()) { root.classList.add('theming'); setTimeout(function () { root.classList.remove('theming'); }, 420); }
      root.setAttribute('data-theme', t);
      try { localStorage.setItem('jc_theme', t); } catch (e) {}
    });
  });

  // ---------- mobile: bottom tab indicator (slides from the previous tab) ----------
  (function () {
    var bar = document.getElementById('m-tabbar'); if (!bar) return;
    var ind = bar.querySelector('.m-ind'), tabs = [].slice.call(bar.querySelectorAll('.m-tab'));
    var idx = -1; tabs.forEach(function (t, i) { if (idx < 0 && t.classList.contains('active')) idx = i; });
    if (!ind || idx < 0) { if (ind) ind.style.opacity = '0'; return; }
    function put(i) { var t = tabs[i]; ind.style.width = t.offsetWidth + 'px'; ind.style.transform = 'translateX(' + t.offsetLeft + 'px)'; }
    var prev = -1;
    try { var r = (sessionStorage.getItem('jc_tab') || '').split(':'); if (+r[1] === tabs.length) prev = +r[0]; sessionStorage.setItem('jc_tab', idx + ':' + tabs.length); } catch (e) {}
    var from = (prev >= 0 && prev !== idx && !noMotion()) ? prev : idx;
    ind.style.transition = 'none'; put(from); void ind.offsetWidth; ind.style.transition = '';
    raf(function () { raf(function () { put(idx); }); });
    window.addEventListener('resize', function () { ind.style.transition = 'none'; put(idx); void ind.offsetWidth; ind.style.transition = ''; });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { ind.style.transition = 'none'; put(idx); void ind.offsetWidth; ind.style.transition = ''; });
  })();


  // ---------- desktop: sliding pill in the sidebar ----------
  (function () {
    var nav = document.querySelector('.side-nav'); if (!nav) return;
    var links = [].slice.call(nav.querySelectorAll('.side-link'));
    var idx = -1; links.forEach(function (l, i) { if (idx < 0 && l.classList.contains('active')) idx = i; });
    if (idx < 0) return;
    var ind = document.createElement('span'); ind.className = 'side-ind'; ind.setAttribute('aria-hidden', 'true');
    nav.insertBefore(ind, nav.firstChild); nav.classList.add('has-ind');
    function put(i) { var l = links[i]; ind.style.height = l.offsetHeight + 'px'; ind.style.transform = 'translateY(' + l.offsetTop + 'px)'; }
    function snap(i) { ind.style.transition = 'none'; put(i); void ind.offsetWidth; ind.style.transition = ''; }
    var prev = -1;
    try { var r = (sessionStorage.getItem('jc_side') || '').split(':'); if (+r[1] === links.length) prev = +r[0]; sessionStorage.setItem('jc_side', idx + ':' + links.length); } catch (e) {}
    snap((prev >= 0 && prev !== idx && !noMotion()) ? prev : idx);
    raf(function () { raf(function () { put(idx); }); });
    window.addEventListener('resize', function () { snap(idx); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { snap(idx); });
  })();

  // ---------- mobile: account sheet (tap avatar, swipe down / tap outside to close) ----------
  (function () {
    var sheet = document.getElementById('m-sheet'), scrim = document.getElementById('m-scrim');
    if (!sheet) return;
    var openers = document.querySelectorAll('[data-sheet-open]');
    function set(open) { body.classList.toggle('sheet-open', open); [].forEach.call(openers, function (o) { o.setAttribute('aria-expanded', open ? 'true' : 'false'); }); }
    [].forEach.call(openers, function (o) { o.addEventListener('click', function () { set(!body.classList.contains('sheet-open')); }); });
    if (scrim) scrim.addEventListener('click', function () { set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    var y0 = 0, dy = 0, drag = false;
    sheet.addEventListener('touchstart', function (e) { y0 = e.touches[0].clientY; dy = 0; drag = true; sheet.style.transition = 'none'; }, { passive: true });
    sheet.addEventListener('touchmove', function (e) { if (!drag) return; dy = Math.max(0, e.touches[0].clientY - y0); sheet.style.transform = 'translateY(' + dy + 'px)'; }, { passive: true });
    function end() { if (!drag) return; drag = false; sheet.style.transition = ''; sheet.style.transform = ''; if (dy > 80) set(false); }
    sheet.addEventListener('touchend', end, { passive: true }); sheet.addEventListener('touchcancel', end, { passive: true });
  })();

  // ---------- intro sequence: tight stagger, content only ----------
  var hero = [].slice.call(document.querySelectorAll('.home-hero-copy > *')).filter(function (el) { return !el.classList.contains('home-eyebrow'); });
  hero.forEach(function (el, i) { el.classList.add('intro-item'); el.style.setProperty('--d', (0.1 + i * 0.07) + 's'); });

  var sel = '.dash-hero,.container > .alert,.stat-card,.card,.flex-between,.filter-bar,.results-count,.container > table,.container > h1,.container > p';
  var items = [].slice.call(document.querySelectorAll(sel)).filter(function (el) { return !el.closest('.home-hero'); });
  var later = [], n = 0;
  items.forEach(function (el) {
    if (el.getBoundingClientRect().top < window.innerHeight * 0.92) {
      el.classList.add('intro-item'); el.style.setProperty('--d', (0.08 + Math.min(n++, 9) * 0.06) + 's');
    } else { el.classList.add('reveal'); later.push(el); }
  });
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: .06, rootMargin: '0px 0px -4% 0px' });
    later.forEach(function (el) { io.observe(el); });
  } else later.forEach(function (el) { el.classList.add('in'); });

  // row stagger
  [].forEach.call(document.querySelectorAll('tbody'), function (g) {
    [].forEach.call(g.children, function (el, i) { el.style.animationDelay = (0.2 + Math.min(i, 10) * 0.04) + 's'; });
  });
  [].forEach.call(document.querySelectorAll('.card'), function (g) {
    [].forEach.call(g.querySelectorAll(':scope > .activity-row'), function (el, i) { el.style.animationDelay = (0.25 + i * 0.05) + 's'; });
  });

  // count-up, lands right as the cards settle
  [].forEach.call(document.querySelectorAll('[data-count]'), function (el) {
    var end = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null;
    if (!end || noMotion()) return;
    el.textContent = '0';
    setTimeout(function () {
      raf(function step(ts) { t0 = t0 || ts; var p = Math.min((ts - t0) / 900, 1); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 4))); if (p < 1) raf(step); });
    }, 250);
  });

  // button ripple
  document.addEventListener('pointerdown', function (e) {
    if (noMotion()) return;
    var b = e.target.closest && e.target.closest('.btn'); if (!b) return;
    var r = b.getBoundingClientRect(), d = document.createElement('span');
    d.className = 'ripple'; d.style.left = (e.clientX - r.left) + 'px'; d.style.top = (e.clientY - r.top) + 'px';
    b.appendChild(d); setTimeout(function () { d.remove(); }, 700);
  });

  // ---------- address map popover: hover/focus via CSS; tap, Enter and Escape handled here (original behaviour from the old system) ----------
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('.address-hover:not(.no-photo)');
    [].forEach.call(document.querySelectorAll('.address-hover.open'), function (n) { if (n !== t) n.classList.remove('open'); });
    if (t && !e.target.closest('.address-photo-popover')) t.classList.toggle('open');
  });
  document.addEventListener('keydown', function (e) {
    var t = e.target.closest && e.target.closest('.address-hover:not(.no-photo)');
    if (e.key === 'Enter' && t && e.target === t) { e.preventDefault(); t.classList.toggle('open'); }
    if (e.key === 'Escape') [].forEach.call(document.querySelectorAll('.address-hover.open'), function (n) { n.classList.remove('open'); });
  });
})();
