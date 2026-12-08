/* GH-SCHOOL360 — progressive enhancement only; every page works without JavaScript. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  var root = document.documentElement;
  var store = function (k, v) { try { if (v) localStorage.setItem(k, v); else localStorage.removeItem(k); } catch (e) {} };
  var read = function (k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } };

  /* ---------- appearance: brightness + colour skin (the specification's Theme) ---------- */
  var applyTheme = function () {
    var m = read('gh360_theme', read('ghs_theme', 'light')), s = read('gh360_skin', ''), dark = false;
    try { dark = window.matchMedia('(prefers-color-scheme: dark)').matches; } catch (e) {}
    root.dataset.theme = m === 'auto' ? (dark ? 'dark' : 'light') : (m === 'dark' ? 'dark' : 'light');
    if (s) root.dataset.skin = s; else delete root.dataset.skin;
    $$('[data-thm]').forEach(function (b) { b.classList.toggle('on', b.dataset.thm === (m === 'dark' || m === 'auto' ? m : 'light')); });
    $$('[data-ths]').forEach(function (b) { b.classList.toggle('on', b.dataset.ths === s); });
    var h = $('#thHint'); if (h) { h.hidden = m !== 'auto'; h.textContent = 'Following this device — currently ' + (dark ? 'dark' : 'light') + '.'; }
  };
  var menus = [['#termBtn', '#termMenu'], ['#userBtn', '#userMenu']];
  var closeMenus = function () { menus.forEach(function (m) { var b = $(m[0]), x = $(m[1]); if (x) x.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }); };
  var modal = $('#modal');
  var openModal = function () { if (!modal) return; applyTheme(); modal.classList.add('on'); var d = $('[data-close]', modal); if (d) d.focus(); };
  var closeModal = function () { if (modal) modal.classList.remove('on'); };
  $$('[data-appearance]').forEach(function (b) { b.addEventListener('click', function (e) { e.stopPropagation(); closeMenus(); openModal(); }); });
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeModal); });
  if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
  $$('[data-thm]').forEach(function (b) { b.addEventListener('click', function () { store('gh360_theme', b.dataset.thm === 'light' ? '' : b.dataset.thm); store('ghs_theme', ''); applyTheme(); }); });
  $$('[data-ths]').forEach(function (b) { b.addEventListener('click', function () { store('gh360_skin', b.dataset.ths); applyTheme(); }); });
  $$('[data-th-reset]').forEach(function (b) { b.addEventListener('click', function () { store('gh360_theme', ''); store('gh360_skin', ''); store('ghs_theme', ''); applyTheme(); }); });
  // older pages: a single light/dark switch
  $$('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { store('gh360_theme', root.dataset.theme === 'dark' ? '' : 'dark'); applyTheme(); });
  });
  applyTheme();

  /* ---------- header menus (term, account) ---------- */
  menus.forEach(function (m) {
    var b = $(m[0]), x = $(m[1]); if (!b || !x) return;
    b.addEventListener('click', function (e) { e.stopPropagation(); var was = !x.hidden; closeMenus(); if (!was) { x.hidden = false; b.setAttribute('aria-expanded', 'true'); } });
    x.addEventListener('click', function (e) { e.stopPropagation(); });
  });

  /* ---------- sidebar drawer on small screens ---------- */
  var side = $('#side'), menuBtn = $('#menuBtn');
  var drawer = function (on) { if (!side) return; side.classList.toggle('open', on); if (menuBtn) menuBtn.setAttribute('aria-expanded', on ? 'true' : 'false'); };
  if (menuBtn) menuBtn.addEventListener('click', function (e) { e.stopPropagation(); drawer(!side.classList.contains('open')); });
  var sx = $('#sideX'); if (sx) sx.addEventListener('click', function (e) { e.stopPropagation(); drawer(false); });
  document.addEventListener('click', function (e) {
    closeMenus();
    if (side && side.classList.contains('open') && !side.contains(e.target)) drawer(false);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenus(); closeModal(); drawer(false); } });

  // other collapsible menus (website navigation)
  $$('[data-toggle]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var t = $(b.getAttribute('data-toggle')); if (!t) return;
      var open = t.classList.toggle('open'); b.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  /* ---------- LCD clock ---------- */
  var clk = $('#clkT'), clkD = $('#clkD');
  if (clk) {
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var tick = function () {
      var d = new Date();
      clk.innerHTML = pad(d.getHours()) + '<i>:</i>' + pad(d.getMinutes()) + '<i>:</i>' + pad(d.getSeconds());
      if (clkD) clkD.textContent = d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    };
    tick(); setInterval(tick, 1000);
  }

  /* ---------- the school name always shows in full, on one line: shrink it to the space ---------- */
  var fitTitle = function () {
    var n = $('#top .school3d'); if (!n) return;
    var size = 34;
    n.style.fontSize = size + 'px';
    while (size > 11 && n.scrollWidth > n.clientWidth + 1) { size -= 1; n.style.fontSize = size + 'px'; }
  };
  fitTitle(); window.addEventListener('resize', fitTitle);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitTitle);
  // keep the frozen header's height available to sticky rows
  var topBar = $('#top'); if (topBar) root.style.setProperty('--stick', Math.round(topBar.getBoundingClientRect().height) + 'px');

  // confirmations for irreversible actions
  document.addEventListener('submit', function (e) {
    var f = e.target, m = f.getAttribute('data-confirm');
    if (m && !window.confirm(m)) { e.preventDefault(); return; }
    var btn = f.querySelector('button[type=submit],button:not([type])');
    if (btn && !f.hasAttribute('data-keep')) { setTimeout(function () { btn.disabled = true; }, 0); }
  });

  // selects that submit their form on change (filters)
  // delegated, so selects a table toolbar copies in from a <template> submit too
  document.addEventListener('change', function (e) { var el = e.target; if (el.matches && el.matches('[data-autosubmit]') && el.form) el.form.submit(); });
  // stat cylinders: each card's liquid level is its figure relative to the largest figure in the same row (as GH-Starlink 360)
  document.querySelectorAll('.kgrid').forEach(function (row) { var cards = row.querySelectorAll('.kpi'); if (!cards.length) return; var num = function (c) { var v = c.querySelector('.v'); var t = v ? v.textContent.replace(/GH₵/g, '').replace(/,/g, '') : ''; var m = t.match(/-?\d+(\.\d+)?/); return m ? parseFloat(m[0]) : 0; }; var vals = Array.prototype.map.call(cards, num), max = Math.max.apply(null, vals.concat([0])); Array.prototype.forEach.call(cards, function (c, i) { var f = max > 0 && vals[i] > 0 ? Math.max(4, Math.round(vals[i] * 100 / max)) : 0; c.style.setProperty('--fill', f); if (!f) c.classList.add('is-empty'); if (!c.title && f) c.title = 'Filled ' + f + '% — relative to the largest figure in this row'; }); });
  // a select whose options carry data-alert shows the chosen option's alert (e.g. allergies) in its target box
  document.addEventListener('change', function (e) { var el = e.target; if (!el.matches || !el.matches('select[data-alert-target]')) return; var box = (el.form || document).querySelector(el.getAttribute('data-alert-target')); if (!box) return; var o = el.options[el.selectedIndex], t = o ? o.getAttribute('data-alert') || '' : ''; box.textContent = t; box.hidden = !t; });
  // a date picked by hand turns the window preset into "Custom range"
  $$('[data-custom]').forEach(function (el) { el.addEventListener('change', function () { var s = document.getElementById(el.getAttribute('data-custom')); if (s) s.value = 'custom'; el.form.submit(); }); });

  // sign-in screen: demo role buttons fill the form and sign in
  $$('[data-demo-u]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = $('#lf'); if (!f) return;
      $('#username').value = b.dataset.demoU; $('#password').value = b.dataset.demoP; f.submit();
    });
  });

  /* ---------- data tables, as the specification draws them: a # column numbering the rows,
     and the record count under the table ("Showing all N records" / "31–60 of 270") ---------- */
  $$('#view .card.flush table.t, #view .tablewrap table.t').forEach(function (tb) {
    if (tb.classList.contains('nonum') || tb.dataset.numbered) return;
    var head = tb.tHead && tb.tHead.rows[0]; if (!head || !tb.tBodies[0]) return;
    var h0 = (head.cells[0] && head.cells[0].textContent || '').trim();
    var ownNum = h0 === '#' || /^no\.?$/i.test(h0);   // the page numbers its own rows: keep them, still count
    var body = Array.prototype.slice.call(tb.tBodies[0].rows);
    var data = body.filter(function (r) { return !(r.cells.length === 1 && r.cells[0].colSpan > 1); });
    if (!data.length && !ownNum) { body.forEach(function (r) { r.cells[0].colSpan += 1; }); }
    var wrap = tb.closest('.tablewrap') || tb;
    var card = tb.closest('.card');
    var pager = card && card.nextElementSibling && card.nextElementSibling.matches('.pager') ? card.nextElementSibling : null;
    var off = pager ? (+pager.dataset.offset || 0) : 0;
    tb.dataset.numbered = '1';
    if (!ownNum) {
    var th = document.createElement('th'); th.className = 'numc'; th.scope = 'col'; th.textContent = '#'; head.insertBefore(th, head.cells[0]);
    Array.prototype.slice.call(tb.tHead.rows, 1).forEach(function (r) { r.insertBefore(document.createElement('th'), r.cells[0]); });
    var i = 0;
    body.forEach(function (r) {
      if (data.indexOf(r) < 0) { if (data.length) r.cells[0].colSpan += 1; return; }
      var td = document.createElement('td'); td.className = 'numc'; td.textContent = off + (++i); r.insertBefore(td, r.cells[0]);
    });
    Array.prototype.slice.call(tb.tFoot ? tb.tFoot.rows : []).forEach(function (r) { r.insertBefore(document.createElement('td'), r.cells[0]); });
    }
    /* the spec's pager line: "Showing all N records", or "1–500 of 782" with ‹ Prev / Next › when the server pages */
    var total = pager && pager.dataset.total ? +pager.dataset.total : data.length;
    var c = document.createElement('div'); c.className = 'pager tcount';
    var s = document.createElement('span'); c.appendChild(s);
    if (!data.length) s.textContent = '0 records';
    else if (total > data.length) {
      s.textContent = (off + 1) + '–' + (off + data.length) + ' of ' + total.toLocaleString('en-GB');
      [['‹ Prev', pager.dataset.prev], ['Next ›', pager.dataset.next]].forEach(function (b) {
        var el = document.createElement(b[1] ? 'a' : 'button'); el.className = 'btn sm'; el.textContent = b[0];
        if (b[1]) el.href = b[1]; else { el.type = 'button'; el.disabled = true; }
        c.appendChild(el);
      });
      pager.hidden = true;
    } else s.textContent = 'Showing all ' + data.length + ' record' + (data.length === 1 ? '' : 's');
    wrap.parentNode.insertBefore(c, wrap.nextSibling);
  });

  // print buttons
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  // print just the card this button sits in (the month calendar), titled with the page heading
  $$('[data-print-card]').forEach(function (b) {
    b.addEventListener('click', function () {
      var card = b.closest('.card'); if (!card) return;
      var h = document.querySelector('#view h1'), t = card.querySelector('.rowttl');
      card.classList.add('print-target'); card.setAttribute('data-ptitle', (h ? h.textContent.trim() : '') + (t ? ' — ' + t.textContent.trim() : ''));
      document.body.classList.add('printing-table');
      var done = function () { document.body.classList.remove('printing-table'); card.classList.remove('print-target'); window.removeEventListener('afterprint', done); };
      window.addEventListener('afterprint', done);
      window.print();
      setTimeout(done, 1500);
    });
  });

  // attendance: mark everyone present
  $$('[data-mark-all]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-mark-all');
      // only pupils not yet marked, as in the specification (a mark already given is kept)
      $$('.att-btns').forEach(function (g) { if (g.querySelector('input:checked')) return; var r = g.querySelector('input[value="' + v + '"]'); if (r && !r.disabled) r.checked = true; });
      tally();
    });
  });
  /* the register's tally chips, as the specification draws them: P n · A n · L n · E n · ○ n unmarked / ✔ all marked */
  function tally() {
    var box = $('#rgCount'); if (!box) return;
    var c = { P: 0, A: 0, L: 0, E: 0 }, groups = $$('.att-btns'), left = 0;
    groups.forEach(function (g) { var r = g.querySelector('input:checked'); if (r) c[r.value]++; else left++; });
    var h = ['P', 'A', 'L', 'E'].map(function (k) { return '<span class="t ' + k + (c[k] ? '' : ' nil') + '"><i>' + k + '</i>' + c[k] + '</span>'; }).join('');
    h += left ? '<span class="t U" title="' + left + ' still unmarked"><i>○</i>' + left + '<span> unmarked</span></span>' : '<span class="t U done" title="Every pupil marked"><i>✔</i><span>all marked</span></span>';
    box.innerHTML = h;
  }
  $$('.att-btns input').forEach(function (r) { r.addEventListener('change', tally); }); tally();

  // mark sheet: live weighted totals
  var ms = $('[data-marksheet]');
  if (ms) {
    var caMax = +ms.dataset.caMax, caW = +ms.dataset.caW, exMax = +ms.dataset.exMax, exW = +ms.dataset.exW;
    var calc = function (tr) {
      var ca = tr.querySelector('[data-ca]'), ex = tr.querySelector('[data-ex]'), out = tr.querySelector('[data-total]');
      if (!ca || !ex || !out) return;
      var a = parseFloat(ca.value), b = parseFloat(ex.value);
      ca.setAttribute('aria-invalid', ca.value !== '' && (a < 0 || a > caMax) ? 'true' : 'false');
      ex.setAttribute('aria-invalid', ex.value !== '' && (b < 0 || b > exMax) ? 'true' : 'false');
      out.textContent = (isNaN(a) || isNaN(b)) ? '—' : (a / caMax * caW + b / exMax * exW).toFixed(1);
    };
    $$('tr', ms).forEach(function (tr) { calc(tr); $$('input', tr).forEach(function (i) { i.addEventListener('input', function () { calc(tr); }); }); });
  }

  // pupil picker (type-ahead into a <select> or datalist-backed input)
  $$('[data-pupil-search]').forEach(function (inp) {
    var target = $(inp.getAttribute('data-pupil-search')), timer;
    inp.addEventListener('input', function () {
      clearTimeout(timer);
      if (inp.value.length < 2) return;
      timer = setTimeout(function () {
        fetch(inp.getAttribute('data-src') + '?q=' + encodeURIComponent(inp.value), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (list) {
            target.innerHTML = '';
            list.forEach(function (p) { var o = document.createElement('option'); o.value = p.id; o.textContent = p.label; target.appendChild(o); });
            if (list.length) target.dispatchEvent(new Event('change'));
          }).catch(function () {});
      }, 250);
    });
  });

  // auto-dismiss success flashes
  $$('.alert-ok[data-auto]').forEach(function (a) { setTimeout(function () { a.style.display = 'none'; }, 6000); });
})();

