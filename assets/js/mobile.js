/**
 * Mobile interaction layer (phones / small tablets, <= 860px).
 *
 * Everything here is progressive enhancement on top of the mobile CSS in
 * assets/css/style.css — the site is fully usable without it. Nothing runs
 * on desktop, and nothing runs at all when the person has turned on
 * "Reduce motion & disable flashing effects" in the accessibility panel
 * (or their phone's own reduce-motion setting): content then simply
 * appears, with no movement.
 *
 * What it adds:
 *   - scroll progress line + header that tucks away while scrolling down
 *   - cards / tiles / list items that fade up as they scroll into view
 *   - numbers that count up the first time they're seen
 *   - touch ripple + light haptic tick on buttons
 *   - a bottom-tab indicator that slides from the previous tab to the new one
 *   - swipe right to close the menu, swipe down to dismiss bottom sheets
 *   - a back-to-top button
 *
 * The minimap magnifier is intentionally NOT part of mobile (phones have
 * pinch-to-zoom) — nothing in this file touches it.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var mq = window.matchMedia ? window.matchMedia('(max-width: 860px)') : { matches: false };
  var started = false;

  function isMobile() { return !!mq.matches; }

  // Checked at the moment of use (not once at load), because the accessibility
  // panel's toggle can change it without a page reload.
  function reduced() {
    if (root.getAttribute('data-reduce-motion') === 'true' || window.__reduceMotion === true) return true;
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function tick(ms) {
    if (reduced() || !navigator.vibrate) return;
    try { navigator.vibrate(ms); } catch (e) { /* not supported / blocked — fine */ }
  }

  function raf(fn) { return (window.requestAnimationFrame || function (f) { return setTimeout(f, 16); })(fn); }

  /* ---------- scroll progress line + header auto-hide + back-to-top ---------- */
  function setupScroll() {
    var header = document.querySelector('.site-header');
    var bar = document.createElement('div');
    bar.id = 'm-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    var topBtn = document.createElement('button');
    topBtn.type = 'button';
    topBtn.id = 'm-top-btn';
    topBtn.setAttribute('aria-label', 'Back to top');
    topBtn.innerHTML = '<i class="fa-solid fa-arrow-up" aria-hidden="true"></i>';
    topBtn.addEventListener('click', function () {
      tick(8);
      window.scrollTo({ top: 0, behavior: reduced() ? 'auto' : 'smooth' });
    });
    document.body.appendChild(topBtn);

    var lastY = window.pageYOffset || 0;
    var ticking = false;

    function update() {
      ticking = false;
      if (!isMobile()) return;
      var y = Math.max(0, window.pageYOffset || 0);
      var max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      bar.style.transform = 'scaleX(' + Math.min(1, y / max) + ')';
      topBtn.classList.toggle('show', y > 520);

      if (header) {
        header.classList.toggle('m-scrolled', y > 8);
        var locked = root.classList.contains('m-lock') || document.body.style.overflow === 'hidden';
        var dy = y - lastY;
        if (locked || y <= 120) {
          header.classList.remove('m-hidden');
        } else if (dy > 8 && !reduced()) {
          header.classList.add('m-hidden');
        } else if (dy < -8) {
          header.classList.remove('m-hidden');
        }
      }
      if (Math.abs(y - lastY) > 8) lastY = y;
    }

    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; raf(update); }
    }, { passive: true });

    // Keyboard users tabbing into the header must be able to see it.
    if (header) header.addEventListener('focusin', function () { header.classList.remove('m-hidden'); });
    update();
  }

  /* ---------- scroll reveal ---------- */
  var REVEAL_SEL = '.card, .stat-card, .side-panel, .filter-bar, .queue-item, .home-step, ' +
    '.home-section-head, .home-hero, .home-hero-stat, .home-final-cta, .alert, ' +
    '.pdao-credibility, .results-count, .pagination, table tr';
  var NO_REVEAL_IN = '.modal-overlay, .mobile-nav-overlay, .a11y-panel-overlay, #magnifier-widget';

  function setupReveal() {
    if (!('IntersectionObserver' in window) || reduced()) return;
    var nodes = document.querySelectorAll(REVEAL_SEL);
    var targets = [];
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      if (el.closest(NO_REVEAL_IN)) continue;                              // popups animate themselves
      if (el.parentElement && el.parentElement.closest('.m-reveal')) continue; // only the outermost block moves
      el.classList.add('m-reveal');
      targets.push(el);
    }
    if (!targets.length) return;
    root.classList.add('m-js');

    var io = new IntersectionObserver(function (entries) {
      var seen = entries.filter(function (en) { return en.isIntersecting; })
        .sort(function (a, b) { return a.boundingClientRect.top - b.boundingClientRect.top; });
      seen.forEach(function (en, idx) {
        var node = en.target;
        node.style.transitionDelay = (Math.min(idx, 5) * 70) + 'ms';   // gentle stagger within a batch
        node.classList.add('m-in');
        io.unobserve(node);
        // Once the entrance has finished, hand the element back to its normal
        // styles so hover/press feedback isn't held back by the reveal rules.
        setTimeout(function () {
          node.style.transitionDelay = '';
          node.classList.remove('m-reveal', 'm-in');
        }, 1400);
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -6% 0px' });
    targets.forEach(function (t) { io.observe(t); });
  }

  /* ---------- count-up numbers ---------- */
  function setupCountUp() {
    if (!('IntersectionObserver' in window) || reduced()) return;
    var els = document.querySelectorAll('.stat-num, .home-hero-stat-num, .placements-spotlight-num');
    var list = [];
    for (var i = 0; i < els.length; i++) {
      var txt = (els[i].textContent || '').trim();
      if (/^\d{1,7}$/.test(txt) && parseInt(txt, 10) > 0) {
        els[i].setAttribute('data-count', txt);
        els[i].textContent = '0';
        list.push(els[i]);
      }
    }
    if (!list.length) return;

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        run(en.target);
      });
    }, { threshold: 0.4 });

    function run(el) {
      var end = parseInt(el.getAttribute('data-count'), 10);
      var dur = 900, t0 = null;
      function step(ts) {
        if (t0 === null) t0 = ts;
        var p = Math.min(1, (ts - t0) / dur);
        var eased = 1 - Math.pow(1 - p, 3);
        el.textContent = String(Math.round(end * eased));
        if (p < 1 && !reduced()) raf(step); else el.textContent = String(end);
      }
      raf(step);
    }
    list.forEach(function (el) { io.observe(el); });
  }

  /* ---------- ripple + haptic tick ---------- */
  function setupPress() {
    var RIPPLE_SEL = '.btn, .page-btn, .icon-btn, .role-card, .mobile-nav-drawer .nav-link';
    var TICK_SEL = RIPPLE_SEL + ', .mobile-tab-bar a, .mobile-menu-btn, .mobile-bell';
    document.addEventListener('pointerdown', function (e) {
      if (!isMobile() || e.pointerType === 'mouse') return;
      var tickable = e.target.closest && e.target.closest(TICK_SEL);
      if (tickable && !tickable.disabled) tick(6);
      if (reduced()) return;
      var t = e.target.closest && e.target.closest(RIPPLE_SEL);
      if (!t || t.disabled || t.classList.contains('disabled')) return;
      var r = t.getBoundingClientRect();
      var size = Math.max(r.width, r.height) * 1.6;
      var s = document.createElement('span');
      s.className = 'm-ripple';
      s.setAttribute('aria-hidden', 'true');
      s.style.width = s.style.height = size + 'px';
      s.style.left = (e.clientX - r.left - size / 2) + 'px';
      s.style.top = (e.clientY - r.top - size / 2) + 'px';
      if (window.getComputedStyle(t).position === 'static') t.style.position = 'relative';
      t.classList.add('m-rippleable');
      t.appendChild(s);
      setTimeout(function () { if (s.parentNode) s.parentNode.removeChild(s); }, 650);
    }, { passive: true });
  }

  /* ---------- bottom tab indicator that slides between pages ---------- */
  function setupTabIndicator() {
    var bar = document.querySelector('.mobile-tab-bar');
    if (!bar) return;
    var links = [].slice.call(bar.querySelectorAll('a'));
    var idx = -1;
    links.forEach(function (a, i) { if (idx < 0 && a.classList.contains('active')) idx = i; });
    var ind = document.createElement('span');
    ind.className = 'tab-indicator';
    ind.setAttribute('aria-hidden', 'true');
    bar.appendChild(ind);
    root.classList.add('m-tabind');
    if (idx < 0) { ind.style.opacity = '0'; store(-1); return; }   // e.g. a page that lives under "More"

    function xFor(i) { var a = links[i]; return a.offsetLeft + (a.offsetWidth - 36) / 2; }
    function place(i) { ind.style.transform = 'translateX(' + xFor(i) + 'px)'; }
    function store(i) {
      try { window.sessionStorage.setItem('jc_tab_prev', i + ':' + links.length); } catch (e) {}
    }
    var prev = -1;
    try {
      var raw = (window.sessionStorage.getItem('jc_tab_prev') || '').split(':');
      if (parseInt(raw[1], 10) === links.length) prev = parseInt(raw[0], 10);
    } catch (e) {}

    var from = (prev >= 0 && prev < links.length && prev !== idx && !reduced()) ? prev : idx;
    ind.style.transition = 'none';
    place(from);
    void ind.offsetWidth;                // commit the start position before animating
    ind.style.transition = '';
    raf(function () { place(idx); });
    store(idx);

    window.addEventListener('resize', function () {
      ind.style.transition = 'none';
      place(idx);
    });
  }

  /* ---------- scroll lock while the menu / accessibility sheet is open ---------- */
  function setupLock() {
    if (!window.MutationObserver) return;
    var overlays = [document.getElementById('mobile-nav-overlay'), document.getElementById('a11y-panel-overlay')];
    function sync() {
      var open = overlays.some(function (o) { return o && o.classList.contains('open'); });
      root.classList.toggle('m-lock', open);
    }
    var mo = new MutationObserver(sync);
    overlays.forEach(function (o) { if (o) mo.observe(o, { attributes: true, attributeFilter: ['class'] }); });
  }

  /* ---------- swipe right to close the menu ---------- */
  function setupDrawerSwipe() {
    var overlay = document.getElementById('mobile-nav-overlay');
    var drawer = overlay && overlay.querySelector('.mobile-nav-drawer');
    var closeBtn = document.getElementById('mobile-nav-close');
    if (!drawer || !closeBtn) return;
    var x0 = 0, y0 = 0, dx = 0, drag = false;

    drawer.addEventListener('touchstart', function (e) {
      var t = e.touches[0]; x0 = t.clientX; y0 = t.clientY; dx = 0; drag = false;
    }, { passive: true });
    drawer.addEventListener('touchmove', function (e) {
      var t = e.touches[0];
      var mx = t.clientX - x0, my = t.clientY - y0;
      if (!drag && mx > 10 && Math.abs(mx) > Math.abs(my) * 1.4) { drag = true; drawer.style.transition = 'none'; }
      if (drag) { dx = Math.max(0, mx); drawer.style.transform = 'translateX(' + dx + 'px)'; }
    }, { passive: true });
    function end() {
      if (!drag) return;
      drawer.style.transition = '';
      drawer.style.transform = '';
      if (dx > 90) { tick(8); closeBtn.click(); }
      drag = false; dx = 0;
    }
    drawer.addEventListener('touchend', end, { passive: true });
    drawer.addEventListener('touchcancel', end, { passive: true });
  }

  /* ---------- swipe down to dismiss bottom sheets (popups + accessibility panel) ---------- */
  function setupSheetSwipe() {
    var sheet = null, y0 = 0, x0 = 0, dy = 0, drag = false;

    function closeSheet(s) {
      var panel = s.classList.contains('a11y-panel');
      var btn = panel ? document.getElementById('a11y-panel-close') : s.querySelector('[data-modal-close]');
      if (btn) { btn.click(); return; }
      var overlay = s.closest('.modal-overlay');         // reason popups: same as tapping the dimmed backdrop
      if (overlay) overlay.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    }
    function reset(s) { s.style.transform = ''; s.style.transition = ''; s.style.animation = ''; }

    document.addEventListener('touchstart', function (e) {
      if (!isMobile()) return;
      var el = e.target.closest && e.target.closest('.modal-card, .a11y-panel');
      if (!el || (e.target.closest('input, textarea, select, [contenteditable], .segmented'))) { sheet = null; return; }
      sheet = el; drag = false; dy = 0;
      y0 = e.touches[0].clientY; x0 = e.touches[0].clientX;
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
      if (!sheet) return;
      var my = e.touches[0].clientY - y0, mx = e.touches[0].clientX - x0;
      if (!drag) {
        if (my > 8 && sheet.scrollTop <= 0 && my > Math.abs(mx)) {
          drag = true;
          sheet.style.animation = 'none';      // the open animation would otherwise pin the transform
          sheet.style.transition = 'none';
        } else { return; }
      }
      dy = Math.max(0, my);
      e.preventDefault();                       // stop the page scrolling / pull-to-refresh under the drag
      sheet.style.transform = 'translateY(' + dy + 'px)';
    }, { passive: false });

    function release() {
      if (!sheet || !drag) { sheet = null; return; }
      var s = sheet; sheet = null; drag = false;
      if (dy > 110) {
        tick(8);
        s.style.transition = 'transform 200ms ease';
        s.style.transform = 'translateY(100%)';
        setTimeout(function () { closeSheet(s); reset(s); }, 190);
      } else {
        s.style.transition = 'transform 180ms ease';
        s.style.transform = 'translateY(0)';
        setTimeout(function () { reset(s); }, 190);
      }
    }
    document.addEventListener('touchend', release, { passive: true });
    document.addEventListener('touchcancel', release, { passive: true });
  }

  function start() {
    if (started || !isMobile()) return;
    started = true;
    var steps = [setupScroll, setupReveal, setupCountUp, setupPress, setupTabIndicator, setupLock, setupDrawerSwipe, setupSheetSwipe];
    steps.forEach(function (fn) {
      try { fn(); } catch (err) { if (window.console && console.warn) console.warn('[mobile.js]', fn.name, err); }
    });
  }

  function boot() {
    start();
    if (mq.addEventListener) mq.addEventListener('change', start);
    else if (mq.addListener) mq.addListener(start);   // older Safari
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
