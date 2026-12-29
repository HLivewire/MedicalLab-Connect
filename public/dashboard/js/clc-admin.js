/* Clinical Lab Connect — Phoenix Admin Shell (ported from NahauAfrica): theme, dropdowns, sidebar, quick-search, SweetAlert2, and pure SVG charts. */
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var store = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); v === null ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch (e) {} };
  var NH = window.NH = window.CLC = window.NH || {};

  /* ---------- theme ---------- */
  $$('#themeBtn, .js-theme').forEach(function (b) {
    b.onclick = function (e) {
      e.preventDefault();
      var r = document.documentElement, t = r.getAttribute('data-theme');
      var dark = t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches);
      var n = dark ? 'light' : 'dark';
      r.setAttribute('data-theme', n);
      store('clc_theme', n);
    };
  });

  /* ---------- dropdowns ---------- */
  function closeDD() {
    $$('.dd.open').forEach(function (d) { d.classList.remove('open'); });
    var sr = $('#sres');
    if (sr) sr.classList.remove('open');
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-dd]');
    if (t) {
      var d = $('#' + t.getAttribute('data-dd'));
      if (!d) return;
      var was = d.classList.contains('open');
      closeDD();
      if (!was) d.classList.add('open');
      return;
    }
    if (!e.target.closest('.dd') && !e.target.closest('#searchBox')) closeDD();
  });

  /* ---------- quick search ---------- */
  var gs = $('#gs');
  if (gs) {
    gs.addEventListener('input', function () {
      var q = gs.value.trim().toLowerCase(), r = $('#sres');
      if (!r) return;
      if (!q) { r.classList.remove('open'); return; }
      var hits = (NH.go || []).filter(function (g) { return g[0].toLowerCase().indexOf(q) > -1; }).slice(0, 6);
      r.innerHTML = hits.length
        ? hits.map(function (g) { return '<a class="srl" data-go href="' + esc(g[1]) + '">' + esc(g[0]) + '<small>Open</small></a>'; }).join('')
        : '<div class="note" style="padding:10px">No matching section found</div>';
      r.classList.add('open');
    });
    gs.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { var a = $('#sres [data-go]'); if (a) location.href = a.href; }
      if (e.key === 'Escape') { gs.blur(); closeDD(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); gs.focus(); }
      if (e.key === 'Escape') { closeDD(); }
    });
  }

  /* ---------- sidebar ---------- */
  var side = $('#side'), noPeek = false;
  function closeSide() {
    if (side) side.classList.remove('open');
    var sc = $('#scrim');
    if (sc) sc.classList.remove('on');
  }
  var nav = $('#nav');
  if (nav) {
    nav.addEventListener('click', function (e) {
      var g = e.target.closest('[data-g]');
      if (g) {
        var o = !g.classList.contains('open');
        g.classList.toggle('open', o);
        g.setAttribute('aria-expanded', o);
        if (g.nextElementSibling) g.nextElementSibling.classList.toggle('open', o);
      }
    });
  }
  var burger = $('#burger');
  if (burger && side) {
    burger.onclick = function () {
      var o = side.classList.toggle('open');
      var sc = $('#scrim');
      if (sc) sc.classList.toggle('on', o);
    };
  }
  var scrim = $('#scrim');
  if (scrim) scrim.onclick = closeSide;

  function setCol(c) { document.body.classList.toggle('sb-c', c); store('clc_col', c ? '1' : '0'); }
  if (side) {
    side.addEventListener('mouseenter', function () { if (!noPeek) side.classList.add('peek'); });
    side.addEventListener('mouseleave', function () { side.classList.remove('peek'); noPeek = false; });
    side.addEventListener('focusin', function () { if (!noPeek) side.classList.add('peek'); });
    side.addEventListener('focusout', function (e) { if (!side.contains(e.relatedTarget)) side.classList.remove('peek'); });
  }
  var colBtn = $('#collapseBtn');
  if (colBtn) {
    colBtn.onclick = function () {
      var c = !document.body.classList.contains('sb-c');
      noPeek = c;
      if (side) side.classList.remove('peek');
      setCol(c);
    };
  }

  /* ---------- toast flash notifications & SweetAlert2 confirmations ---------- */
  var swalTheme = function () {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
      background: dark ? '#141824' : '#FFFFFF',
      color: dark ? '#E3E6ED' : '#141824',
      cancelBg: dark ? '#2A3042' : '#64748B'
    };
  };

  if (window.Swal) {
    var st = swalTheme();
    if (NH.flash) {
      Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: NH.flash, showConfirmButton: false, timer: 3200, timerProgressBar: true, background: st.background, color: st.color });
    }
    if (NH.err) {
      Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: NH.err, showConfirmButton: false, timer: 4000, timerProgressBar: true, background: st.background, color: st.color });
    }
  }

  window.addEventListener('notify', function (e) {
    var d = e.detail && (Array.isArray(e.detail) ? e.detail[0] : e.detail);
    if (d && window.Swal) {
      var st = swalTheme();
      Swal.fire({ toast: true, position: 'top-end', icon: d.type || 'success', title: d.message || 'Saved', showConfirmButton: false, timer: 3000, timerProgressBar: true, background: st.background, color: st.color });
    }
  });

  window.clcConfirm = function (wire, method, params, opts) {
    opts = opts || {};
    var st = swalTheme();
    if (!window.Swal) {
      if (window.confirm(opts.text || opts.title || 'Are you sure?')) {
        wire.call.apply(wire, [method].concat(params || []));
      }
      return;
    }
    Swal.fire({
      title: opts.title || 'Are you sure?',
      text: opts.text || 'This action cannot be undone.',
      icon: opts.icon || 'warning',
      showCancelButton: true,
      confirmButtonText: opts.confirmText || 'Yes, delete',
      cancelButtonText: opts.cancelText || 'Cancel',
      confirmButtonColor: opts.danger === false ? '#3874FF' : '#E53935',
      cancelButtonColor: st.cancelBg,
      background: st.background,
      color: st.color,
      reverseButtons: true,
      focusCancel: true
    }).then(function (res) {
      if (res.isConfirmed) {
        wire.call.apply(wire, [method].concat(params || []));
      }
    });
  };

  /* ---------- pure SVG charts ---------- */
  var svgNS = function (w, h, inner) { return '<svg class="chart" viewBox="0 0 ' + w + ' ' + h + '" role="img">' + inner + '</svg>'; };
  NH.line = function (el, labels, vals, color) {
    if (!el || !vals || !vals.length) return;
    color = color || 'var(--pri)';
    var W = 620, H = 260, L = 34, B = 26, T = 10, R = 8, n = vals.length, mx = Math.max.apply(null, vals.concat([4])), step = Math.ceil(mx / 4); mx = step * 4;
    var X = function (i) { return L + (W - L - R) * (n === 1 ? .5 : i / (n - 1)); }, Y = function (v) { return T + (H - T - B) * (1 - v / mx); };
    var g = '';
    for (var k = 0; k <= 4; k++) { var yv = step * k; g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + '</text>'; }
    var pts = vals.map(function (v, i) { return [X(i), Y(v)]; }), d = 'M' + pts[0][0] + ',' + pts[0][1];
    for (var i = 1; i < n; i++) { var p = pts[i - 1], q = pts[i], mxp = (p[0] + q[0]) / 2; d += ' C' + mxp + ',' + p[1] + ' ' + mxp + ',' + q[1] + ' ' + q[0] + ',' + q[1]; }
    var area = d + ' L' + X(n - 1) + ',' + (H - B) + ' L' + X(0) + ',' + (H - B) + 'Z';
    var xl = labels.map(function (t, i) { return '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(t) + '</text>'; }).join('');
    var dots = pts.map(function (p, i) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="3.5" fill="var(--card)" stroke="' + color + '" stroke-width="2" data-i="' + i + '"/>'; }).join('');
    el.innerHTML = '<div class="tip"></div>' + svgNS(W, H, '<defs><linearGradient id="lg1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".22"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' + g + '<path d="' + area + '" fill="url(#lg1)"/><path class="line-a" d="' + d + '" stroke="' + color + '" pathLength="1"/>' + dots + xl);
    var tip = $('.tip', el), svg = $('svg', el);
    $$('circle', el).forEach(function (c) {
      c.addEventListener('mouseenter', function () { var i = +c.getAttribute('data-i'), r = svg.getBoundingClientRect(), s = r.width / W; tip.textContent = labels[i] + ': ' + vals[i]; tip.style.left = (pts[i][0] * s - tip.offsetWidth / 2) + 'px'; tip.style.top = (pts[i][1] * s - 40) + 'px'; tip.style.opacity = 1; });
      c.addEventListener('mouseleave', function () { tip.style.opacity = 0; });
    });
  };
  NH.bars = function (el, rows, color) {
    if (!el || !rows) return;
    color = color || 'var(--pri)';
    var mx = Math.max.apply(null, rows.map(function (r) { return r[1]; }).concat([1]));
    el.innerHTML = rows.map(function (r) { return '<div style="margin:10px 0"><div style="display:flex;justify-content:space-between;font-size:12px;gap:10px"><span style="font-weight:700;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(r[0]) + '</span><span style="color:var(--mut)">' + r[1] + '</span></div><div style="height:8px;border-radius:99px;background:var(--hov);margin-top:4px;overflow:hidden"><div style="height:100%;width:' + (r[1] / mx * 100) + '%;background:' + color + ';border-radius:99px;transition:width .8s cubic-bezier(.4,0,.2,1)"></div></div></div>'; }).join('');
  };
  NH.donut = function (el, rows) {
    if (!el || !rows) return;
    var cols = ['var(--pri)', '#7B3FE4', 'var(--grn)', 'var(--org)', 'var(--cy)'], tot = rows.reduce(function (a, r) { return a + r[1]; }, 0), R = 52, C = 2 * Math.PI * R, off = 0, s = '';
    rows.forEach(function (r, i) { var len = tot ? r[1] / tot * C : 0; s += '<circle cx="70" cy="70" r="' + R + '" fill="none" stroke="' + cols[i % 5] + '" stroke-width="16" stroke-dasharray="' + len + ' ' + (C - len) + '" stroke-dashoffset="' + (-off) + '" transform="rotate(-90 70 70)"/>'; off += len; });
    if (!tot) s = '<circle cx="70" cy="70" r="' + R + '" fill="none" stroke="var(--hov)" stroke-width="16"/>';
    el.innerHTML = '<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap"><svg viewBox="0 0 140 140" style="width:140px;height:140px;flex:none">' + s + '<text x="70" y="68" text-anchor="middle" style="font:800 20px var(--font);fill:var(--tx)">' + tot + '</text><text x="70" y="84" text-anchor="middle">total</text></svg><div style="flex:1;min-width:120px">' + rows.map(function (r, i) { return '<div class="lg-row"><i style="background:' + cols[i % 5] + '"></i>' + esc(r[0]) + '<span>' + r[1] + '</span></div>'; }).join('') + '</div></div>';
  };
  var CL = ['var(--pri)', '#9DB6FF', 'var(--cy)'];
  NH.multi = function (el, labels, series, opts) {
    if (!el || !labels || !labels.length) return;
    opts = opts || {}; var W = 620, H = opts.h || 240, L = 38, B = 26, T = 10, R = 10, n = labels.length, all = [];
    series.forEach(function (s) { all = all.concat(s.vals); });
    var mx = opts.pct ? 100 : Math.max.apply(null, all.concat([4])), step = opts.pct ? 25 : Math.ceil(mx / 4); mx = step * 4;
    var X = function (i) { return L + (W - L - R) * (n === 1 ? .5 : i / (n - 1)); }, Y = function (v) { return T + (H - T - B) * (1 - v / mx); }, g = '';
    for (var k = 0; k <= 4; k++) { var yv = step * k; g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + (opts.pct ? '%' : '') + '</text>'; }
    var every = Math.max(1, Math.ceil(n / 6)), xl = labels.map(function (t, i) { return i % every ? '' : '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(t) + '</text>'; }).join(''), paths = '';
    series.forEach(function (s, si) {
      var c = s.color || CL[si % 3], p = s.vals.map(function (v, i) { return [X(i), Y(v)]; }), d = 'M' + p[0][0] + ',' + p[0][1];
      for (var i = 1; i < n; i++) { var a = p[i - 1], b = p[i], m = (a[0] + b[0]) / 2; d += ' C' + m + ',' + a[1] + ' ' + m + ',' + b[1] + ' ' + b[0] + ',' + b[1]; }
      paths += '<path class="line-a" d="' + d + '" stroke="' + c + '" pathLength="1" style="stroke-width:' + (si ? 2 : 2.6) + '"/>';
    });
    var lg = series.length > 1 || opts.legend ? '<div class="lgd">' + series.map(function (s, i) { return '<span><i style="background:' + (s.color || CL[i % 3]) + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' : '';
    el.innerHTML = lg + svgNS(W, H, g + paths + xl);
  };
  NH.gbars = function (el, labels, series) {
    if (!el || !labels || !labels.length) return;
    var W = 620, H = 250, L = 34, B = 26, T = 10, R = 8, all = []; series.forEach(function (s) { all = all.concat(s.vals); });
    var mx = Math.max.apply(null, all.concat([4])), step = Math.ceil(mx / 4); mx = step * 4;
    var Y = function (v) { return T + (H - T - B) * (1 - v / mx); }, g = '', n = labels.length, cw = (W - L - R) / n, bw = Math.min(14, cw / (series.length + 1.2));
    for (var k = 0; k <= 4; k++) { var yv = step * k; g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + '</text>'; }
    labels.forEach(function (lb, i) {
      var x0 = L + cw * i + cw / 2 - bw * series.length / 2 - (series.length - 1) * 1.5;
      series.forEach(function (s, si) { var v = s.vals[i], x = x0 + si * (bw + 3); g += '<rect x="' + x + '" y="' + Y(v) + '" width="' + bw + '" height="' + (H - B - Y(v)) + '" rx="3" fill="' + (s.color || CL[si % 3]) + '"><title>' + esc(s.name) + ' ' + esc(lb) + ': ' + v + '</title></rect>'; });
      g += '<text x="' + (L + cw * i + cw / 2) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(lb) + '</text>';
    });
    el.innerHTML = '<div class="lgd">' + series.map(function (s, i) { return '<span><i style="background:' + (s.color || CL[i % 3]) + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' + svgNS(W, H, g);
  };
  NH.gauge = function (el, pct) {
    if (!el) return;
    var R = 50, C = Math.PI * R, len = C * Math.max(0, Math.min(100, pct)) / 100;
    el.innerHTML = '<svg viewBox="0 0 130 78" style="width:150px;display:block;margin:6px auto"><path d="M15,68 A50,50 0 0 1 115,68" fill="none" stroke="var(--hov)" stroke-width="14" stroke-linecap="round"/><path d="M15,68 A50,50 0 0 1 115,68" fill="none" stroke="var(--pri)" stroke-width="14" stroke-linecap="round" stroke-dasharray="' + len + ' ' + C + '"/><text x="65" y="66" text-anchor="middle" style="font:800 18px var(--font);fill:var(--tx)">' + pct + '%</text></svg>';
  };
  NH.spark = function (el, vals) {
    if (!el || !vals || !vals.length) return;
    var mx = Math.max.apply(null, vals.concat([1])), w = 100 / vals.length;
    el.innerHTML = '<svg viewBox="0 0 100 40" preserveAspectRatio="none" style="width:100%;height:56px;display:block">' + vals.map(function (v, i) { var h = Math.max(2, v / mx * 38); return '<rect x="' + (i * w + w * .2) + '" y="' + (40 - h) + '" width="' + w * .6 + '" height="' + h + '" rx="1.2" fill="' + (i % 2 ? '#9DB6FF' : 'var(--pri)') + '"/>'; }).join('') + '</svg>';
  };
})();