(function () {
  'use strict';
  // type-to-filter for long <select> lists (pupil pickers)
  Array.prototype.forEach.call(document.querySelectorAll('[data-filter-select]'), function (inp) {
    var sel = document.querySelector(inp.getAttribute('data-filter-select')); if (!sel) return;
    inp.hidden = false;
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase(), first = null;
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value) return;
        var hit = o.textContent.toLowerCase().indexOf(q) !== -1; o.hidden = !hit;
        if (hit && !first) first = o;
      });
      if (first && q.length > 1) sel.value = first.value;
    });
  });
  // "select all" checkbox for a named group
  Array.prototype.forEach.call(document.querySelectorAll('[data-check-all]'), function (c) {
    c.addEventListener('change', function () {
      Array.prototype.forEach.call(document.querySelectorAll('input[type=checkbox][name="' + c.getAttribute('data-check-all') + '"]'), function (x) { x.checked = c.checked; });
    });
  });
})();

/* ---------- edit dialogs: [data-dlg="id"] opens, [data-dlg-close] / backdrop / Esc closes ---------- */
(function () {
  var last = null;
  var close = function (d) {
    if (!d) return; d.hidden = true; document.body.classList.remove('dlg-open'); if (last) last.focus();
    // a dialog opened from the address (?house=3) drops that part on close, so a reload does not reopen it
    var strip = d.getAttribute('data-strip');
    if (strip && window.history.replaceState) {
      var u = new URL(location.href); strip.split(',').forEach(function (k) { u.searchParams.delete(k.trim()); });
      history.replaceState(null, '', u.pathname + u.search + u.hash);
    }
  };
  var open = function (d, btn) {
    if (!d) return; last = btn || null; d.hidden = false; document.body.classList.add('dlg-open');
    var f = d.querySelector('.mb input:not([type=hidden]):not([disabled]), .mb select, .mb textarea'); if (f) f.focus();
  };
  Array.prototype.forEach.call(document.querySelectorAll('[data-dlg]'), function (b) {
    b.addEventListener('click', function (e) { if (b.tagName === 'TR' && e.target.closest('input, a, button, select, label')) return; open(document.getElementById(b.getAttribute('data-dlg')), b); });
  });
  Array.prototype.forEach.call(document.querySelectorAll('.dlg'), function (d) {
    d.addEventListener('click', function (e) { if (e.target === d || e.target.closest('[data-dlg-close]')) close(d); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var d = document.querySelector('.dlg:not([hidden])'); if (d) close(d);
  });
  // ?edit=<id> reopens a dialog (e.g. after a validation error)
  var m = /[?&]edit=([\w-]+)/.exec(location.search);
  if (m) open(document.getElementById('dlg-' + m[1]));
  else { var auto = document.querySelector('.dlg[data-open]'); if (auto) open(auto); }

  // "Print list" inside a dialog prints only that dialog's box
  Array.prototype.forEach.call(document.querySelectorAll('[data-print-dlg]'), function (b) {
    b.addEventListener('click', function () {
      var box = b.closest('.box'); if (!box) return;
      var t = box.querySelector('.mh b');
      box.classList.add('print-target'); box.setAttribute('data-ptitle', t ? t.textContent.trim() : '');
      document.body.classList.add('printing-table');
      var done = function () { document.body.classList.remove('printing-table'); box.classList.remove('print-target'); window.removeEventListener('afterprint', done); };
      window.addEventListener('afterprint', done);
      window.print();
      setTimeout(done, 1500);
    });
  });
})();

/* ---------- [data-filter="css selector"]: a search box that hides the matching cards that do not contain the text ---------- */
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('input[data-filter]'), function (q) {
    var items = document.querySelectorAll(q.getAttribute('data-filter'));
    var none = q.closest('.card') && q.closest('.card').querySelector('#clNone, [data-filter-none]');
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    q.addEventListener('input', function () {
      var v = q.value.trim().toLowerCase(), n = 0;
      Array.prototype.forEach.call(items, function (el) { var hit = !v || el.textContent.toLowerCase().indexOf(v) >= 0; el.hidden = !hit; if (hit) n++; });
      if (none) none.hidden = n > 0 || !items.length;
    });
  });
})();

