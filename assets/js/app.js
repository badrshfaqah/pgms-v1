/* PGMS front-end: charts (SVG), Gantt, Kanban, small UX helpers. No external libraries. */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var PAL = ['#0b5c4b', '#c59d5f', '#1d4ed8', '#b91c1c', '#6d28d9', '#0f766e', '#b45309', '#64748b', '#0891b2', '#be185d'];
  var RTL = !!(window.PGMS && PGMS.rtl);

  function el(tag, attrs, parent, text) {
    var e = document.createElementNS(NS, tag);
    for (var k in attrs) if (attrs[k] !== undefined && attrs[k] !== null) e.setAttribute(k, attrs[k]);
    if (text !== undefined) e.textContent = text;
    if (parent) parent.appendChild(e);
    return e;
  }
  function svg(w, h, host) {
    var s = el('svg', { viewBox: '0 0 ' + w + ' ' + h, width: w, height: h, preserveAspectRatio: 'xMidYMid meet' });
    s.style.maxWidth = '100%'; s.style.height = 'auto'; s.setAttribute('direction', 'ltr');
    host.innerHTML = ''; host.appendChild(s); return s;
  }
  function title(node, t) { el('title', {}, node, t); }
  function fmt(v) { v = +v; return Math.abs(v) >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : Math.abs(v) >= 1e3 ? (v / 1e3).toFixed(0) + 'K' : (Math.round(v * 10) / 10).toString(); }
  function niceMax(m) { if (m <= 0) return 1; var p = Math.pow(10, Math.floor(Math.log10(m))); var n = m / p; return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p; }
  function trunc(s, n) { s = String(s || ''); return s.length > n ? s.slice(0, n - 1) + '…' : s; }

  /* ---------- Charts ---------- */
  var Charts = {
    bar: function (host, c) {
      var W = host.clientWidth || 600, H = c.height || 260, m = { t: 14, r: 12, b: 46, l: 44 };
      var s = svg(W, H, host), labels = c.labels || [], series = c.series || [];
      var max = c.max || niceMax(Math.max.apply(null, [0].concat.apply([], series.map(function (x) { return x.data; }))));
      var iw = W - m.l - m.r, ih = H - m.t - m.b, gw = iw / Math.max(1, labels.length), bw = Math.min(34, (gw * 0.72) / Math.max(1, series.length));
      for (var i = 0; i <= 4; i++) {
        var y = m.t + ih - (ih * i / 4);
        el('line', { x1: m.l, x2: W - m.r, y1: y, y2: y, stroke: '#e5eaf0' }, s);
        el('text', { x: m.l - 6, y: y + 4, 'text-anchor': 'end' }, s, fmt(max * i / 4) + (c.unit || ''));
      }
      labels.forEach(function (lb, i) {
        var gx = m.l + gw * i + (gw - bw * series.length) / 2;
        series.forEach(function (se, j) {
          var v = +se.data[i] || 0, bh = ih * Math.min(v, max) / max;
          var r = el('rect', { x: gx + j * bw, y: m.t + ih - bh, width: bw - 2, height: Math.max(0, bh), rx: 3, fill: se.color || PAL[j % PAL.length] }, s);
          title(r, (se.name ? se.name + ' – ' : '') + lb + ': ' + fmt(v) + (c.unit || ''));
        });
        el('text', { x: m.l + gw * i + gw / 2, y: H - m.b + 16, 'text-anchor': 'middle' }, s, trunc(lb, Math.max(6, Math.floor(gw / 7))));
      });
      if (series.length > 1) legend(host, series);
    },
    hbar: function (host, c) {
      var items = c.items || [], rowH = 30, W = host.clientWidth || 600, lw = Math.min(260, W * 0.4), H = items.length * rowH + 10;
      var s = svg(W, Math.max(H, 40), host), max = c.max || 100, iw = W - lw - 60;
      items.forEach(function (it, i) {
        var y = 6 + i * rowH, lx = RTL ? W - 4 : 4, bx0 = RTL ? W - lw : lw;
        var a = el('a', { href: it.href || null }, s);
        el('text', { x: lx, y: y + 15, 'text-anchor': RTL ? 'end' : 'start' }, a, trunc(it.label, 34));
        var w = iw * Math.min(it.value, max) / max;
        el('rect', { x: RTL ? bx0 - iw : bx0, y: y + 4, width: iw, height: 14, rx: 7, fill: '#eef2f6' }, s);
        var r = el('rect', { x: RTL ? bx0 - w : bx0, y: y + 4, width: w, height: 14, rx: 7, fill: it.color || PAL[0] }, s);
        title(r, it.label + ': ' + fmt(it.value) + (c.unit || ''));
        if (it.marker !== undefined && it.marker !== null) {
          var mx = RTL ? bx0 - iw * Math.min(it.marker, max) / max : bx0 + iw * Math.min(it.marker, max) / max;
          el('line', { x1: mx, x2: mx, y1: y, y2: y + 22, stroke: '#0f172a', 'stroke-width': 2, opacity: .6 }, s);
        }
        el('text', { x: RTL ? bx0 - iw - 6 : bx0 + iw + 6, y: y + 15, 'text-anchor': RTL ? 'end' : 'start', 'font-weight': 600 }, s, fmt(it.value) + (c.unit || ''));
      });
      if (!items.length) host.innerHTML = '<div class="empty">—</div>';
    },
    line: function (host, c) {
      var W = host.clientWidth || 600, H = c.height || 240, m = { t: 14, r: 14, b: 40, l: 40 };
      var s = svg(W, H, host), labels = c.labels || [], series = c.series || [];
      var max = c.max || niceMax(Math.max.apply(null, [0].concat.apply([], series.map(function (x) { return x.data; }))));
      var iw = W - m.l - m.r, ih = H - m.t - m.b, n = Math.max(1, labels.length - 1);
      for (var i = 0; i <= 4; i++) {
        var y = m.t + ih - (ih * i / 4);
        el('line', { x1: m.l, x2: W - m.r, y1: y, y2: y, stroke: '#e5eaf0' }, s);
        el('text', { x: m.l - 6, y: y + 4, 'text-anchor': 'end' }, s, fmt(max * i / 4) + (c.unit || ''));
      }
      var step = Math.ceil(labels.length / 8);
      labels.forEach(function (lb, i) { if (i % step === 0 || i === labels.length - 1) el('text', { x: m.l + iw * i / n, y: H - m.b + 16, 'text-anchor': 'middle' }, s, lb); });
      series.forEach(function (se, j) {
        var col = se.color || PAL[j % PAL.length], pts = [];
        se.data.forEach(function (v, i) { if (v !== null && v !== undefined) pts.push([m.l + iw * i / n, m.t + ih - ih * Math.min(+v, max) / max, v, labels[i]]); });
        if (!pts.length) return;
        el('polyline', { points: pts.map(function (p) { return p[0] + ',' + p[1]; }).join(' '), fill: 'none', stroke: col, 'stroke-width': 2.4, 'stroke-dasharray': se.dash ? '6 4' : null }, s);
        pts.forEach(function (p) { var ci = el('circle', { cx: p[0], cy: p[1], r: 3.2, fill: '#fff', stroke: col, 'stroke-width': 2 }, s); title(ci, (se.name || '') + ' ' + p[3] + ': ' + fmt(p[2]) + (c.unit || '')); });
      });
      if (series.length > 1) legend(host, series);
    },
    donut: function (host, c) {
      var items = (c.items || []).filter(function (x) { return +x.value > 0; }), total = items.reduce(function (a, b) { return a + (+b.value); }, 0);
      var wrap = document.createElement('div'); wrap.className = 'donut-wrap'; host.innerHTML = ''; host.appendChild(wrap);
      var box = document.createElement('div'); wrap.appendChild(box);
      var S = c.size || 170, R = S / 2 - 6, r = R * 0.62, s = el('svg', { viewBox: '0 0 ' + S + ' ' + S, width: S, height: S }); box.appendChild(s);
      var a0 = -Math.PI / 2;
      if (!total) { el('circle', { cx: S / 2, cy: S / 2, r: (R + r) / 2, fill: 'none', stroke: '#e5eaf0', 'stroke-width': R - r }, s); }
      items.forEach(function (it, i) {
        var a1 = a0 + 2 * Math.PI * (+it.value) / total, col = it.color || PAL[i % PAL.length];
        if (items.length === 1) { el('circle', { cx: S / 2, cy: S / 2, r: (R + r) / 2, fill: 'none', stroke: col, 'stroke-width': R - r }, s); }
        else {
          var large = a1 - a0 > Math.PI ? 1 : 0, cx = S / 2, cy = S / 2;
          var d = ['M', cx + R * Math.cos(a0), cy + R * Math.sin(a0), 'A', R, R, 0, large, 1, cx + R * Math.cos(a1), cy + R * Math.sin(a1), 'L', cx + r * Math.cos(a1), cy + r * Math.sin(a1), 'A', r, r, 0, large, 0, cx + r * Math.cos(a0), cy + r * Math.sin(a0), 'Z'].join(' ');
          var p = el('path', { d: d, fill: col, stroke: '#fff', 'stroke-width': 1.5 }, s); title(p, it.label + ': ' + it.value);
          if (it.href) { p.style.cursor = 'pointer'; p.addEventListener('click', function () { location.href = it.href; }); }
        }
        a0 = a1;
      });
      el('text', { x: S / 2, y: S / 2 + 2, 'text-anchor': 'middle', 'font-size': 22, 'font-weight': 700, fill: '#17212b' }, s, c.center !== undefined ? c.center : total);
      if (c.centerLabel) el('text', { x: S / 2, y: S / 2 + 20, 'text-anchor': 'middle', 'font-size': 11 }, s, c.centerLabel);
      var lg = document.createElement('div'); lg.className = 'donut-legend'; wrap.appendChild(lg);
      (c.items || []).forEach(function (it, i) {
        var d = document.createElement('div');
        d.innerHTML = '<i style="background:' + (it.color || PAL[i % PAL.length]) + '"></i>';
        var t = document.createElement(it.href ? 'a' : 'span'); if (it.href) t.href = it.href; t.textContent = it.label + ' (' + it.value + ')'; d.appendChild(t); lg.appendChild(d);
      });
    },
    gauge: function (host, c) {
      var W = 200, H = 120, s = svg(W, H, host), v = Math.max(0, Math.min(100, +c.value || 0)), cx = 100, cy = 105, R = 85;
      function arc(p0, p1, col, w) {
        var a0 = Math.PI * (1 + p0 / 100), a1 = Math.PI * (1 + p1 / 100);
        el('path', { d: 'M' + (cx + R * Math.cos(a0)) + ' ' + (cy + R * Math.sin(a0)) + ' A ' + R + ' ' + R + ' 0 0 1 ' + (cx + R * Math.cos(a1)) + ' ' + (cy + R * Math.sin(a1)), fill: 'none', stroke: col, 'stroke-width': w, 'stroke-linecap': 'round' }, s);
      }
      arc(0, 100, '#e9eef3', 16);
      if (v > 0) arc(0, v, c.color || PAL[0], 16);
      if (c.marker !== undefined) { var a = Math.PI * (1 + c.marker / 100); el('line', { x1: cx + (R - 14) * Math.cos(a), y1: cy + (R - 14) * Math.sin(a), x2: cx + (R + 12) * Math.cos(a), y2: cy + (R + 12) * Math.sin(a), stroke: '#0f172a', 'stroke-width': 2.5 }, s); }
      el('text', { x: cx, y: cy - 14, 'text-anchor': 'middle', 'font-size': 26, 'font-weight': 700, fill: '#17212b' }, s, (Math.round(v * 10) / 10) + '%');
      if (c.label) el('text', { x: cx, y: cy + 8, 'text-anchor': 'middle', 'font-size': 11 }, s, c.label);
    }
  };
  function legend(host, series) {
    var d = document.createElement('div'); d.className = 'legend';
    series.forEach(function (se, j) { var sp = document.createElement('span'); sp.innerHTML = '<i style="background:' + (se.color || PAL[j % PAL.length]) + '"></i>'; sp.appendChild(document.createTextNode(se.name || '')); d.appendChild(sp); });
    host.appendChild(d);
  }

  /* ---------- Gantt ---------- */
  function gantt(host, g) {
    var rows = g.rows || [];
    if (!rows.length) { host.innerHTML = '<div class="empty">—</div>'; return; }
    var DAY = 864e5, d0 = new Date(g.start + 'T00:00:00'), d1 = new Date(g.end + 'T00:00:00');
    var days = Math.max(14, Math.round((d1 - d0) / DAY) + 1);
    var dayW = days > 365 ? 2.2 : days > 180 ? 4 : days > 90 ? 8 : 18;
    var nameW = 300, rowH = 26, headH = 40, tw = days * dayW, W = nameW + tw, H = headH + rows.length * rowH + 4;
    var s = svg(W, H, host); s.style.maxWidth = 'none';
    function dx(date) { return Math.round((new Date(date + 'T00:00:00') - d0) / DAY) * dayW; }
    function X(off, w) { w = w || 0; return RTL ? (tw - off - w) : (nameW + off); }
    var nameX = RTL ? tw : 0;
    el('rect', { x: nameX, y: 0, width: nameW, height: H, fill: '#f8fafc' }, s);
    // months header
    var cur = new Date(d0.getFullYear(), d0.getMonth(), 1);
    while (cur <= d1) {
      var nx = new Date(cur.getFullYear(), cur.getMonth() + 1, 1);
      var off = Math.max(0, Math.round((cur - d0) / DAY)) * dayW, end = Math.min(days, Math.round((nx - d0) / DAY)) * dayW;
      el('line', { x1: X(off), x2: X(off), y1: 0, y2: H, stroke: '#e5eaf0' }, s);
      if (end - off > 30) el('text', { x: X(off, end - off) + (end - off) / 2, y: 16, 'text-anchor': 'middle', 'font-weight': 600 }, s, cur.getFullYear() + '-' + ('0' + (cur.getMonth() + 1)).slice(-2));
      cur = nx;
    }
    if (dayW >= 8) { for (var i = 0; i < days; i += 7) { var dd = new Date(+d0 + i * DAY); el('text', { x: X(i * dayW) + (RTL ? -2 : 2), y: 33, 'font-size': 9, fill: '#94a3b8', 'text-anchor': RTL ? 'end' : 'start' }, s, dd.getDate()); } }
    el('line', { x1: 0, x2: W, y1: headH, y2: headH, stroke: '#cbd5e1' }, s);
    var today = new Date(); today.setHours(0, 0, 0, 0);
    if (today >= d0 && today <= d1) { var tx = X(Math.round((today - d0) / DAY) * dayW); el('line', { x1: tx, x2: tx, y1: headH, y2: H, stroke: '#b91c1c', 'stroke-dasharray': '4 3' }, s); }
    var pos = {};
    rows.forEach(function (r, i) {
      var y = headH + i * rowH;
      if (i % 2) el('rect', { x: RTL ? 0 : nameW, y: y, width: tw, height: rowH, fill: '#fbfcfd' }, s);
      var a = el('a', { href: r.href || null }, s);
      el('text', { x: RTL ? nameX + nameW - 8 - r.level * 14 : 8 + r.level * 14, y: y + 17, 'text-anchor': RTL ? 'end' : 'start', 'font-weight': (r.type === 'summary' || r.type === 'milestone') ? 700 : 400, fill: r.late ? '#b91c1c' : '#334155' }, a, trunc(r.name, 40 - r.level * 2));
      if (!r.start || !r.end) return;
      var x0 = dx(r.start), w = Math.max(dayW, dx(r.end) - x0 + dayW), bx = X(x0, w);
      if (r.bstart && r.bend) { var b0 = dx(r.bstart), bw = Math.max(dayW, dx(r.bend) - b0 + dayW); el('rect', { x: X(b0, bw), y: y + 18, width: bw, height: 4, rx: 2, fill: '#94a3b8' }, s); }
      if (r.type === 'milestone') {
        var mx = X(dx(r.end)) + (RTL ? 0 : dayW / 2), my = y + rowH / 2;
        var dmd = el('path', { d: 'M' + mx + ' ' + (my - 8) + ' L' + (mx + 8) + ' ' + my + ' L' + mx + ' ' + (my + 8) + ' L' + (mx - 8) + ' ' + my + ' Z', fill: r.done ? '#15803d' : '#c59d5f' }, s);
        title(dmd, r.name + ' – ' + r.end); pos[r.id] = { x0: mx, x1: mx, y: my }; return;
      }
      var col = r.type === 'summary' ? '#334155' : r.type === 'deliverable' ? '#6d28d9' : (r.late ? '#b91c1c' : '#0b5c4b');
      var h = r.type === 'summary' ? 8 : 14, by = y + (rowH - h) / 2 - 2;
      el('rect', { x: bx, y: by, width: w, height: h, rx: 3, fill: col, opacity: .22 }, s);
      var pw = w * Math.min(100, r.progress || 0) / 100;
      var pr = el('rect', { x: RTL ? bx + w - pw : bx, y: by, width: pw, height: h, rx: 3, fill: col }, s);
      title(pr, r.name + '\n' + r.start + ' → ' + r.end + '\n' + (r.progress || 0) + '%');
      pos[r.id] = { x0: RTL ? bx + w : bx, x1: RTL ? bx : bx + w, y: by + h / 2 };
    });
    rows.forEach(function (r) {
      (r.deps || []).forEach(function (d) {
        var a = pos[d], b = pos[r.id]; if (!a || !b) return;
        var mid = a.x1 + (RTL ? -6 : 6);
        el('path', { d: 'M' + a.x1 + ' ' + a.y + ' H' + mid + ' V' + b.y + ' H' + b.x0, fill: 'none', stroke: '#64748b', 'stroke-width': 1.2, 'marker-end': 'url(#arr)' }, s);
      });
    });
    var defs = el('defs', {}, s), mk = el('marker', { id: 'arr', viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 6, markerHeight: 6, orient: 'auto-start-reverse' }, defs);
    el('path', { d: 'M0 0 L10 5 L0 10 z', fill: '#64748b' }, mk);
    if (RTL) host.scrollLeft = host.scrollWidth;
  }

  /* ---------- Kanban ---------- */
  function kanban(board) {
    var dragged = null, url = board.getAttribute('data-url');
    board.querySelectorAll('.kcard').forEach(function (c) {
      c.addEventListener('dragstart', function () { dragged = c; c.style.opacity = .5; });
      c.addEventListener('dragend', function () { c.style.opacity = 1; });
    });
    board.querySelectorAll('.kcol').forEach(function (col) {
      col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('over'); });
      col.addEventListener('dragleave', function () { col.classList.remove('over'); });
      col.addEventListener('drop', function (e) {
        e.preventDefault(); col.classList.remove('over'); if (!dragged) return;
        var from = dragged.parentNode; col.appendChild(dragged);
        var fd = new FormData(); fd.append('_csrf', PGMS.csrf); fd.append('id', dragged.getAttribute('data-id')); fd.append('status', col.getAttribute('data-status'));
        fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          if (!j.ok) { from.appendChild(dragged); alert(j.error || 'Error'); }
          counts();
        }).catch(function () { from.appendChild(dragged); });
      });
    });
    function counts() { board.querySelectorAll('.kcol').forEach(function (col) { var n = col.querySelector('.n'); if (n) n.textContent = col.querySelectorAll('.kcard').length; }); }
  }

  /* ---------- init ---------- */
  function init() {
    document.querySelectorAll('[data-chart]').forEach(function (h) {
      try { var c = JSON.parse(h.getAttribute('data-chart')); (Charts[c.type] || Charts.bar)(h, c); } catch (e) { console.error(e); }
    });
    document.querySelectorAll('[data-gantt]').forEach(function (h) { try { gantt(h, JSON.parse(h.getAttribute('data-gantt'))); } catch (e) { console.error(e); } });
    document.querySelectorAll('.kanban[data-url]').forEach(kanban);
    document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); }); });
    document.querySelectorAll('select.autosubmit,input.autosubmit').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
    document.querySelectorAll('[data-filter-table]').forEach(function (inp) {
      var t = document.querySelector(inp.getAttribute('data-filter-table'));
      inp.addEventListener('input', function () { var q = inp.value.toLowerCase(); t.querySelectorAll('tbody tr').forEach(function (tr) { tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; }); });
    });
    document.querySelectorAll('[data-toggle]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); var t = document.querySelector(b.getAttribute('data-toggle')); if (t) t.style.display = t.style.display === 'none' ? '' : 'none'; }); });
    document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); window.print(); }); });
    document.addEventListener('click', function (e) { document.querySelectorAll('.user-menu.open').forEach(function (m) { if (!m.contains(e.target)) m.classList.remove('open'); }); });
    // probability x impact => score preview
    var p = document.querySelector('[name=probability]'), im = document.querySelector('[name=impact]');
    if (p && im) { var out = document.createElement('div'); out.className = 'help'; im.parentNode.appendChild(out); var f = function () { out.textContent = '= ' + ((+p.value || 0) * (+im.value || 0)); }; p.addEventListener('input', f); im.addEventListener('input', f); f(); }
  }
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { document.querySelectorAll('[data-chart]').forEach(function (h) { try { var c = JSON.parse(h.getAttribute('data-chart')); if (c.type !== 'donut' && c.type !== 'gauge') (Charts[c.type] || Charts.bar)(h, c); } catch (e) { } }); }, 250); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
