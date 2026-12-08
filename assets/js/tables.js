/* GH-SCHOOL360 — table toolbars, as in the specification's UI.table:
   every data table in the staff app gets, inside its card, a search box (unless the page already has
   a server-side filter bar), a tick-box column with "N selected" / "Clear selection", click-to-sort
   headers, and Print / CSV buttons. Print and CSV use the ticked rows when there are any, otherwise
   every row shown. Runs after app.js has numbered the rows. No inline script (CSP). */
(function () {
  'use strict';
  var each = function (list, fn) { Array.prototype.forEach.call(list, fn); };
  var txt = function (el) { return (el ? el.innerText || el.textContent || '' : '').replace(/\s+/g, ' ').trim(); };
  var pageTitle = function () { var h = document.querySelector('#view h1'); return h ? txt(h).replace(/[^\w &'().-]+/g, '').trim() : 'GH-SCHOOL360'; };

  each(document.querySelectorAll('#view table.t'), function (tb, ti) {
    if (tb.classList.contains('nonum') || tb.classList.contains('notools') || tb.closest('.dlg, .pvcwrap, .kv')) return;
    var head = tb.tHead && tb.tHead.rows[0]; var body = tb.tBodies[0];
    if (!head || !body) return;
    var card = tb.closest('.card'); if (!card) return;
    var rowsAll = Array.prototype.slice.call(body.rows);
    var data = rowsAll.filter(function (r) { return !(r.cells.length === 1 && r.cells[0].colSpan > 1); });
    if (!data.length) {
      /* an empty table keeps the page's action buttons ("＋ Record expense") in a plain bar */
      var tpl = card.querySelectorAll('template.tbx-lead, template.tbx');
      if (tpl.length && !card.querySelector('.tbar.empty-tools')) { var eb = document.createElement('div'); eb.className = 'tbar one empty-tools'; each(tpl, function (x) { eb.appendChild(x.content.cloneNode(true)); });
        var eh = card.querySelector('[data-tbar-here]'); var ew = tb.closest('.tablewrap, .tw') || tb; if (eh) eh.replaceWith(eb); else ew.parentNode.insertBefore(eb, ew); }
      return;
    }
    var hasOwnBoxes = !!body.querySelector('input[type=checkbox]');
    var name = (function () { var h = card.querySelector('h2, h3'); return h && card.contains(h) && !tb.contains(h) ? txt(h).replace(/[^\w &'().-]+/g, '').trim() : ''; })() || pageTitle();

    /* --- the tick-box column (skipped where the page already has its own tick boxes) --- */
    var all = null;
    if (!hasOwnBoxes) {
      var th = document.createElement('th'); th.className = 'selc'; th.scope = 'col';
      all = document.createElement('input'); all.type = 'checkbox'; all.setAttribute('aria-label', 'Select all rows');
      th.appendChild(all); head.insertBefore(th, head.cells[0]);
      each(Array.prototype.slice.call(tb.tHead.rows, 1), function (r) { r.insertBefore(document.createElement('th'), r.cells[0]); });
      each(rowsAll, function (r) {
        if (data.indexOf(r) < 0) { r.cells[0].colSpan += 1; return; }
        var td = document.createElement('td'); td.className = 'selc';
        var cb = document.createElement('input'); cb.type = 'checkbox'; cb.setAttribute('aria-label', 'Select row');
        td.appendChild(cb); r.insertBefore(td, r.cells[0]);
      });
      each(tb.tFoot ? tb.tFoot.rows : [], function (r) { r.insertBefore(document.createElement('td'), r.cells[0]); });
    }
    var boxes = function () { return data.map(function (r) { return r.querySelector('td.selc input'); }).filter(Boolean); };
    var chosen = function () { return data.filter(function (r) { var b = r.querySelector('td.selc input'); return b && b.checked; }); };
    var visible = function () { return data.filter(function (r) { return !r.hidden; }); };

    /* --- the toolbar: reuse the page's filter bar right above the card, or make one inside the card --- */
    var prev = card.previousElementSibling;
    var bar, own = false;
    if (prev && prev.matches('form.filters')) { bar = prev; }
    else {
      bar = document.createElement('div'); bar.className = 'tbar one tbar-in'; own = true;
      var lead = card.firstElementChild;
      var anchor = null, here = card.querySelector('[data-tbar-here]');
      if (lead && lead.matches('h2, h3, .card-h, .cardh')) anchor = lead;
      if (here) here.replaceWith(bar);   // a card with its own title bar says where the table's toolbar goes
      else if (anchor) anchor.insertAdjacentElement('afterend', bar); else card.insertBefore(bar, card.firstChild);
    }
    if (own) {
      /* a picker the card already shows (.rcpick, e.g. level + subject) leads the bar, as in the spec's curriculum topics */
      var pick = card.querySelector('.rcpick'); if (pick) bar.appendChild(pick);
      /* the spec's table "lead": buttons a page puts before the search box (<template class="tbx-lead">), e.g. "✉ Send fee reminders" */
      var tl = card.querySelector('template.tbx-lead'); if (tl) bar.appendChild(tl.content.cloneNode(true));
      var q = document.createElement('input'); q.type = 'search'; q.className = 'inp search'; q.placeholder = 'Search…'; q.setAttribute('aria-label', 'Search table');
      if (tb.hasAttribute('data-nosearch')) q.hidden = true; else bar.appendChild(q);
      q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
      /* the spec's filter selects ("Department: All"): data-filters="Department,Status" names columns by their
         heading; "State:state" reads each row's data-f-state instead */
      var fsel = (tb.dataset.filters || '').split(',').map(function (x) { return x.trim(); }).filter(Boolean).map(function (x) {
        var p = x.split(':'), label = p[0], key = p[1] || null;
        var idx = -1; each(head.cells, function (c, i) { if (txt(c) === label) idx = i; });
        var get = function (r) { return key ? (r.getAttribute('data-f-' + key) || '') : (idx >= 0 && r.cells[idx] ? txt(r.cells[idx]) : ''); };
        var vals = []; data.forEach(function (r) { var v = get(r); if (v && vals.indexOf(v) < 0) vals.push(v); }); vals.sort();
        var s = document.createElement('select'); s.className = 'inp'; s.style.width = 'auto'; s.setAttribute('aria-label', label);
        s.innerHTML = '<option value="">' + label + ': All</option>';
        vals.forEach(function (v) { var o = document.createElement('option'); o.value = o.textContent = v; s.appendChild(o); });
        bar.appendChild(s);
        return { s: s, get: get };
      });
      var apply = function () {
        var v = q.value.toLowerCase().trim(), n = 0, on = !!v;
        fsel.forEach(function (f) { if (f.s.value) on = true; });
        data.forEach(function (r) {
          var hit = (!v || txt(r).toLowerCase().indexOf(v) >= 0) && fsel.every(function (f) { return !f.s.value || f.get(r) === f.s.value; });
          r.hidden = !hit; if (hit) n++;
        });
        var c = card.querySelector('.tcount') || (card.nextElementSibling && card.nextElementSibling.matches('.tcount') ? card.nextElementSibling : null);
        var sp = c && c.querySelector('span');
        if (sp) { if (!c.dataset.orig) c.dataset.orig = sp.textContent; sp.textContent = on ? (n ? 'Showing all ' + n + ' record' + (n === 1 ? '' : 's') : '0 records') : c.dataset.orig; }
      };
      q.addEventListener('input', apply);
      fsel.forEach(function (f) { f.s.addEventListener('change', apply); });
    }
    var tools = document.createElement('span'); tools.className = 'tbtools';
    /* extra buttons a page puts in the table's toolbar (<template class="tbx">), e.g. "🪪 ID cards" */
    var tbx = card.querySelector('template.tbx'); if (tbx) tools.appendChild(tbx.content.cloneNode(true));
    var note = document.createElement('span'); note.className = 'selnote'; note.hidden = true;
    var clear = document.createElement('button'); clear.type = 'button'; clear.className = 'btn sm'; clear.textContent = '✕ Clear selection'; clear.hidden = true;
    var pr = document.createElement('button'); pr.type = 'button'; pr.className = 'btn sm'; pr.title = 'Print ' + name; pr.innerHTML = '🖨 Print<span class="pnm"></span>';
    pr.querySelector('.pnm').textContent = ' ' + name.toLowerCase();
    var csv = document.createElement('button'); csv.type = 'button'; csv.className = 'btn sm'; csv.textContent = '⬇ CSV'; csv.title = 'Download as a spreadsheet (CSV)';
    if (!hasOwnBoxes) { tools.appendChild(note); tools.appendChild(clear); }
    tools.appendChild(pr); tools.appendChild(csv);
    bar.appendChild(tools);
    /* a toolbar button that acts on the ticked rows (tr[data-id]), or on everyone when none is ticked */
    each(tools.querySelectorAll('[data-sel-href]'), function (b) {
      b.addEventListener('click', function () {
        var u = b.getAttribute('data-sel-href');
        var ids = chosen().map(function (r) { return r.getAttribute('data-id'); }).filter(Boolean);
        location.href = u + (ids.length ? (u.indexOf('?') < 0 ? '?' : '&') + 'ids=' + ids.join(',') : '');
      });
    });

    var sync = function () {
      if (!all) return;
      var b = boxes(), n = b.filter(function (x) { return x.checked; }).length;
      all.checked = n > 0 && n === b.length; all.indeterminate = n > 0 && n < b.length;
      note.hidden = clear.hidden = !n; note.textContent = n + ' selected';
      data.forEach(function (r) { var x = r.querySelector('td.selc input'); r.classList.toggle('selrow', !!(x && x.checked)); });
    };
    if (all) {
      all.addEventListener('change', function () { visible().forEach(function (r) { var x = r.querySelector('td.selc input'); if (x) x.checked = all.checked; }); sync(); });
      boxes().forEach(function (x) { x.addEventListener('change', sync); });
      clear.addEventListener('click', function () { boxes().forEach(function (x) { x.checked = false; }); sync(); });
    }

    /* --- which columns are data (not the tick box, the row number, or an empty action column) --- */
    var cols = function () {
      var out = [];
      each(head.cells, function (c, i) {
        if (c.classList.contains('selc') || c.classList.contains('numc')) return;
        var label = txt(c);
        if (!label) return;
        out.push({ i: i, label: label });
      });
      return out;
    };
    var exportRows = function () { var s = chosen(); return s.length ? s : visible(); };

    csv.addEventListener('click', function () {
      var cs = cols();
      var cell = function (v) { v = String(v == null ? '' : v); return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
      var lines = [cs.map(function (c) { return cell(c.label); }).join(',')];
      exportRows().forEach(function (r) { lines.push(cs.map(function (c) { return cell(txt(r.cells[c.i])); }).join(',')); });
      var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = (name || 'list').replace(/\s+/g, ' ') + ' ' + new Date().toISOString().slice(0, 10) + '.csv';
      document.body.appendChild(a); a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    });

    pr.addEventListener('click', function () {
      var keep = exportRows();
      data.forEach(function (r) { r.classList.toggle('noprint-row', keep.indexOf(r) < 0); });
      card.classList.add('print-target'); card.setAttribute('data-ptitle', pageTitle() + (name && name !== pageTitle() ? ' — ' + name : ''));
      document.body.classList.add('printing-table');
      var done = function () {
        document.body.classList.remove('printing-table'); card.classList.remove('print-target');
        data.forEach(function (r) { r.classList.remove('noprint-row'); });
        window.removeEventListener('afterprint', done);
      };
      window.addEventListener('afterprint', done);
      window.print();
      setTimeout(done, 1500);
    });

    /* --- click a header to sort the rows on this page (again to reverse) --- */
    each(head.cells, function (c, i) {
      if (c.classList.contains('selc') || c.classList.contains('numc') || !txt(c)) return;
      c.classList.add('sortable'); c.tabIndex = 0; c.setAttribute('aria-sort', 'none');
      var go = function () {
        var dir = c.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
        each(head.cells, function (o) { if (o !== c && o.hasAttribute('aria-sort')) o.setAttribute('aria-sort', 'none'); });
        c.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
        var key = function (r) {
          var t = txt(r.cells[i]);
          var n = t.replace(/GH₵|GHS|,|%/g, '').trim();
          if (/^-?\d+(\.\d+)?$/.test(n)) return { n: parseFloat(n) };
          var d = Date.parse(t); if (!isNaN(d) && /\d{4}|\d{1,2} [A-Z][a-z]{2}/.test(t)) return { n: d };
          return { s: t.toLowerCase() };
        };
        var sorted = data.slice().sort(function (a, b) {
          var x = key(a), y = key(b);
          if (x.n !== undefined && y.n !== undefined) return (x.n - y.n) * dir;
          return String(x.s !== undefined ? x.s : x.n).localeCompare(String(y.s !== undefined ? y.s : y.n)) * dir;
        });
        var tail = rowsAll.filter(function (r) { return data.indexOf(r) < 0; });
        var nums = data.map(function (r) { var n = r.querySelector('td.numc'); return n ? +n.textContent : null; }).filter(function (n) { return n !== null; }).sort(function (a, b) { return a - b; });
        sorted.concat(tail).forEach(function (r) { body.appendChild(r); });
        if (nums.length === data.length) sorted.forEach(function (r, k) { r.querySelector('td.numc').textContent = nums[k]; });
      };
      c.addEventListener('click', function (e) { if (e.target.closest('a, button, input, select')) return; go(); });
      c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    });
  });
})();