/* Section headings that carry controls (a spacer and buttons): only their label becomes the wine pill,
   the controls sit at the right — the specification's UI.pillHead. Pure-text headings are pilled by CSS. */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('#view .card h3'), function (h) {
    if (h.dataset.pilled || h.classList.contains('plain')) return;
    h.dataset.pilled = '1';
    var stop = h.querySelector('.sp, button, .btn, a.btn');
    if (!stop) return;
    while (stop && stop.parentNode !== h) stop = stop.parentNode;
    if (!stop || stop === h.firstChild) return;
    var span = document.createElement('span'); span.className = 'h3pill';
    while (h.firstChild && h.firstChild !== stop) span.appendChild(h.firstChild);
    h.insertBefore(span, stop);
    h.classList.add('plain');
  });
})();

/* Rows that open a page (tr[data-href]) and buttons that print one section (data-print-node="id"). */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var tr = e.target.closest && e.target.closest('tr[data-href]');
    if (tr && !e.target.closest('input, a, button, select, label, textarea')) { location.href = tr.getAttribute('data-href'); return; }
    var b = e.target.closest && e.target.closest('[data-print-node]');
    if (!b) return;
    var node = document.getElementById(b.getAttribute('data-print-node')); if (!node) return;
    var t = node.querySelector('h2, h3');
    node.classList.add('print-target'); node.setAttribute('data-ptitle', '');
    document.body.classList.add('printing-table');
    var done = function () { document.body.classList.remove('printing-table'); node.classList.remove('print-target'); window.removeEventListener('afterprint', done); };
    window.addEventListener('afterprint', done);
    window.print();
    setTimeout(done, 1500);
  });
})();

