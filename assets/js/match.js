(function () {
  var root = document.getElementById('endorse');
  var filter = document.getElementById('pm-q');

  // ---- Pending match: filter by name (client side) ----
  if (filter) {
    var people = [].slice.call(document.querySelectorAll('.pm-person')), none = document.getElementById('pm-none');
    filter.addEventListener('input', function () {
      var q = filter.value.trim().toLowerCase(), shown = 0;
      people.forEach(function (p) { var on = !q || p.getAttribute('data-name').indexOf(q) !== -1; p.hidden = !on; if (on) shown++; });
      if (none) none.hidden = shown > 0;
    });
  }
  if (!root) return;

  var endpoint = root.getAttribute('data-endpoint'), mapsKey = root.getAttribute('data-maps-key');
  var search = document.getElementById('js_search'), list = document.getElementById('js_list');
  var idInput = document.getElementById('js_id'), chosen = document.getElementById('js_chosen'), chosenText = document.getElementById('js_chosen_text');
  var change = document.getElementById('js_change'), sel = document.getElementById('job_id'), hint = document.getElementById('job_hint');
  var fit = document.getElementById('fit'), btn = document.getElementById('endorse_btn');
  var items = [], active = -1, timer = null, seq = 0, data = null, byId = {};

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  // ---------------- 1. job seeker search (combobox) ----------------
  function closeList() { list.hidden = true; search.setAttribute('aria-expanded', 'false'); search.removeAttribute('aria-activedescendant'); active = -1; }
  function setActive(i) {
    var nodes = list.querySelectorAll('[role=option]');
    [].forEach.call(nodes, function (n, k) { n.classList.toggle('is-active', k === i); n.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    active = i;
    if (i >= 0 && nodes[i]) { search.setAttribute('aria-activedescendant', nodes[i].id); nodes[i].scrollIntoView({ block: 'nearest' }); } else search.removeAttribute('aria-activedescendant');
  }
  function renderList(rows) {
    items = rows; list.textContent = ''; active = -1;
    if (!rows.length) { var li = el('li', 'combo-empty', 'No job seeker with that name.'); li.setAttribute('role', 'presentation'); list.appendChild(li); }
    rows.forEach(function (r, i) {
      var ok = r.status === 'standby';
      var li = el('li', 'combo-opt' + (ok ? '' : ' is-disabled')); li.id = 'js_opt_' + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
      if (!ok) li.setAttribute('aria-disabled', 'true');
      var main = el('span', 'combo-main'); main.appendChild(el('strong', null, r.name)); main.appendChild(el('span', 'muted', r.disability + ' \u00b7 prefers ' + r.prefers));
      li.appendChild(main);
      li.appendChild(el('span', 'badge ' + (ok ? 'badge-info' : 'badge-warning'), r.status_label + (ok ? '' : ' (not available)')));
      li.addEventListener('mousedown', function (e) { e.preventDefault(); if (ok) pick(r); });
      list.appendChild(li);
    });
    list.hidden = false; search.setAttribute('aria-expanded', 'true');
  }
  function runSearch() {
    var my = ++seq, q = search.value.trim();
    fetch(endpoint + '?ajax=seekers&q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (rows) { if (my === seq) renderList(rows); })
      .catch(function () { if (my !== seq) return; list.textContent = ''; var li = el('li', 'combo-empty', 'Could not search. Reload the page and log in again if needed.'); list.appendChild(li); list.hidden = false; });
  }
  search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(runSearch, 180); });
  search.addEventListener('focus', function () { if (!idInput.value) runSearch(); });
  search.addEventListener('blur', function () { setTimeout(closeList, 120); });
  search.addEventListener('keydown', function (e) {
    var n = items.length;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) runSearch(); else setActive(Math.min(active + 1, n - 1)); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(active - 1, 0)); }
    else if (e.key === 'Enter') { if (!list.hidden && active >= 0) { e.preventDefault(); if (items[active].status === 'standby') pick(items[active]); } else if (!list.hidden) e.preventDefault(); }
    else if (e.key === 'Escape') closeList();
  });

  function clearSeeker() {
    idInput.value = ''; data = null; byId = {}; fit.hidden = true; fit.textContent = '';
    chosen.hidden = true; search.closest('.search-field').hidden = false; search.value = '';
    sel.textContent = ''; var o = el('option', null, 'Search for a job seeker first'); o.value = ''; sel.appendChild(o); sel.disabled = true; btn.disabled = true;
    hint.textContent = 'Jobs that fit the person are listed first under their name, followed by every other open job.';
  }
  change.addEventListener('click', function () { clearSeeker(); search.focus(); });

  function pick(r) {
    closeList(); idInput.value = r.id;
    chosenText.textContent = r.name + ' \u00b7 ' + r.disability; chosen.hidden = false; search.closest('.search-field').hidden = true;
    sel.disabled = true; sel.textContent = ''; var o = el('option', null, 'Loading jobs\u2026'); o.value = ''; sel.appendChild(o);
    loadJobs(r.id);
  }

  // ---------------- 2. jobs dropdown: Recommended first, then everything else ----------------
  function optText(j) {
    var t = j.title + ' \u2014 ' + j.company + ' \u00b7 ' + j.score + '%';
    if (j.tried) t += ' (already endorsed)'; else if (!j.disability_ok) t += ' (disability type not listed)';
    return t;
  }
  function loadJobs(id) {
    var my = ++seq;
    fetch(endpoint + '?ajax=jobs&js=' + id, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) {
        if (my !== seq || String(id) !== idInput.value) return;
        if (d.error) throw new Error(d.error);
        data = d; byId = {};
        var first = d.seeker.name.split(' ')[0];
        sel.textContent = '';
        var ph = el('option', null, 'Choose a job\u2026'); ph.value = ''; sel.appendChild(ph);

        var g1 = document.createElement('optgroup'); g1.label = 'Recommended for ' + d.seeker.name;
        if (d.recommended.length) d.recommended.forEach(function (j) { byId[j.id] = j; var o = el('option', null, optText(j)); o.value = j.id; g1.appendChild(o); });
        else { var none = el('option', null, 'No recommended job yet'); none.disabled = true; g1.appendChild(none); }
        sel.appendChild(g1);

        var g2 = document.createElement('optgroup'); g2.label = 'Other open jobs';
        if (d.others.length) d.others.forEach(function (j) { byId[j.id] = j; var o = el('option', null, optText(j)); o.value = j.id; if (j.tried) o.disabled = true; g2.appendChild(o); });
        else { var none2 = el('option', null, 'No other open jobs'); none2.disabled = true; g2.appendChild(none2); }
        sel.appendChild(g2);

        sel.disabled = d.seeker.status !== 'standby';
        hint.textContent = d.seeker.status !== 'standby' ? first + ' is not on Standby, so cannot be endorsed right now.'
          : d.recommended.length ? d.recommended.length + ' recommended job' + (d.recommended.length === 1 ? '' : 's') + ' for ' + first + '. Pick one, or choose from the other open jobs.'
          : 'No open job reaches the recommended fit for ' + first + ' yet, but you can still pick any open job below.';
        if (d.recommended.length && !sel.disabled) { sel.value = d.recommended[0].id; showFit(); }
      })
      .catch(function () { if (my !== seq) return; sel.textContent = ''; var o = el('option', null, 'Could not load jobs'); o.value = ''; sel.appendChild(o); hint.textContent = 'Could not load jobs. Reload the page and try again.'; });
  }

  // ---------------- fit preview ----------------
  function showFit() {
    var j = byId[sel.value]; fit.textContent = '';
    if (!j || !data) { fit.hidden = true; btn.disabled = true; return; }
    fit.hidden = false;
    var head = el('div', 'fit-head');
    head.appendChild(el('span', 'fit fit-' + j.level, j.score + '%'));
    var ht = el('div'); ht.appendChild(el('strong', null, j.level_label + ' for ' + data.seeker.name.split(' ')[0]));
    var sub = el('div', 'muted', j.title + ' at ' + j.company + (j.location ? ' \u00b7 ' + j.location : '')); ht.appendChild(sub); head.appendChild(ht); fit.appendChild(head);
    var chips = el('div', 'chips'); j.chips.forEach(function (c) { var s = el('span', 'chip chip-' + c[1], c[0]); s.title = c[2]; chips.appendChild(s); }); fit.appendChild(chips);

    var gaps = j.gaps.skills.concat(j.gaps.certs);
    if (gaps.length) { var g = el('p', 'fit-gaps'); g.appendChild(el('strong', null, 'Not yet covered: ')); g.appendChild(document.createTextNode(gaps.join('; ') + '. You are still free to endorse, but think about whether you can vouch for them.')); fit.appendChild(g); }
    else if (j.criteria > 1) fit.appendChild(el('p', 'fit-ok', 'Meets everything this job asks for.'));
    else fit.appendChild(el('p', 'muted', 'This job lists no specific skills or certificates, so the score rests on category and location only.'));

    var warn = null;
    if (!j.disability_ok) {
      warn = el('label', 'checkbox-row fit-warn'); var cb = document.createElement('input'); cb.type = 'checkbox'; cb.name = 'override'; cb.value = '1';
      warn.appendChild(cb); warn.appendChild(document.createTextNode(' This job does not list ' + data.seeker.disability + ' among the disability types it accepts. I have checked with the company.'));
      cb.addEventListener('change', function () { btn.disabled = !cb.checked; });
      fit.appendChild(warn);
    }
    btn.disabled = !j.disability_ok || j.tried;

    // Google Maps: route from the job seeker's pinned home to the workplace
    var a = data.seeker.geo, b = j.job_geo;
    if (a && b) {
      var links = el('p'); var link = document.createElement('a'); link.target = '_blank'; link.rel = 'noopener';
      link.href = 'https://www.google.com/maps/dir/?api=1&origin=' + a[0] + ',' + a[1] + '&destination=' + b[0] + ',' + b[1];
      link.innerHTML = '<i class="fa-solid fa-route" aria-hidden="true"></i> '; link.appendChild(document.createTextNode('Open the route in Google Maps' + (j.km ? ' (' + j.km + ' straight-line)' : ''))); links.appendChild(link); fit.appendChild(links);
    }
    if ((a || b) && mapsKey) {
      var f = document.createElement('iframe'); f.className = 'fit-map'; f.loading = 'lazy'; f.referrerPolicy = 'no-referrer-when-downgrade'; f.title = 'Map of the route to the workplace';
      f.src = a && b ? 'https://www.google.com/maps/embed/v1/directions?key=' + encodeURIComponent(mapsKey) + '&origin=' + a[0] + ',' + a[1] + '&destination=' + b[0] + ',' + b[1] + '&mode=driving'
                     : 'https://www.google.com/maps/embed/v1/place?key=' + encodeURIComponent(mapsKey) + '&q=' + (b || a)[0] + ',' + (b || a)[1] + '&zoom=15';
      fit.appendChild(f);
    } else if (!a && b) fit.appendChild(el('p', 'muted', 'No home pin saved for this job seeker, so no route is shown. Add one on their profile to enable distance matching.'));
  }
  sel.addEventListener('change', showFit);

  document.getElementById('endorse-form').addEventListener('submit', function (e) { if (!idInput.value || !sel.value || btn.disabled) e.preventDefault(); });

  var pre = parseInt(root.getAttribute('data-preselect'), 10);
  if (pre) {
    fetch(endpoint + '?ajax=jobs&js=' + pre, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.seeker) pick({ id: d.seeker.id, name: d.seeker.name, disability: d.seeker.disability });
    }).catch(function () {});
  }
})();
