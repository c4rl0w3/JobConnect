/**
 * JobConnect Accessibility Toolkit
 * Persists preferences in-session (per browser tab) via a plain JS store,
 * since this file also gets reused inside contexts where localStorage
 * may be restricted; on a real deployed site it also mirrors to
 * localStorage so preferences survive reloads.
 */
(function () {
  'use strict';

  // TEMPORARY DIAGNOSTIC — open your browser's DevTools Console (F12) and
  // reload the page. If you do NOT see this exact line, the browser (or
  // your server) is still serving the OLD accessibility.js, and none of
  // the magnifier fixes below can possibly be running yet — that's the
  // first thing to rule out before anything else. Safe to delete later.
  if (window.console && console.log) console.log('[accessibility.js] MAGNIFIER-PIN-BUILD v5 loaded');

  var root = document.documentElement;
  var store = {};
  var hasLocalStorage = (function () {
    try { window.localStorage.setItem('__t', '1'); window.localStorage.removeItem('__t'); return true; }
    catch (e) { return false; }
  })();

  function saveSetting(key, value) {
    store[key] = value;
    if (hasLocalStorage) {
      try { window.localStorage.setItem('a11y_' + key, JSON.stringify(value)); } catch (e) {}
    }
  }
  function loadSetting(key, fallback) {
    if (hasLocalStorage) {
      try {
        var v = window.localStorage.getItem('a11y_' + key);
        if (v !== null) return JSON.parse(v);
      } catch (e) {}
    }
    return (key in store) ? store[key] : fallback;
  }

  // The TTS status bar auto-hides itself a few seconds after it appears
  // (rather than staying on screen permanently), and can be dismissed early.
  var TTS_BAR_AUTO_HIDE_MS = 4000;
  var ttsBarTimer = null;
  function showTtsBar() {
    var bar = document.getElementById('tts-status-bar');
    if (!bar) return;
    bar.classList.add('open');
    if (ttsBarTimer) clearTimeout(ttsBarTimer);
    ttsBarTimer = setTimeout(function () { hideTtsBar(); }, TTS_BAR_AUTO_HIDE_MS);
  }
  function hideTtsBar() {
    var bar = document.getElementById('tts-status-bar');
    if (bar) bar.classList.remove('open');
    if (ttsBarTimer) { clearTimeout(ttsBarTimer); ttsBarTimer = null; }
  }
  (function wireTtsBarClose() {
    var closeBtn = document.getElementById('tts-bar-close');
    if (closeBtn) closeBtn.addEventListener('click', hideTtsBar);
  })();

  // Saved theme, with the old "soft" name mapped to "light" (renamed).
  function currentTheme() {
    var t = loadSetting('theme', 'dark');
    if (t === 'soft') { t = 'light'; saveSetting('theme', 'light'); }
    return (t === 'light') ? 'light' : 'dark';
  }

  /* ============ Apply preferences on load ============ */
  function applyAll() {
    root.setAttribute('data-theme', currentTheme());
    root.setAttribute('data-contrast', loadSetting('contrast', 'normal'));
    root.setAttribute('data-reduce-motion', loadSetting('reduceMotion', false));
    window.__reduceMotion = !!loadSetting('reduceMotion', false);
    var fs = loadSetting('fontScale', 100);
    root.style.setProperty('--fs-scale', (fs / 100).toString());

    // Read-aloud arrow-key + click navigation: on by default.
    // The flag enables the feature; the status bar itself only flashes
    // briefly on load rather than staying pinned on screen.
    var ttsOn = !!loadSetting('ttsNav', true);
    window.__ttsNavEnabled = ttsOn;
    if (ttsOn) showTtsBar(); else hideTtsBar();
  }
  applyAll();

  document.addEventListener('DOMContentLoaded', function () {
    // Each init function is isolated: if one throws (e.g. a page missing
    // some expected element), it's logged and skipped instead of quietly
    // preventing every function after it in this list from ever running —
    // which previously meant one broken piece could take keyboard/TTS
    // navigation down with it, with no visible error at all.
    function safeInit(fn) {
      try { fn(); } catch (err) {
        if (window.console && console.error) console.error('[accessibility.js] ' + fn.name + ' failed to initialize:', err);
      }
    }
    safeInit(buildPanel);
    safeInit(buildTTS);
    safeInit(wireToggleButton);
    safeInit(wireAddressPhotoToggle);
    safeInit(wireMobileMenu);
    safeInit(buildMagnifier);
  });

  /* ============ Establishment photo popover: tap-to-toggle for touch ============ */
  // Hover/focus already show the popover via CSS; this adds tap support so
  // touchscreen users (who have no ":hover") can still open/close it, and
  // closes any open popover when tapping elsewhere on the page.
  function wireAddressPhotoToggle() {
    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('.address-hover');
      document.querySelectorAll('.address-hover.open').forEach(function (n) {
        if (n !== trigger) n.classList.remove('open');
      });
      if (trigger && !trigger.classList.contains('no-photo')) {
        trigger.classList.toggle('open');
      }
    });
  }

  /* ============ Mobile nav drawer (hamburger + bottom-bar "More") ============ */
  function wireMobileMenu() {
    var overlay = document.getElementById('mobile-nav-overlay');
    if (!overlay) return;
    var openBtns = [document.getElementById('mobile-menu-btn'), document.getElementById('mobile-menu-btn-2')];
    var closeBtn = document.getElementById('mobile-nav-close');

    function open(e) {
      if (e) e.preventDefault();
      overlay.classList.add('open');
      var firstLink = overlay.querySelector('.nav-link');
      if (firstLink) firstLink.focus();
      var trigger = document.getElementById('mobile-menu-btn');
      if (trigger) trigger.setAttribute('aria-expanded', 'true');
    }
    function close() {
      overlay.classList.remove('open');
      var trigger = document.getElementById('mobile-menu-btn');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }

    openBtns.forEach(function (btn) { if (btn) btn.addEventListener('click', open); });
    if (closeBtn) closeBtn.addEventListener('click', close);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  }

  /* ============ Floating toggle button ============ */
  function wireToggleButton() {
    var btn = document.getElementById('a11y-toggle-btn');
    var overlay = document.getElementById('a11y-panel-overlay');
    if (!btn || !overlay) return;
    btn.addEventListener('click', function () {
      overlay.classList.add('open');
      var firstControl = overlay.querySelector('button, input');
      if (firstControl) firstControl.focus();
    });
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) overlay.classList.remove('open');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') overlay.classList.remove('open');
    });
    var closeBtn = document.getElementById('a11y-panel-close');
    if (closeBtn) closeBtn.addEventListener('click', function () { overlay.classList.remove('open'); });
  }

  /* ============ Panel wiring ============ */
  function buildPanel() {
    // Theme segmented control
    wireSegmented('theme-seg', function (val) {
      root.setAttribute('data-theme', val);
      saveSetting('theme', val);
    }, currentTheme());

    // Contrast toggle
    wireSwitch('contrast-switch', function (checked) {
      var val = checked ? 'high' : 'normal';
      root.setAttribute('data-contrast', val);
      saveSetting('contrast', val);
    }, loadSetting('contrast', 'normal') === 'high');

    // Reduce motion
    wireSwitch('reduce-motion-switch', function (checked) {
      root.setAttribute('data-reduce-motion', checked);
      window.__reduceMotion = checked;
      saveSetting('reduceMotion', checked);
    }, !!loadSetting('reduceMotion', false));

    // Font size slider (100-300%)
    var slider = document.getElementById('font-size-range');
    var label = document.getElementById('font-size-label');
    if (slider) {
      var initial = loadSetting('fontScale', 100);
      slider.value = initial;
      if (label) label.textContent = initial + '%';
      slider.addEventListener('input', function () {
        root.style.setProperty('--fs-scale', (slider.value / 100).toString());
        if (label) label.textContent = slider.value + '%';
        saveSetting('fontScale', Number(slider.value));
      });
    }

    // TTS: read items aloud, both via arrow-key navigation and on click/tap
    wireSwitch('tts-switch', function (checked) {
      window.__ttsNavEnabled = checked;
      saveSetting('ttsNav', checked);
      if (checked) {
        showTtsBar();
        speak('Read aloud is on. Click or tap any item to hear it, or use arrow keys to move between items and Enter to activate.');
      } else {
        hideTtsBar();
        window.speechSynthesis && window.speechSynthesis.cancel();
      }
    }, !!loadSetting('ttsNav', true));
    // Note: the magnifier's own enable/disable switch (#magnifier-enable-switch)
    // is wired inside buildMagnifier() itself, since it needs direct access
    // to that tool's internal state (setEnabled/setZoom) to reset cleanly.

    // Reset button
    var resetBtn = document.getElementById('a11y-reset-btn');
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        ['theme','contrast','reduceMotion','fontScale','ttsNav','magnifierEnabled'].forEach(function (k) {
          if (hasLocalStorage) window.localStorage.removeItem('a11y_' + k);
        });
        window.location.reload();
      });
    }
  }

  function wireSegmented(groupId, onChange, initial) {
    var group = document.getElementById(groupId);
    if (!group) return;
    var buttons = group.querySelectorAll('button');
    buttons.forEach(function (b) {
      if (b.dataset.value === String(initial)) b.classList.add('active');
      b.addEventListener('click', function () {
        buttons.forEach(function (x) { x.classList.remove('active'); });
        b.classList.add('active');
        onChange(b.dataset.value);
      });
    });
  }

  function wireSwitch(id, onChange, initial) {
    var input = document.getElementById(id);
    if (!input) return;
    input.checked = !!initial;
    input.addEventListener('change', function () { onChange(input.checked); });
  }

  /* ============ Text-to-speech: narrate literally everything ============ */
  // Interactive elements (the things that DO something when activated).
  var TTS_INTERACTIVE = 'a, button, input, select, textarea, summary, [role="button"], ' +
    '[role="link"], [role="tab"], [role="checkbox"], [role="radio"], [role="switch"], ' +
    '[role="menuitem"], [role="option"], [tabindex]:not([tabindex="-1"])';
  // Content elements (things that just say something, but should still be
  // read aloud when the person moves onto them or taps them, since "every
  // element" includes plain text, images, headings, table cells, list
  // items, etc. — not just controls).
  var TTS_CONTENT = 'h1, h2, h3, h4, h5, h6, p, li, td, th, label, img, figcaption, ' +
    'blockquote, caption, dt, dd, [data-tts]';
  var TTS_SELECTOR = TTS_INTERACTIVE + ', ' + TTS_CONTENT;

  // Container tags we never want to treat as one giant announcement (their
  // children are what actually get read); used to stop "everything" from
  // becoming "read the whole page as one blob" when someone taps a <div>.
  var TTS_SKIP_TAGS = { DIV: 1, SECTION: 1, MAIN: 1, ARTICLE: 1, NAV: 1, HEADER: 1, FOOTER: 1, FORM: 1, UL: 1, OL: 1, TABLE: 1, TBODY: 1, THEAD: 1, TR: 1, BODY: 1, HTML: 1 };

  function speak(text, onEnd) {
    if (!window.speechSynthesis) { if (onEnd) onEnd(); return; }
    window.speechSynthesis.cancel();
    var utter = new SpeechSynthesisUtterance(text);
    utter.rate = 1;
    if (onEnd) {
      utter.onend = onEnd;
      utter.onerror = onEnd;
    }
    window.speechSynthesis.speak(utter);
  }

  function directText(el) {
    // Text belonging directly to this element, not text already announced
    // as part of a nested interactive/content child (avoids double-reading
    // e.g. a <p> that contains a <a>).
    var clone = el.cloneNode(true);
    var nested = clone.querySelectorAll(TTS_SELECTOR);
    nested.forEach(function (n) { n.remove(); });
    return (clone.innerText || clone.textContent || '').trim();
  }

  function describeElement(el) {
    if (!el) return '';
    var explicit = el.getAttribute('aria-label') || el.getAttribute('data-tts');
    if (explicit) return explicit;

    var tag = el.tagName.toLowerCase();
    var text = (directText(el) || el.innerText || el.value || el.placeholder || '').trim().slice(0, 300);

    if (tag === 'img') {
      var alt = el.getAttribute('alt');
      return alt ? 'Image, ' + alt : 'Image (no description available)';
    }
    if (tag === 'input') {
      var type = el.getAttribute('type') || 'text';
      if (type === 'checkbox' || type === 'radio') {
        var labelEl = el.id ? document.querySelector('label[for="' + el.id + '"]') : el.closest('label');
        var labelText = labelEl ? labelEl.innerText : (el.getAttribute('aria-label') || '');
        return labelText + ', ' + type + (el.checked ? ', checked' : ', not checked');
      }
      var labelEl2 = el.id ? document.querySelector('label[for="' + el.id + '"]') : el.closest('label');
      var labelText2 = labelEl2 ? labelEl2.innerText : (el.placeholder || el.getAttribute('aria-label') || '');
      return labelText2 + ' ' + type + ' field' + (el.value ? ', current value ' + el.value : ', empty');
    }
    if (tag === 'select') {
      var labelEl3 = el.id ? document.querySelector('label[for="' + el.id + '"]') : null;
      var labelText3 = labelEl3 ? labelEl3.innerText : (el.getAttribute('aria-label') || 'Dropdown');
      var selected = el.options && el.selectedIndex >= 0 ? el.options[el.selectedIndex].text : '';
      return labelText3 + ' dropdown, currently ' + selected;
    }
    if (tag === 'textarea') {
      var labelEl4 = el.id ? document.querySelector('label[for="' + el.id + '"]') : null;
      var labelText4 = labelEl4 ? labelEl4.innerText : (el.placeholder || 'Text area');
      return labelText4 + ' text area' + (el.value ? ', current value ' + el.value : ', empty');
    }
    if (tag === 'a') {
      var isCurrent = el.classList.contains('active');
      return 'Link, ' + (text || el.getAttribute('aria-label') || 'unlabeled') + (isCurrent ? ', current page' : '');
    }
    if (tag === 'button' || el.getAttribute('role') === 'button') return 'Button, ' + text;
    if (tag === 'summary') return 'Expandable section, ' + text;
    if (/^h[1-6]$/.test(tag)) return 'Heading, ' + text;
    if (tag === 'th') return 'Column header, ' + text;
    if (tag === 'td') return text;
    if (tag === 'li') return 'List item, ' + text;
    if (tag === 'label') return text;
    if (tag === 'caption') return 'Table caption, ' + text;
    if (tag === 'blockquote') return 'Quote, ' + text;
    return text;
  }

  function buildTTS() {
    var focusables = [];
    var idx = -1;

    function refreshList() {
      focusables = Array.prototype.slice.call(document.querySelectorAll(TTS_SELECTOR))
        .filter(function (el) {
          if (el.offsetParent === null && el.tagName !== 'AREA') return false;
          if (el.disabled) return false;
          // Skip content elements that have no readable text/description at
          // all (an empty <li> spacer, an <img> with no alt handled above).
          if (TTS_INTERACTIVE.indexOf(el.tagName.toLowerCase()) === -1) {
            var d = describeElement(el);
            if (!d || !d.trim()) return false;
          }
          return true;
        });
    }

    function highlight(el) {
      document.querySelectorAll('.tts-highlight').forEach(function (n) { n.classList.remove('tts-highlight'); });
      if (el) {
        el.classList.add('tts-highlight');
        el.scrollIntoView({ block: 'center', behavior: window.__reduceMotion ? 'auto' : 'smooth' });
        if (typeof el.focus === 'function') el.focus({ preventScroll: true });
      }
    }

    document.addEventListener('keydown', function (e) {
      if (!window.__ttsNavEnabled) return;
      var tag = document.activeElement ? document.activeElement.tagName : '';
      var typingInField = (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') &&
        (e.key === 'ArrowLeft' || e.key === 'ArrowRight');
      if (typingInField) return; // let text-field caret movement work normally

      if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
        e.preventDefault();
        refreshList();
        idx = Math.min(focusables.length - 1, idx + 1);
        highlight(focusables[idx]);
        speak(describeElement(focusables[idx]));
      } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
        e.preventDefault();
        refreshList();
        idx = Math.max(0, idx - 1);
        highlight(focusables[idx]);
        speak(describeElement(focusables[idx]));
      } else if (e.key === 'Enter' && idx >= 0 && focusables[idx]) {
        if (document.activeElement !== focusables[idx] && typeof focusables[idx].click === 'function') {
          e.preventDefault();
          focusables[idx].__ttsSkip = true;
          focusables[idx].click();
        }
      }
    });

    // Click/tap-to-hear: reads any element aloud when TTS is on — every
    // heading, paragraph, list item, table cell, image, label, and control.
    // For links and submit buttons, the default action is delayed until the
    // announcement finishes speaking, so navigation doesn't cut it off.
    document.addEventListener('click', function (e) {
      if (!window.__ttsNavEnabled) return;
      var el = e.target.closest(TTS_SELECTOR);
      if (!el || TTS_SKIP_TAGS[el.tagName]) return;

      if (el.__ttsSkip) { el.__ttsSkip = false; return; }

      var text = describeElement(el);
      if (!text) return;

      var isNavLink = el.tagName === 'A' && !!el.getAttribute('href');
      var isSubmitBtn = (el.tagName === 'BUTTON' && (!el.type || el.type === 'submit')) ||
                         (el.tagName === 'INPUT' && el.type === 'submit');

      if (isNavLink || isSubmitBtn) {
        e.preventDefault();
        speak(text, function () {
          el.__ttsSkip = true;
          if (isNavLink) window.location.href = el.href;
          else el.click();
        });
      } else {
        speak(text);
        highlight(el);
      }
    }, true);

    // Focus-driven reading: Tab/Shift+Tab through normal interactive
    // elements also gets announced, not just the arrow-key browsing mode,
    // so screen-reader-less keyboard users still hear everything.
    document.addEventListener('focus', function (e) {
      if (!window.__ttsNavEnabled) return;
      var el = e.target;
      if (!el || el === document.body) return;
      if (!el.matches || !el.matches(TTS_INTERACTIVE)) return;
      if (el.__ttsSkip) return;
      speak(describeElement(el));
    }, true);
  }

  /* ============ Magnifier tool: minimap-style zoom ============ */
  // #magnifier-outer / #magnifier-inner (see header.php/footer.php) wrap
  // the header, page content, and footer. Zooming never resizes any
  // element — it scales that whole wrapper visually with a CSS
  // transform (like a touchpad pinch-zoom or an OS magnifier), then
  // repositions it so a chosen point stays centered. Because it's the
  // real wrapper being transformed (not a picture of it), every element
  // underneath — links, buttons, form fields — stays fully clickable
  // while zoomed in. The minimap is a scaled-down clone of the same
  // wrapper, stripped of interactivity so it can't be tabbed to or
  // double-register a click; dragging inside it picks the point to
  // center on. Both the minimap widget and the accessibility menu live
  // outside the wrapper, so neither is ever scaled themselves.
  function buildMagnifier() {
    var outer = document.getElementById('magnifier-outer');
    var inner = document.getElementById('magnifier-inner');
    var toggleBtn = document.getElementById('magnifier-toggle-btn');
    var widget = document.getElementById('magnifier-widget');
    var closeBtn = document.getElementById('magnifier-close-btn');
    var zoomInBtn = document.getElementById('magnifier-zoom-in');
    var zoomOutBtn = document.getElementById('magnifier-zoom-out');
    var zoomLabel = document.getElementById('magnifier-zoom-label');
    var resetBtn = document.getElementById('magnifier-reset-btn');
    var minimap = document.getElementById('magnifier-minimap');
    var thumbWrap = document.getElementById('magnifier-thumb-wrap');
    var rect = document.getElementById('magnifier-viewport-rect');
    if (!outer || !inner || !toggleBtn || !widget || !minimap) return;

    // Phones/small tablets already have a native pinch-to-zoom gesture, so
    // the magnifier/minimap is redundant there (and hidden via CSS at the
    // same 860px breakpoint used everywhere else for mobile layout). Don't
    // wire up drag/zoom state or the enable switch on top of that.
    if (window.matchMedia('(max-width: 860px)').matches) return;

    var ZOOM_MIN = 1, ZOOM_MAX = 3, ZOOM_STEP = 0.25;
    var zoom = 1;
    var active = false;             // true once zoom > 100% (wrapper is position:fixed/absolute)
    var naturalW = 0, naturalH = 0; // unscaled size of #magnifier-inner
    var focalX = 0, focalY = 0;     // natural-coordinate point the view is centered on
    var mmScale = 1, mmOffsetX = 0, mmOffsetY = 0; // minimap thumbnail fit/centering
    var thumbTimer = null;
    var dragging = false;
    // Elements with position:sticky (e.g. the dashboard/"Quick links"/
    // "My applications" side panels) that get kept visually anchored to
    // their on-screen spot instead of panning with the rest of the page —
    // see setupPinned()/applyPinnedTransforms() below for why.
    var pinned = [];
    var pinnedReady = false;
    // On-screen position of each sticky element captured the instant
    // before the magnifier activates (i.e. wherever it's actually sitting
    // on the real, unzoomed page right now — whether that's mid-flow or
    // already "stuck"). This is the exact spot setupPinned() will hold it
    // at once zoomed. Consumed by the first setupPinned() call after
    // activation; null the rest of the time.
    var restPinned = null;
    // The header is now inside #magnifier-outer/#magnifier-inner (see
    // header.php) so it zooms along with everything else. It uses
    // position:sticky (top:0) just like it always did, so
    // findStickyElements() below picks it up automatically and keeps
    // it pinned at the top of the view while panning, instead of it
    // scrolling away — the same treatment as the dashboard side panels.
    // #magnifier-outer therefore now covers the full viewport (no
    // reserved header strip above it) whenever the magnifier is active.
    //
    // Only the idle (not-yet-zoomed) helpers below still need to know
    // the header's height: at rest the header is still just an
    // ordinary sticky element reserving space at the top of the real,
    // natively-scrolling page, same as it always was.
    var headerEl = document.querySelector('.site-header');
    function headerH() { return headerEl ? headerEl.offsetHeight : 0; }

    function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }

    function applyTransform() {
      var vw = window.innerWidth, vh = window.innerHeight;
      var scaledW = naturalW * zoom, scaledH = naturalH * zoom;
      var left, top;
      if (scaledW <= vw) left = (vw - scaledW) / 2;
      else left = clamp(vw / 2 - focalX * zoom, vw - scaledW, 0);
      if (scaledH <= vh) top = (vh - scaledH) / 2;
      else top = clamp(vh / 2 - focalY * zoom, vh - scaledH, 0);
      inner.style.transform = 'scale(' + zoom + ')';
      inner.style.left = left + 'px';
      inner.style.top = top + 'px';
      updateRect(left, top, vw, vh);
      if (!pinnedReady) { setupPinned(left, top); pinnedReady = true; }
      applyPinnedTransforms(left, top);
    }

    /* ---- Keep sticky panels visually still while panning ----
       Panels like the dashboard/"Quick links"/"My applications" side
       panels (and the header itself, now that it's inside the wrapper
       too) use position:sticky, but sticky positioning is computed
       against the element's actual scroll container, not against
       #magnifier-inner — a transform on an ancestor in between doesn't
       change that. Since panning moves #magnifier-inner by changing its
       left/top, the browser reads that the same way it would read a
       real scroll of the page, and keeps recalculating each sticky
       element's own position on top of whatever this code does — the
       two fight, and the element visibly drifts/jumps instead of
       staying put.
       Rather than excluding these elements from zooming entirely, each
       one is (1) temporarily switched from position:sticky to a plain,
       neutralized position:relative the moment the magnifier turns on,
       which stops the browser from independently repositioning it, and
       (2) held, on whichever axis it actually anchors on (top/bottom —
       none of these use left/right, same as ordinary page scrolling,
       which only ever moves vertically), at the screen position it was
       at just before that switch (or last resized), with a
       counter-translate that grows in step with the zoom level. The
       other axis is left alone, so panning still moves it like any
       other content — otherwise, once zoomed content ran wider than
       the viewport (extra nav links, longer list entries) there'd be
       no way to pan sideways into it. Native position:sticky is
       restored when the magnifier turns back off, for ordinary page
       scrolling. Detection is by computed style, not a hardcoded list,
       so this also covers sticky elements on other pages automatically. */
    function findStickyElements() {
      var all = inner.querySelectorAll('*');
      var found = [];
      for (var i = 0; i < all.length; i++) {
        var el = all[i];
        if (el.offsetParent !== null && window.getComputedStyle(el).position === 'sticky') found.push(el);
      }
      return found;
    }

    // Snapshot where each sticky element is actually sitting on screen
    // right now, before anything about the page changes. Called at the
    // very start of activate(), while the page is still in its normal,
    // unzoomed state.
    function captureRestPositions() {
      restPinned = findStickyElements().map(function (el) {
        var r = el.getBoundingClientRect();
        return { el: el, x: r.left, y: r.top };
      });
    }

    function setupPinned(left, top) {
      var outerRect = outer.getBoundingClientRect();
      // First setup after activation: use the pre-zoom snapshot, so the
      // pin target is exactly where the element was already sitting.
      // Later re-setups (e.g. after a resize while still zoomed) have no
      // snapshot to fall back on, so they treat wherever the element
      // currently renders as the new target instead.
      var basis = restPinned || findStickyElements().map(function (el) {
        var r = el.getBoundingClientRect();
        return { el: el, x: r.left, y: r.top };
      });
      restPinned = null;
      pinned = basis.map(function (entry) {
        var el = entry.el;
        el.classList.add('magnifier-pinned');
        el.style.transform = '';
        // Every sticky element here anchors on top/bottom only (never
        // left/right) — same as ordinary page scrolling, which only ever
        // moves vertically. Read that off the still-live sticky computed
        // style before neutralizing it below, so only the axis it's
        // actually meant to resist gets frozen. Freezing both axes made
        // the pinned crop of these elements permanently fixed, so once
        // zoomed content ran wider than the viewport (extra nav links,
        // longer list items) there was no way to pan sideways into it —
        // leaving the vertical axis free of that restriction fixes that,
        // while it still won't drift away as you pan through the page.
        var cs = window.getComputedStyle(el);
        var stickyX = cs.left !== 'auto' || cs.right !== 'auto';
        var stickyY = cs.top !== 'auto' || cs.bottom !== 'auto';
        // Position:sticky is still live on this element and keeps
        // recalculating its position against its scroll container as
        // #magnifier-inner's pan offset changes — the browser reads that
        // pan the same way it would read a real scroll. That recalculation
        // fights with the counter-translate below (which assumes a plain,
        // predictable relationship between the ancestor's pan and this
        // element's position), and the two fighting is what made pinned
        // elements drift/jump instead of holding still while panning.
        // Freezing it as an ordinary in-flow element — position:relative
        // with the sticky offsets neutralized — removes that second,
        // competing repositioning so the counter-translate is the only
        // thing moving it, and can reliably hold it in place.
        el.style.position = 'relative';
        el.style.top = 'auto';
        el.style.left = 'auto';
        el.style.right = 'auto';
        el.style.bottom = 'auto';
        var r = el.getBoundingClientRect();
        return {
          el: el,
          stickyX: stickyX,
          stickyY: stickyY,
          // Position within the unscaled #magnifier-inner content —
          // stays constant across pans/zooms until a resize reflows it.
          localX: (r.left - outerRect.left - left) / zoom,
          localY: (r.top - outerRect.top - top) / zoom,
          // The on-screen spot (relative to #magnifier-outer) to hold
          // this element at, on whichever axis it's pinned on.
          pinX: entry.x - outerRect.left,
          pinY: entry.y - outerRect.top
        };
      });
      // TEMPORARY DIAGNOSTIC — see the note at the top of this file.
      // Tells you exactly which elements the magnifier believes are
      // sticky and is trying to pin. If this logs an empty array while
      // you're looking straight at a panel that visually stays put on
      // a normal scroll, the CSS on that element isn't computing to
      // position:sticky in this browser/viewport (e.g. a responsive
      // breakpoint switched it to static) and that's the real cause.
      if (window.console && console.log) {
        console.log('[accessibility.js] magnifier pinned ' + pinned.length + ' sticky element(s):',
          pinned.map(function (p) { return p.el.className || p.el.tagName; }));
      }
    }

    function applyPinnedTransforms(left, top) {
      pinned.forEach(function (p) {
        var curX = left + p.localX * zoom;
        var curY = top + p.localY * zoom;
        // Counter-translate by the difference, in the element's own
        // (pre-ancestor-scale) coordinate space, so the ancestor's
        // scale() still enlarges it — and, on whichever axis isn't
        // pinned, still pans it — but the pinned axis stays put.
        var dx = p.stickyX ? (p.pinX - curX) / zoom : 0;
        var dy = p.stickyY ? (p.pinY - curY) / zoom : 0;
        p.el.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
      });
    }

    function clearPinned() {
      pinned.forEach(function (p) {
        p.el.style.transform = '';
        // Restore native position:sticky for ordinary page scrolling.
        p.el.style.position = '';
        p.el.style.top = '';
        p.el.style.left = '';
        p.el.style.right = '';
        p.el.style.bottom = '';
        p.el.classList.remove('magnifier-pinned');
      });
      pinned = [];
      pinnedReady = false;
      restPinned = null;
    }

    function activate() {
      if (active) return;
      // Snapshot sticky elements' current on-screen spots before the page
      // changes in any way — see captureRestPositions()/setupPinned().
      captureRestPositions();
      var vw = window.innerWidth, vh = window.innerHeight;
      var startScrollX = window.scrollX, startScrollY = window.scrollY;
      active = true;
      root.classList.add('magnifier-zoomed');
      inner.style.width = vw + 'px';
      naturalW = vw;
      naturalH = inner.offsetHeight;
      focalX = startScrollX + vw / 2;
      focalY = startScrollY + vh / 2;
    }

    function deactivate() {
      if (!active) return;
      var vh = window.innerHeight;
      var landY = Math.max(0, focalY - vh / 2);
      active = false;
      root.classList.remove('magnifier-zoomed');
      inner.style.transform = '';
      inner.style.left = '';
      inner.style.top = '';
      inner.style.width = '';
      outer.style.top = '';
      clearPinned();
      window.scrollTo(0, landY);
    }

    function setZoom(newZoom) {
      newZoom = clamp(Math.round(newZoom * 100) / 100, ZOOM_MIN, ZOOM_MAX);
      if (newZoom <= ZOOM_MIN) {
        zoom = ZOOM_MIN;
        deactivate();
      } else {
        activate();
        zoom = newZoom;
        applyTransform();
      }
      updateZoomUI();
      refreshThumb();
    }

    function updateZoomUI() {
      if (zoomLabel) zoomLabel.textContent = Math.round(zoom * 100) + '%';
      if (zoomOutBtn) zoomOutBtn.disabled = zoom <= ZOOM_MIN;
      if (zoomInBtn) zoomInBtn.disabled = zoom >= ZOOM_MAX;
      toggleBtn.classList.toggle('active', zoom > ZOOM_MIN);
    }

    if (zoomInBtn) zoomInBtn.addEventListener('click', function () { setZoom(zoom + ZOOM_STEP); });
    if (zoomOutBtn) zoomOutBtn.addEventListener('click', function () { setZoom(zoom - ZOOM_STEP); });
    if (resetBtn) resetBtn.addEventListener('click', function () { setZoom(ZOOM_MIN); });

    /* ---- Widget open/close ---- */
    function openWidget() {
      widget.classList.add('open');
      toggleBtn.setAttribute('aria-expanded', 'true');
      refreshThumb();
      if (thumbTimer) clearInterval(thumbTimer);
      thumbTimer = setInterval(refreshThumb, 2000);
    }
    function closeWidget() {
      widget.classList.remove('open');
      toggleBtn.setAttribute('aria-expanded', 'false');
      if (thumbTimer) { clearInterval(thumbTimer); thumbTimer = null; }
    }
    toggleBtn.addEventListener('click', function () {
      if (widget.classList.contains('open')) closeWidget(); else openWidget();
    });
    if (closeBtn) closeBtn.addEventListener('click', closeWidget);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && widget.classList.contains('open')) closeWidget();
    });
    document.addEventListener('click', function (e) {
      if (!widget.classList.contains('open')) return;
      if (widget.contains(e.target) || e.target === toggleBtn || toggleBtn.contains(e.target)) return;
      closeWidget();
    });

    /* ---- Minimap: a live, scaled-down replica the user can drag ---- */
    function stripInteractivity(node) {
      var all = node.querySelectorAll('*');
      for (var i = 0; i < all.length; i++) {
        var el = all[i];
        el.removeAttribute('id');
        el.setAttribute('tabindex', '-1');
        if ('disabled' in el) el.disabled = true;
        if (el.tagName === 'A') el.removeAttribute('href');
      }
    }

    function refreshThumb() {
      if (!widget.classList.contains('open')) return;
      if (active) {
        naturalH = inner.offsetHeight;
      } else {
        var r = inner.getBoundingClientRect();
        naturalW = r.width;
        naturalH = r.height;
      }
      var boxW = minimap.clientWidth, boxH = minimap.clientHeight;
      var w = naturalW || 1, h = naturalH || 1;
      mmScale = Math.min(boxW / w, boxH / h);
      mmOffsetX = (boxW - w * mmScale) / 2;
      mmOffsetY = (boxH - h * mmScale) / 2;

      var clone = inner.cloneNode(true);
      clone.removeAttribute('id');
      clone.style.position = 'static';
      clone.style.transform = 'none';
      clone.style.left = '';
      clone.style.top = '';
      clone.style.width = w + 'px';
      stripInteractivity(clone);
      // The real pinned elements carry a translate() sized for the real
      // viewport's coordinate space; that value means something
      // different at the minimap's own (much smaller) scale, so strip
      // it from the clone rather than let it drag the thumbnail's copy
      // out of place.
      var clonedPins = clone.querySelectorAll('.magnifier-pinned');
      for (var pi = 0; pi < clonedPins.length; pi++) clonedPins[pi].style.transform = '';

      thumbWrap.innerHTML = '';
      thumbWrap.appendChild(clone);
      thumbWrap.style.width = w + 'px';
      thumbWrap.style.height = h + 'px';
      thumbWrap.style.transform = 'scale(' + mmScale + ')';
      thumbWrap.style.left = mmOffsetX + 'px';
      thumbWrap.style.top = mmOffsetY + 'px';

      if (active) {
        var leftPx = parseFloat(inner.style.left) || 0;
        var topPx = parseFloat(inner.style.top) || 0;
        updateRect(leftPx, topPx, window.innerWidth, window.innerHeight);
      } else {
        updateRectIdle();
      }
    }

    function updateRect(left, top, vw, vh) {
      if (!rect) return;
      var visX = -left / zoom, visY = -top / zoom;
      var visW = vw / zoom, visH = vh / zoom;
      rect.style.left = (mmOffsetX + visX * mmScale) + 'px';
      rect.style.top = (mmOffsetY + visY * mmScale) + 'px';
      rect.style.width = Math.max(4, visW * mmScale) + 'px';
      rect.style.height = Math.max(4, visH * mmScale) + 'px';
      rect.style.display = 'block';
    }

    function updateRectIdle() {
      if (!rect) return;
      var vw = window.innerWidth, vh = window.innerHeight - headerH(), sy = window.scrollY;
      var w = naturalW || 1;
      rect.style.left = mmOffsetX + 'px';
      rect.style.width = Math.max(4, Math.min(w, vw) * mmScale) + 'px';
      rect.style.top = (mmOffsetY + sy * mmScale) + 'px';
      rect.style.height = Math.max(4, vh * mmScale) + 'px';
      rect.style.display = 'block';
    }

    function panTo(clientX, clientY) {
      var mbox = minimap.getBoundingClientRect();
      var localX = clientX - mbox.left - mmOffsetX;
      var localY = clientY - mbox.top - mmOffsetY;
      var w = naturalW || 1, h = naturalH || 1;
      var nx = clamp(localX / mmScale, 0, w);
      var ny = clamp(localY / mmScale, 0, h);
      if (active) {
        focalX = nx; focalY = ny;
        applyTransform();
      } else {
        var vh = window.innerHeight - headerH();
        window.scrollTo({ top: Math.max(0, ny - vh / 2), behavior: window.__reduceMotion ? 'auto' : 'smooth' });
        setTimeout(updateRectIdle, window.__reduceMotion ? 0 : 260);
      }
    }

    minimap.addEventListener('pointerdown', function (e) {
      dragging = true;
      try { minimap.setPointerCapture(e.pointerId); } catch (err) {}
      panTo(e.clientX, e.clientY);
    });
    minimap.addEventListener('pointermove', function (e) {
      if (!dragging) return;
      panTo(e.clientX, e.clientY);
    });
    minimap.addEventListener('pointerup', function () { dragging = false; });
    minimap.addEventListener('pointercancel', function () { dragging = false; });

    window.addEventListener('scroll', function () {
      if (!active && widget.classList.contains('open')) updateRectIdle();
    }, { passive: true });

    window.addEventListener('resize', function () {
      if (active) {
        var ratioX = naturalW ? focalX / naturalW : 0.5;
        var ratioY = naturalH ? focalY / naturalH : 0.5;
        inner.style.width = window.innerWidth + 'px';
        naturalW = window.innerWidth;
        naturalH = inner.offsetHeight;
        focalX = ratioX * naturalW;
        focalY = ratioY * naturalH;
        // Layout may have reflowed at the new width, so re-anchor the
        // pinned sticky elements to wherever they land post-resize
        // rather than keeping stale coordinates from before it.
        pinnedReady = false;
        applyTransform();
      }
      if (widget.classList.contains('open')) refreshThumb();
    });

    updateZoomUI();

    /* ---- Enable/disable from the Accessibility menu ---- */
    function setEnabled(on) {
      if (!on) {
        setZoom(ZOOM_MIN); // reset & deactivate if currently zoomed
        closeWidget();
      }
      toggleBtn.style.display = on ? '' : 'none';
    }
    setEnabled(!!loadSetting('magnifierEnabled', false));
    wireSwitch('magnifier-enable-switch', function (checked) {
      saveSetting('magnifierEnabled', checked);
      setEnabled(checked);
    }, !!loadSetting('magnifierEnabled', false));
  }

})();