/* Dashboard masonry: boxes keep their order of importance; each goes into the column that is shortest so far,
   and the last box of each column grows to the floor, so no gaps open between boxes. Two columns at every screen width. */
(function () {
  var box = document.querySelector('[data-masonry]');
  if (!box) return;
  var items = Array.prototype.slice.call(box.children), cols = 0;
  function want() { return 2; } // the large-screen arrangement at every width, phones included
  function lay(force) {
    var n = want();
    if (n === cols && !force) return;
    cols = n;
    box.innerHTML = '';
    if (n === 1) { box.classList.remove('mz'); items.forEach(function (it) { box.appendChild(it); }); return; }
    box.classList.add('mz', 'mzb');
    var cs = [];
    for (var i = 0; i < n; i++) { var c = document.createElement('div'); c.className = 'mzc'; box.appendChild(c); cs.push(c); }
    items.forEach(function (it) {
      var lo = cs[0];
      cs.forEach(function (c) { if (c.offsetHeight < lo.offsetHeight) lo = c; });
      lo.appendChild(it);
    });
    box.classList.remove('mzb');
  }
  lay(true);
  window.addEventListener('load', function () { lay(true); });
  var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(function () { lay(false); }, 150); });
})();
/* Cashier closing: the note preview beside the till fills in while the cashier types — the note itself,
   the cash counted and the variance against the expected cash. */
(function () {
  var box = document.querySelector('[data-till-preview]');
  if (!box) return;
  var cnt = document.getElementById('ccCount'), note = document.getElementById('ccNote');
  var exp = parseFloat(box.getAttribute('data-expected')) || 0;
  var outC = box.querySelector('[data-tp="counted"]'), outV = box.querySelector('[data-tp="variance"]'), outN = box.querySelector('[data-tp="note"]');
  function money(n) { return 'GH₵ ' + (n < 0 ? '-' : '') + Math.abs(n).toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function draw() {
    var c = cnt ? parseFloat(cnt.value) : NaN;
    if (outC) outC.textContent = isNaN(c) ? '—' : money(c);
    if (outV) {
      var v = isNaN(c) ? 0 : Math.round((c - exp) * 100) / 100;
      outV.textContent = (v > 0 ? '+' : '') + money(v);
      outV.className = v === 0 ? 'ok' : 'bad';
    }
    if (outN && note) { outN.textContent = note.value; outN.scrollTop = outN.scrollHeight; }
    fitFigs();
  }
  /* Expected · Counted · Variance stay on one row: an amount too long for its cell shrinks just enough to fit */
  function fitFigs() {
    var bs = box.querySelectorAll('.tn-figs b');
    for (var i = 0; i < bs.length; i++) {
      var b = bs[i], s = 12.5;
      b.style.fontSize = ''; b.title = b.textContent;
      while (b.scrollWidth > b.clientWidth + 0.5 && s > 8) { s -= 0.5; b.style.fontSize = s + 'px'; }
    }
  }
  if (note) {
    note.addEventListener('input', draw);
    note.addEventListener('focus', function () { outN.classList.add('typing'); });
    note.addEventListener('blur', function () { outN.classList.remove('typing'); });
  }
  if (cnt) cnt.addEventListener('input', draw);
  /* the preview is never taller than the cylinders beside it */
  var cyl = box.parentNode && box.parentNode.querySelector('.kgrid.tillk');
  if (cyl) {
    var fit = function () { var h = cyl.offsetHeight; if (h) { box.style.height = h + 'px'; box.classList.add('fitk'); } fitFigs(); };
    fit();
    if (window.ResizeObserver) new ResizeObserver(fit).observe(cyl);
    window.addEventListener('resize', fit);
  }
  draw();
})();
/* Sidebar school name stays on one row: a longer name shrinks just enough to fit under the crest. */
(function () {
  var n = document.querySelector('#side .brand .bname');
  if (!n) return;
  function fit() {
    n.style.fontSize = '';
    var b = n.closest('.brand'), cs = getComputedStyle(b), s = parseFloat(getComputedStyle(n).fontSize), box = b.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
    while (box > 0 && n.scrollWidth > box && s > 10) { s -= 0.5; n.style.fontSize = s + 'px'; }
  }
  fit();
  window.addEventListener('resize', fit);
})();

/* Settings › School details: what you type shows at once wherever that detail appears on the page
   (header, side menu, motto line, tab title), and each box saves itself as soon as you leave it. */
(function () {
  var form = document.querySelector('form[data-live-school]');
  if (!form) return;
  var stat = form.querySelector('.livestat');
  var csrf = form.querySelector('input[name="_csrf"]');
  var titleShort = document.title.split(' · ');
  function say(msg, cls) { if (!stat) return; stat.textContent = msg; stat.className = 'livestat ' + (cls || ''); }
  function show(key, val) {
    var els = document.querySelectorAll('[data-sv="' + key + '"]');
    for (var i = 0; i < els.length; i++) els[i].textContent = val;
    if (key === 'school_short' && titleShort.length >= 3) { titleShort[1] = val; document.title = titleShort.join(' · '); }
    if (key === 'school_name' || key === 'school_short') window.dispatchEvent(new Event('resize')); // re-fit header and side-menu name
  }
  var saved = {};
  var boxes = form.querySelectorAll('input[name]:not([type=hidden])');
  for (var i = 0; i < boxes.length; i++) (function (inp) {
    saved[inp.name] = inp.value;
    inp.addEventListener('input', function () { show(inp.name, inp.value); inp.classList.remove('lv-ok', 'lv-bad'); });
    inp.addEventListener('change', function () {
      if (inp.value.trim() === saved[inp.name]) return;
      var body = new FormData();
      body.append('_csrf', csrf ? csrf.value : ''); body.append('do', 'school_live'); body.append('field', inp.name); body.append('value', inp.value);
      say('Saving…');
      fetch(location.href, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Could not save — please try again.' }; }); })
        .then(function (j) {
          if (j.ok) { saved[inp.name] = j.value; inp.value = j.value; show(inp.name, j.value); inp.classList.add('lv-ok'); say('✔ Saved', 'ok'); }
          else { inp.classList.add('lv-bad'); say('✖ ' + (j.error || 'Not saved'), 'bad'); }
        })
        .catch(function () { inp.classList.add('lv-bad'); say('✖ Not saved — check your connection.', 'bad'); });
    });
  })(boxes[i]);
})();
