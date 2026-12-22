/* Admin dashboard behaviour (vanilla JS) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var body = document.body, BASE = body.getAttribute('data-base') || '', CSRF = body.getAttribute('data-csrf') || '';

  // ---- safe HTML helpers (no innerHTML assignments anywhere in this file)
  var ALLOW = { p: [], br: [], strong: [], b: [], em: [], i: [], u: [], s: [], ul: [], ol: [], li: [], h2: [], h3: [], h4: [], blockquote: [], hr: [],
    a: ['href', 'title', 'target', 'rel'], img: ['src', 'alt', 'width', 'height'], table: [], thead: [], tbody: [], tfoot: [], tr: [], caption: [],
    th: ['colspan', 'rowspan', 'scope'], td: ['colspan', 'rowspan'], figure: [], figcaption: [], span: [], div: [], sup: [], sub: [] };
  var DROP = 'script style iframe object embed form input button textarea select svg math link meta base noscript template frame frameset applet'.split(' ');
  function okUrl(v, img, dataImg) {
    var p = String(v).replace(/[\u0000-\u0020]+/g, ''), m = /^([a-z][a-z0-9+.\-]*):/i.exec(p);
    if (img && dataImg && /^data:image\/(png|jpe?g|gif);base64,[a-z0-9+\/=]+$/i.test(p)) return true; /* preview of a Word file only */
    return !p ? false : (m ? (img ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel']).indexOf(m[1].toLowerCase()) > -1 : true);
  }
  /* Same allow-list as the server (app/lib/sanitize.php): the server stays the authority, this is defence in depth. */
  function scrub(node, dataImg) {
    Array.prototype.slice.call(node.childNodes).forEach(function (c) {
      if (c.nodeType === 3) return;
      if (c.nodeType !== 1) { node.removeChild(c); return; }
      var t = c.tagName.toLowerCase();
      if (DROP.indexOf(t) > -1) { node.removeChild(c); return; }
      scrub(c, dataImg);
      if (!ALLOW[t]) { while (c.firstChild) node.insertBefore(c.firstChild, c); node.removeChild(c); return; }
      Array.prototype.slice.call(c.attributes).forEach(function (a) {
        var n = a.name.toLowerCase();
        if (ALLOW[t].indexOf(n) < 0) { c.removeAttribute(a.name); return; }
        if ((n === 'href' || n === 'src') && !okUrl(a.value, n === 'src', dataImg)) c.removeAttribute(a.name);
        if (n === 'target' && a.value !== '_blank') c.removeAttribute(a.name);
      });
      if (t === 'a' && c.getAttribute('target') === '_blank') c.setAttribute('rel', 'noopener noreferrer');
    });
  }
  /* Replace the children of el with parsed markup. Parsing happens in an inert document; clean = true applies the allow-list. */
  function setHtml(el, markup, clean, dataImg) {
    var doc = new DOMParser().parseFromString('<!doctype html><body>' + markup, 'text/html');
    if (clean) scrub(doc.body, dataImg);
    el.replaceChildren.apply(el, Array.prototype.slice.call(doc.body.childNodes));
  }

  // mobile sidebar
  var sb = $('[data-side-toggle]');
  if (sb) sb.addEventListener('click', function () { var o = body.classList.toggle('side-open'); sb.setAttribute('aria-expanded', o ? 'true' : 'false'); });

  // confirm before destructive actions
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  // texts & labels: live filter, per-row reset, changed marker
  (function () {
    var q = $('[data-lbl-filter]');
    if (!q) return;
    var rows = $$('[data-lbl-row]'), groups = $$('[data-lbl-group]'), none = document.getElementById('lbl-none'), count = document.getElementById('lbl-count');
    function mark(r) {
      var i = $('[data-lbl-input]', r);
      r.classList.toggle('is-changed', i.value.trim() !== '' && i.value.trim() !== i.getAttribute('placeholder'));
    }
    function tally() {
      var n = rows.filter(function (r) { return r.classList.contains('is-changed'); }).length;
      if (count) count.textContent = n + ' changed from the default';
    }
    function filter() {
      var t = q.value.trim().toLowerCase(), any = false;
      rows.forEach(function (r) { var hit = !t || r.getAttribute('data-search').indexOf(t) !== -1 || $('[data-lbl-input]', r).value.toLowerCase().indexOf(t) !== -1; r.hidden = !hit; if (hit) any = true; });
      groups.forEach(function (g) {
        var vis = $$('[data-lbl-row]', g).some(function (r) { return !r.hidden; });
        g.hidden = !vis;
        if (t && vis) g.open = true;
      });
      if (none) none.hidden = any;
    }
    q.addEventListener('input', filter);
    rows.forEach(function (r) {
      mark(r);
      var i = $('[data-lbl-input]', r);
      i.addEventListener('input', function () { mark(r); tally(); });
      $('[data-lbl-reset]', r).addEventListener('click', function () { i.value = ''; mark(r); tally(); i.focus(); });
    });
    tally();
  })();

  // settings tabs
  $$('[data-tabs]').forEach(function (t) {
    $$('button', t).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('button', t).forEach(function (x) { x.classList.remove('on'); x.setAttribute('aria-selected', 'false'); });
        $$('.tabpane').forEach(function (p) { p.hidden = true; });
        b.classList.add('on'); b.setAttribute('aria-selected', 'true'); document.getElementById(b.getAttribute('data-tab')).hidden = false;
      });
    });
    // a link such as /admin/settings#home-page opens that tab (on load and when only the #part changes)
    var fromHash = function () {
      var want = ''; try { want = decodeURIComponent((location.hash || '').slice(1)); } catch (e) { return; }
      if (want) $$('button[data-key]', t).forEach(function (b) { if (b.getAttribute('data-key') === want) b.click(); });
    };
    fromHash(); window.addEventListener('hashchange', fromHash);
  });

  // select-all checkbox
  $$('[data-check-all]').forEach(function (c) { c.addEventListener('change', function () { $$('input[name="ids[]"]').forEach(function (i) { i.checked = c.checked; }); }); });

  // copy link buttons
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var u = location.origin + b.getAttribute('data-copy'), done = function () { var t = b.textContent; b.textContent = 'Copied!'; setTimeout(function () { b.textContent = t; }, 1400); };
      if (navigator.clipboard) navigator.clipboard.writeText(u).then(done); else { window.prompt('Copy this link:', u); }
    });
  });

  // ---- upload helper
  function upload(url, file, cb) {
    var fd = new FormData(); fd.append('file', file); fd.append('_csrf', CSRF);
    fetch(BASE + url, { method: 'POST', body: fd, headers: { 'X-CSRF': CSRF, Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Upload failed (server error).' }; }); })
      .then(cb).catch(function () { cb({ ok: false, error: 'Network error.' }); });
  }

  // ---- media picker (modal)
  var dlg = null, pickCb = null, picked = null;
  function ensurePicker() {
    if (dlg) return dlg;
    dlg = document.createElement('dialog'); dlg.className = 'picker';
    setHtml(dlg, '<header><h2>Choose an image</h2><div><label class="btn small">Upload new<input type="file" accept="image/*" multiple hidden></label> <button type="button" class="btn small ghost" data-x>Close</button></div></header>' +
      '<div class="body"><p class="status" role="status"></p><ul class="picker-grid"></ul><p><button type="button" class="btn small ghost" data-more hidden>Load more</button></p></div>');
    document.body.appendChild(dlg);
    var grid = $('.picker-grid', dlg), st = $('.status', dlg), more = $('[data-more]', dlg), page = 1;
    var add = function (m, prepend) {
      var li = document.createElement('li'), b = document.createElement('button'), im = document.createElement('img');
      b.type = 'button'; b.title = m.title; im.src = m.thumb; im.alt = m.title; b.appendChild(im); li.appendChild(b);
      b.addEventListener('click', function () { dlg.close(); if (pickCb) pickCb(m); });
      prepend ? grid.insertBefore(li, grid.firstChild) : grid.appendChild(li);
    };
    var load = function () {
      st.textContent = 'Loading…';
      fetch(BASE + '/admin/media/list?kind=image&page=' + page, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        d.items.forEach(function (m) { add(m); }); more.hidden = !d.more; st.textContent = grid.children.length ? '' : 'No images yet – use “Upload new”.';
      }).catch(function () { st.textContent = 'Could not load images.'; });
    };
    more.addEventListener('click', function () { page++; load(); });
    $('[data-x]', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    $('input[type=file]', dlg).addEventListener('change', function (e) {
      var files = Array.prototype.slice.call(e.target.files), n = 0; e.target.value = '';
      st.textContent = 'Uploading…';
      files.forEach(function (f) { upload('/admin/media/upload', f, function (r) { n++; if (r.ok) add(r, true); else st.textContent = r.error; if (n === files.length && r.ok) st.textContent = 'Uploaded. Click an image to use it.'; }); });
    });
    dlg._load = load; return dlg;
  }
  function openPicker(cb) {
    var d = ensurePicker(); pickCb = cb;
    if (!d._loaded) { d._loaded = true; d._load(); }
    d.showModal();
  }

  // image fields
  $$('[data-imgfield]').forEach(function (w) {
    var input = $('input[type=hidden]', w), prev = $('.imgprev', w);
    $('[data-pick]', w).addEventListener('click', function () {
      openPicker(function (m) { input.value = m.url; var im = document.createElement('img'); im.alt = ''; im.src = m.thumb; prev.replaceChildren(im); });
    });
    $('[data-clear]', w).addEventListener('click', function () { input.value = ''; var sp = document.createElement('span'); sp.textContent = 'No image'; prev.replaceChildren(sp); });
  });

  // file fields (documents/attachments) – delegated so cloned rows work
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-upload]'); if (!b) return;
    var w = b.closest('[data-filefield]'), fi = $('input[type=file]', w), txt = $('input[type=text]', w);
    fi.onchange = function () {
      var f = fi.files[0]; if (!f) return; var old = b.textContent; b.textContent = 'Uploading…'; b.disabled = true;
      upload('/admin/media/upload-doc', f, function (r) {
        b.textContent = old; b.disabled = false; fi.value = '';
        if (r.ok) { txt.value = r.url; var t = w.closest('.att-row,.form'); var ti = t && t.querySelector('input[name="att_title[]"],input[name=title]'); if (ti && !ti.value) ti.value = r.title; }
        else window.alert(r.error || 'Upload failed');
      });
    };
    fi.click();
  });

  // repeaters (pairs / attachments)
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-add]');
    if (a) { var w = a.closest('[data-pairs]'), t = $('template', w); $('.pair-rows', w).appendChild(t.content.cloneNode(true)); var last = $('.pair-rows', w).lastElementChild; var i = last && last.querySelector('input'); if (i) i.focus(); return; }
    var r = e.target.closest && e.target.closest('[data-remove]');
    if (r) { var row = r.closest('.pair,.att-row'); if (row) row.remove(); }
  });

  // ---- exam result form: rows + live totals
  var rf = $('[data-result-form]');
  if (rf && !rf.getAttribute('data-rc')) {
    var mx = { i: +rf.getAttribute('data-mi'), e: +rf.getAttribute('data-me'), p: +rf.getAttribute('data-mp') };
    var rows = $('[data-rows]', rf), tpl = $('[data-row-tpl]', rf);
    var grade = function (p) { return p >= 91 ? 'A1' : p >= 81 ? 'A2' : p >= 71 ? 'B1' : p >= 61 ? 'B2' : p >= 51 ? 'C1' : p >= 41 ? 'C2' : p >= 40 ? 'D' : p >= 31 ? 'E1' : 'E2'; };
    var calc = function () {
      var sum = 0, max = 0;
      $$('.srow', rows).forEach(function (r) {
        var t = 0, rm = 0, has = ($('[name="s_name[]"]', r).value || '').trim() !== '';
        $$('input[data-m]', r).forEach(function (i) {
          var k = i.getAttribute('data-m'), blank = i.value.trim() === '';
          if (blank && k !== 'e') { return; } /* Internal / Practical left empty = the subject has none: no marks, no maximum */
          var v = Math.max(0, parseFloat(i.value) || 0), m = mx[k]; if (m > 0) v = Math.min(v, m); t += v; rm += m;
        });
        $('[data-tot]', r).textContent = +t.toFixed(2); if (has) { sum += t; max += rm; }
      });
      var pct = max ? sum / max * 100 : 0;
      $('[data-overall]', rf).textContent = +sum.toFixed(2) + (max ? ' / ' + max : '');
      $('[data-pct]', rf).textContent = max ? '(' + pct.toFixed(2) + '% – grade ' + grade(pct) + ')' : '';
    };
    rf.addEventListener('input', calc);
    $('[data-add-row]', rf).addEventListener('click', function () { rows.appendChild(tpl.content.cloneNode(true)); var l = rows.lastElementChild; $('input', l).focus(); calc(); });
    rows.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-row]'); if (b && $$('.srow', rows).length > 1) { b.closest('.srow').remove(); calc(); } });
    calc();
  }


  // ---- exam result form with marking schemes (mirror of app/lib/resultcalc.php: keep the two in step)
  if (rf && rf.getAttribute('data-rc')) {
    var RC = JSON.parse(rf.getAttribute('data-rc'));
    var rowsE = $('[data-rows]', rf), tplE = $('[data-row-tpl]', rf);
    var mxc = { int: +rf.getAttribute('data-mi'), ext: +rf.getAttribute('data-me'), prac: +rf.getAttribute('data-mp') };
    var ROMAN = { i: 1, ii: 2, iii: 3, iv: 4, v: 5, vi: 6, vii: 7, viii: 8, ix: 9, x: 10, xi: 11, xii: 12 };
    var words = function (s) { return String(s == null ? '' : s).toLowerCase().match(/[\p{L}\p{N}]+/gu) || []; };
    var classKey = function (c) {
      var t = words(c).filter(function (w) { return ['class', 'std', 'standard', 'grade', 'cl'].indexOf(w) < 0; });
      if (t.length) { var f = t[0].replace(/^(\d+)(?:st|nd|rd|th)$/, '$1'); t[0] = ROMAN[f] !== undefined ? String(ROMAN[f]) : f; }
      return t.join(' ');
    };
    var subjKey = function (s) { return words(s).join(' '); };
    var low = function (s) { return String(s == null ? '' : s).trim().toLowerCase(); };
    var pick = function (rules, cls, code, name, term, year) {
      var ck = classKey(cls), keys = [subjKey(name), subjKey(code)].filter(function (x) { return x !== ''; }), best = null, bs = -1;
      term = low(term); year = low(year);
      rules.forEach(function (r) {
        var rk = r.class_key, sk = r.subject_key, rt = low(r.term), ry = low(r.year);
        if (!(rk === '' || ck === rk || (ck + ' ').indexOf(rk + ' ') === 0) || (sk !== '' && keys.indexOf(sk) < 0) || (rt !== '' && rt !== term) || (ry !== '' && ry !== year)) { return; }
        var sc = (sk !== '' ? 8 : 0) + (rk !== '' ? 4 : 0) + (ry !== '' ? 2 : 0) + (rt !== '' ? 1 : 0) + (rk !== '' ? rk.split(' ').length / 100 : 0);
        if (sc > bs || (sc === bs && (r.sort_order < best.sort_order || (r.sort_order === best.sort_order && r.id < best.id)))) { best = r; bs = sc; }
      });
      return best;
    };
    var cc = function (v) { return Math.round(v * 100); };
    var parse = function (raw) {
      var t = String(raw == null ? '' : raw).trim();
      if (t === '' || /^(?:[-\u2010-\u2015\u2212]+|n\.?\/?a\.?|nil)$/i.test(t)) { return { v: null, abs: false, err: null }; }
      if (/^(?:ab|abs|absent)\.?$/i.test(t)) { return { v: null, abs: true, err: null }; }
      var n = t.replace(/,/g, '.');
      if (!/^\d+(?:\.\d+)?$/.test(n)) { return { v: null, abs: false, err: 'not a number' }; }
      return { v: cc(parseFloat(n)), abs: false, err: null };
    };
    var fmt = function (c) { return c === null ? '' : String(+(c / 100).toFixed(2)); };
    var grade = function (t, m) { if (m <= 0) { return ''; } for (var i = 0; i < RC.scale.length; i++) { if (t * 100 >= RC.scale[i][0] * m) { return RC.scale[i][1]; } } return 'E2'; };
    var legacyGrade = function (p) { return p >= 91 ? 'A1' : p >= 81 ? 'A2' : p >= 71 ? 'B1' : p >= 61 ? 'B2' : p >= 51 ? 'C1' : p >= 41 ? 'C2' : p >= 40 ? 'D' : p >= 31 ? 'E1' : 'E2'; };
    var COMPS = ['internal', 'external', 'practical'];
    var status = function (ext, abs, min) { return abs ? 'absent' : ext === null ? 'pending' : (min !== null && ext < min) ? 'below' : 'ok'; };
    var calcPhased = function (g, i) {
      var ab = i.absent, e1 = (ab & 1) ? null : i.p1_ext, e2 = (ab & 2) ? null : i.p2_ext, io = g.int_on;
      var i1 = io ? i.p1_int : null, i2 = io ? i.p2_int : null;
      var m1 = g.p1.min === null ? null : cc(g.p1.min), m2 = g.p2.min === null ? null : cc(g.p2.min);
      var s1 = status(e1, !!(ab & 1), m1), s2 = status(e2, !!(ab & 2), m2), c2 = s2 === 'ok';
      var tot = (e1 || 0) + (c2 ? e2 : 0), inn = (io && (i1 !== null || (c2 && i2 !== null))) ? (i1 || 0) + (c2 ? (i2 || 0) : 0) : null, gt = tot + (inn || 0);
      var max = cc(g.p1.ext) + cc(g.p2.ext) + (i1 !== null ? cc(g.p1.int) : 0) + (i2 !== null ? cc(g.p2.int) : 0);
      var fail = s1 === 'below' || s1 === 'absent' || s2 === 'below' || s2 === 'absent';
      var wait = s1 === 'pending' || s2 === 'pending';
      var notes = [];
      if (s1 === 'below' || s1 === 'absent') { notes.push(s1 === 'absent' ? 'Absent in Phase I' : 'Phase I below the pass mark'); }
      if (s2 === 'below' || s2 === 'absent') { notes.push('Phase II not counted (' + (s2 === 'absent' ? 'absent' : 'below the pass mark') + ')'); }
      if (s1 === 'pending' || s2 === 'pending') { notes.push('Phase ' + (s1 === 'pending' ? 'I' : 'II') + ' not entered yet'); }
      var out = fail ? 'FAIL' : wait ? 'AWAIT' : 'PASS';
      return { total: gt, max: max, outcome: out, fg: g.fail_grade || '', grade: fail ? (g.fail_grade || 'FAIL') : wait ? '' : grade(gt, max), detail: 'Tot ' + fmt(tot) + (inn === null ? '' : ' · IN ' + fmt(inn)) + (notes.length ? ' · ' + notes.join('; ') : '') };
    };
    var calcSimple = function (g, i) {
      var ab = i.absent, total = 0, max = 0, fail = false, wait = false, rule = g.pass_pct !== null, notes = [];
      COMPS.forEach(function (k) {
        var c = g.c[k]; if (!c.on) { return; }
        var v = (k === 'external' && (ab & 1)) ? null : i[k];
        if (k === 'external' && (ab & 1)) { fail = true; notes.push('Absent'); }
        var cm = cc(c.max);
        if (v === null) {
          if (c.req) { max += cm; if (!(k === 'external' && (ab & 1))) { wait = true; notes.push(c.label + ' not entered yet'); } }
          if (c.min !== null) { rule = true; }
          return;
        }
        total += v; max += cm;
        if (c.min !== null) { rule = true; if (v < cc(c.min)) { fail = true; notes.push(c.label + ' below the pass mark'); } }
      });
      if (!fail && !wait && max === 0) { wait = true; notes.push('No marks entered yet'); }
      if (!fail && !wait && g.pass_pct !== null && max > 0 && total * 100 < Math.round(g.pass_pct * 100) * max / 100) { fail = true; notes.push('Below the overall pass mark'); }
      var out = fail ? 'FAIL' : wait ? 'AWAIT' : (rule ? 'PASS' : '');
      return { total: total, max: max, outcome: out, fg: g.fail_grade || '', grade: fail ? (g.fail_grade || 'FAIL') : wait ? '' : grade(total, max), detail: notes.join('; ') };
    };
    var SLOTS = { phased: { p1e: 'p1_ext', p1i: 'p1_int', p2e: 'p2_ext', p2i: 'p2_int' }, simple: { int: 'internal', ext: 'external', prac: 'practical' } };
    var rowCfg = function (r) {
      var sel = $('[name="s_scheme[]"]', r).value;
      if (sel === 'keep') { var a = r.getAttribute('data-cfg'); return a ? JSON.parse(a) : null; }
      if (!RC.on || sel === '0') { return null; }
      if (/^\d+$/.test(sel) && +sel > 0) { return RC.schemes[sel] ? RC.schemes[sel].cfg : null; }
      var rule = pick(RC.rules, $('[name="class"]', rf).value, $('[name="s_code[]"]', r).value, $('[name="s_name[]"]', r).value, $('[name="term"]', rf).value, $('[name="year"]', rf).value);
      return rule && rule.scheme_id > 0 && RC.schemes[rule.scheme_id] ? RC.schemes[rule.scheme_id].cfg : null;
    };
    var BADGE = { PASS: 'ok', FAIL: 'bad', AWAIT: 'warn', '': 'info' };
    var update = function () {
      var all = [], anyScheme = false, sumL = 0, maxL = 0;
      $$('.srow', rowsE).forEach(function (r) {
        var cfg = rowCfg(r), has = ($('[name="s_name[]"]', r).value || '').trim() !== '', kind = cfg ? cfg.kind : 'classic';
        var inputs = {}; $$('input[data-m]', r).forEach(function (i) { inputs[i.getAttribute('data-m')] = i; });
        $$('[data-set]', r).forEach(function (d) { d.hidden = !(kind === 'phased' ? d.getAttribute('data-set') === 'phased' : d.getAttribute('data-set') === 'simple'); });
        var tot = $('[data-tot]', r), out = $('[data-out]', r), det = $('[data-detail]', r), res = null, errs = [];
        // labels, visibility and maxima of the boxes
        var lab = function (slot, text, on) { var inp = inputs[slot], l = inp.closest('label'); $('[data-l]', l).textContent = text; l.hidden = !on; inp.setAttribute('data-max', ''); };
        if (kind === 'phased') {
          var P = { p1e: ['P-I Ext', cfg.p1.ext], p1i: ['P-I Int', cfg.p1.int], p2e: ['P-II Ext', cfg.p2.ext], p2i: ['P-II Int', cfg.p2.int] };
          Object.keys(P).forEach(function (s) { lab(s, P[s][0] + ' /' + P[s][1], !(s.charAt(2) === 'i' && !cfg.int_on)); inputs[s].setAttribute('data-max', String(cc(P[s][1]))); });
        } else if (kind === 'simple') {
          var M = { int: 'internal', ext: 'external', prac: 'practical' };
          Object.keys(M).forEach(function (s) { var c = cfg.c[M[s]]; lab(s, c.label + (c.on ? ' /' + c.max : ''), c.on); inputs[s].setAttribute('data-max', c.on ? String(cc(c.max)) : ''); });
        } else {
          [['int', 'Internal', mxc.int], ['ext', 'External', mxc.ext], ['prac', 'Practical', mxc.prac]].forEach(function (x) { lab(x[0], x[1] + ' /' + x[2], true); });
        }
        if (kind === 'classic') {
          var t = 0, rm = 0;
          ['int', 'ext', 'prac'].forEach(function (s) {
            var inp = inputs[s], blank = inp.value.trim() === '', m = mxc[s]; if (blank && s !== 'ext') { return; }
            var v = Math.max(0, parseFloat(inp.value) || 0); if (m > 0) { v = Math.min(v, m); } t += v; rm += m;
          });
          tot.textContent = +t.toFixed(2); out.hidden = true; det.textContent = '';
          if (has) { sumL += t; maxL += rm; all.push({ total: cc(t), max: cc(rm), outcome: '' }); }
        } else {
          var inp = {}, ab = 0;
          Object.keys(SLOTS[kind]).forEach(function (s) {
            var k = SLOTS[kind][s], p = parse(inputs[s].value), mxv = inputs[s].getAttribute('data-max');
            inputs[s].removeAttribute('aria-invalid');
            if (p.err) { errs.push(inputs[s].closest('label').textContent.replace(/\s*\/.*$/, '') + ': enter a number, AB or leave empty'); inputs[s].setAttribute('aria-invalid', 'true'); }
            if (p.abs) { if (s === 'p2e') { ab |= 2; } else if (s === 'p1e' || s === 'ext') { ab |= 1; } else { errs.push('AB only in External boxes'); inputs[s].setAttribute('aria-invalid', 'true'); } }
            if (p.v !== null && mxv !== '' && p.v > +mxv) { errs.push(inputs[s].closest('label').textContent.replace(/\s*\/.*$/, '') + ': ' + fmt(p.v) + ' is above ' + fmt(+mxv)); inputs[s].setAttribute('aria-invalid', 'true'); }
            inp[k] = p.v;
          });
          inp.absent = ab; anyScheme = true;
          res = kind === 'phased' ? calcPhased(cfg, inp) : calcSimple(cfg, inp);
          tot.textContent = fmt(res.total) + ' / ' + fmt(res.max);
          var label = res.outcome === 'AWAIT' ? 'Awaited' : res.grade;
          out.hidden = label === ''; out.textContent = label; out.className = 'badge ' + (BADGE[res.outcome] || 'info');
          det.textContent = errs.length ? errs.join('. ') : res.detail; det.className = 'small ' + (errs.length ? 'err-t' : 'muted');
          if (has) { all.push({ total: res.total, max: res.max, outcome: res.outcome }); }
        }
      });
      var ov = $('[data-overall]', rf), pc = $('[data-pct]', rf), oo = $('[data-overall-out]', rf);
      if (!anyScheme) {
        var pct = maxL ? sumL / maxL * 100 : 0;
        ov.textContent = +sumL.toFixed(2) + (maxL ? ' / ' + maxL : '');
        pc.textContent = maxL ? '(' + pct.toFixed(2) + '% – grade ' + legacyGrade(pct) + ')' : ''; oo.hidden = true; return;
      }
      var T = 0, MX = 0, F = false, W = false, P = false, FG = {};
      all.forEach(function (s) { T += s.total; MX += s.max; F = F || s.outcome === 'FAIL'; W = W || s.outcome === 'AWAIT'; P = P || s.outcome === 'PASS'; if (s.outcome === 'FAIL') { FG[s.fg || ''] = 1; } });
      var fgk = Object.keys(FG);
      var oc = F ? 'FAIL' : W ? 'AWAIT' : P ? 'PASS' : '', og = F ? ((fgk.length === 1 && fgk[0]) || 'FAIL') : W ? '' : grade(T, MX);
      ov.textContent = fmt(T) + (MX ? ' / ' + fmt(MX) : '');
      pc.textContent = MX ? '(' + (T / MX * 100).toFixed(2) + '%)' : '';
      oo.hidden = (oc === 'AWAIT' ? 'Awaited' : og) === ''; oo.textContent = oc === 'AWAIT' ? 'Awaited' : og; oo.className = 'badge ' + (BADGE[oc] || 'info');
    };
    rf.addEventListener('input', update); rf.addEventListener('change', update);
    $('[data-add-row]', rf).addEventListener('click', function () { rowsE.appendChild(tplE.content.cloneNode(true)); var l = rowsE.lastElementChild; $('input', l).focus(); update(); });
    rowsE.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-row]'); if (b && $$('.srow', rowsE).length > 1) { b.closest('.srow').remove(); update(); } });
    update();
  }

  // marking scheme form: show the part that belongs to the chosen type
  var sf = $('[data-scheme-form]');
  if (sf) {
    var kinds = $$('input[name="kind"]', sf);
    var showKind = function () { var k = (kinds.filter(function (x) { return x.checked; })[0] || {}).value; if (!k) { return; } $$('[data-set]', sf).forEach(function (d) { d.hidden = d.getAttribute('data-set') !== k; }); };
    kinds.forEach(function (x) { x.addEventListener('change', showKind); });
    showKind();
  }
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-print]')) { window.print(); } });

  // media library multi upload
  var mu = $('[data-media-upload]');
  if (mu) {
    var inp = $('input[type=file]', mu), st = $('[data-status]', mu);
    inp.addEventListener('change', function () {
      var files = Array.prototype.slice.call(inp.files), done = 0, bad = 0; if (!files.length) return;
      st.textContent = 'Uploading 0/' + files.length + '…';
      files.forEach(function (f) {
        upload('/admin/media/upload', f, function (r) { done++; if (!r.ok) { bad++; window.alert(f.name + ': ' + r.error); } st.textContent = 'Uploading ' + done + '/' + files.length + '…'; if (done === files.length) location.reload(); });
      });
    });
  }

  // ---- rich text editor (TinyMCE 8, self-hosted in assets/vendor/tinymce; GPL-2.0-or-later)
  // The plain <textarea> stays in place until the editor is ready, so a failed load never loses the ability to edit or save.
  var rteWraps = $$('[data-rte]');
  if (rteWraps.length) {
    var tmBase = (body.getAttribute('data-assets') || (BASE + '/assets')) + '/vendor/tinymce', tmVer = body.getAttribute('data-v') || '1';
    var topbar = $('.topbar'), stickyOff = 0, narrow = window.innerWidth < 760;
    var palette = ['2C3B66', 'Navy', '1B2542', 'Dark navy', 'C8962E', 'Gold', '9B1C1C', 'Red', '14663A', 'Green', '1F1A1D', 'Black', '6F656B', 'Grey', 'FFFFFF', 'White'];
    var initEditors = function () {
      if (topbar && /sticky|fixed/.test(getComputedStyle(topbar).position)) stickyOff = topbar.offsetHeight;
      rteWraps.forEach(function (wrap) {
        var ta = $('textarea', wrap); if (!ta || !ta.id) return;
        var links = []; try { links = JSON.parse(wrap.getAttribute('data-links') || '[]'); } catch (x) { links = []; }
        window.tinymce.init({
          target: ta, license_key: 'gpl', base_url: tmBase, suffix: '.min', cache_suffix: '?v=' + tmVer,
          promotion: false, branding: false, resize: false, statusbar: true, elementpath: false, browser_spellcheck: true,
          skin: 'oxide', content_css: (body.getAttribute('data-assets') || (BASE + '/assets')) + '/css/editor-content.css?v=' + tmVer, content_style: 'body{margin:12px 14px}',
          plugins: 'lists advlist link autolink image table code charmap fullscreen searchreplace wordcount autoresize',
          menubar: 'edit insert format table', toolbar_mode: 'wrap', toolbar_sticky: !narrow, toolbar_sticky_offset: stickyOff,
          toolbar: narrow
            ? 'bold italic underline | bullist numlist | link image | forecolor | blocks | table | undo redo | fullscreen code'
            : 'blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | forecolor backcolor | fontfamily fontsize | strikethrough superscript subscript alignjustify outdent indent blockquote | removeformat | undo redo | fullscreen code',
          block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
          font_family_formats: 'Arial=arial,helvetica,sans-serif; Georgia=georgia,serif; Times New Roman=times new roman,times,serif; Verdana=verdana,geneva,sans-serif; Trebuchet MS=trebuchet ms,sans-serif; Courier New=courier new,courier,monospace',
          font_size_formats: '12px 14px 16px 18px 20px 24px 28px 32px 40px',
          color_map: palette, color_cols: 4, custom_colors: true,
          min_height: 380, max_height: 900, autoresize_bottom_margin: 16,
          valid_elements: 'p[style],br,strong/b[style],em/i[style],u[style],s/strike/del[style],ul[style],ol[style],li[style],h2[style],h3[style],h4[style],blockquote[style],hr,a[href|title|target|rel|style],img[src|alt|width|height|style],table[style],thead[style],tbody[style],tfoot[style],tr[style],caption[style],th[colspan|rowspan|scope|style],td[colspan|rowspan|style],figure[style],figcaption[style],span[style],div[style],sup[style],sub[style]',
          valid_styles: { '*': 'color,background-color,text-align,font-family,font-size,font-weight,font-style,text-decoration,padding-left,margin-left,margin-right,float,display,vertical-align,width,height,border-collapse' },
          formats: { underline: { inline: 'u', exact: true }, strikethrough: { inline: 's', exact: true } },
          convert_urls: false, relative_urls: false, remove_script_host: true, paste_data_images: false, paste_as_text: false,
          link_assume_external_targets: 'https', link_default_target: '', link_title: false, link_list: links,
          link_target_list: [{ title: 'Same tab', value: '' }, { title: 'New tab', value: '_blank' }],
          image_description: true, image_title: false, image_dimensions: false, image_caption: false, image_uploadtab: false,
          file_picker_types: 'image', automatic_uploads: false,
          file_picker_callback: function (cb, value, meta) { if (meta.filetype === 'image') openPicker(function (m) { cb(m.url, { alt: m.title && !/\.(jpe?g|png|gif|webp)$/i.test(m.title) ? m.title : '' }); }); },
          table_default_attributes: {}, table_default_styles: { width: '100%' }, table_header_type: 'section', table_appearance_options: false, table_advtab: false, table_cell_advtab: false, table_row_advtab: false,
          indent_use_margin: false, object_resizing: 'img', entity_encoding: 'raw', newline_behavior: 'block', forced_root_block: 'p',
          setup: function (ed) {
            var lb = document.querySelector('label[for="' + ta.id + '"]'); if (lb) lb.addEventListener('click', function (e) { e.preventDefault(); ed.focus(); });
            var form = ta.closest('form'); if (form) form.addEventListener('submit', function () { ed.save(); }, true);
            // keep the caret clear of the sticky admin bar + sticky editor toolbar when the browser scrolls it into view
            var pad = function () { var h = $('.tox-editor-header'); document.documentElement.style.scrollPaddingTop = (stickyOff + (!narrow && h ? h.offsetHeight : 0) + 16) + 'px'; };
            ed.on('init ResizeEditor ResizeWindow', pad); window.addEventListener('resize', pad);
          }
        });
      });
    };
    var sc = document.createElement('script'); sc.src = tmBase + '/tinymce.min.js?v=' + encodeURIComponent(tmVer); sc.onload = initEditors;
    sc.onerror = function () { rteWraps.forEach(function (w) { var n = document.createElement('p'); n.className = 'muted small'; n.textContent = 'The visual editor could not be loaded – you can still edit the HTML here.'; w.insertBefore(n, w.firstChild); }); };
    document.head.appendChild(sc);
  }
  // ---- sample text generator (Pages, News & Posts, Albums): readable placeholder title / summary / text instead of Lorem ipsum.
  // Neutral wording only – no names, dates, numbers or claims about the school. Output is built with textContent / escaped text.
  var sampleBox = $('[data-sample]');
  if (sampleBox) (function () {
    var BANK = {
      adj: ['quiet', 'careful', 'practical', 'unusual', 'steady', 'modest', 'bright', 'flexible', 'simple', 'honest', 'subtle', 'deliberate', 'open', 'patient', 'reliable', 'clever', 'gentle', 'sturdy', 'curious', 'measured', 'narrow', 'familiar', 'visible', 'temporary'],
      noun: ['process', 'idea', 'method', 'result', 'pattern', 'question', 'detail', 'approach', 'system', 'story', 'plan', 'habit', 'signal', 'structure', 'option', 'change', 'moment', 'answer', 'reason', 'effort', 'tool', 'step', 'record', 'balance', 'note', 'decision', 'example', 'direction', 'limit'],
      verb: ['build', 'shape', 'test', 'explain', 'support', 'record', 'simplify', 'move', 'check', 'connect', 'improve', 'follow', 'reveal', 'hold', 'change', 'guide', 'measure', 'replace', 'open', 'finish', 'describe', 'compare', 'reduce', 'protect', 'adjust', 'review', 'sort', 'carry'],
      adv: ['slowly', 'carefully', 'often', 'rarely', 'clearly', 'quietly', 'quickly', 'gradually', 'exactly', 'mostly'],
      place: ['near', 'beside', 'behind', 'under', 'around', 'across'],
      conn: ['Still,', 'In practice,', 'Even so,', 'For now,', 'As a result,', 'On the whole,', 'More often,', 'At the same time,', 'In most cases,', 'Put simply,', 'By contrast,']
    };
    var SENT = [
      'The {adj} {noun} {verb} the {noun}.',
      '{Conn} the {noun} sits {place} {a_adj} {noun}.',
      '{A_adj} {noun} {verb} {adv}.',
      'If the {noun} {verb}, the {noun} {verb} {adv}.',
      'We {verbBase} the {noun} {place} the {noun}.',
      'Most {nounPl} {verbBase} {adv} when the {noun} is {adj}.',
      'The {noun} is {adj}, and the {noun} is {adj}.',
      'Nobody {verb} the {noun} until the {noun} {verb}.',
      'The {noun} {verb} best when the {noun} stays {adj}.',
      'Every {adj} {noun} {verb} the {noun} {adv}.',
      'It helps when the {noun} {verb} the {noun}.',
      'The {noun} {verb} {adv}; the {noun} does the same.'
    ];
    var TOPIC_SENT = [
      'When it comes to {topic}, the {noun} {verb} {adv}.',
      'The {noun} matters for {topic}.',
      'In {topic}, the {noun} {verb} the {noun}.',
      '{Topic} calls for {a_adj} {noun}.',
      'Most of the {nounPl} around {topic} {verbBase} {adv}.',
      '{A_adj} {noun} helps with {topic}.'
    ];
    var TITLES = ['A Short Overview', 'The {Adj} {Noun}', 'Notes on the {Noun}', '{Noun} and {Noun}', '{A_adj} Look at the {Noun}'];
    var TOPIC_TITLES = ['{topic}: A Short Overview', '{topic}: The {Adj} {Noun}', 'Notes on {topic}', '{topic} in Practice', '{A_adj} Look at {topic}'];
    var SUMMARIES = ['A short summary of the {adj} {noun} and the {noun} behind it.', 'A short note on the {noun}, with a look at the {noun}.', 'An overview of the {noun} and how the {noun} {verb} {adv}.'];
    var TOPIC_SUMMARIES = ['A short summary of {topic}: the {adj} {noun} and the {noun} behind it.', 'A short note on {topic}, with a look at the {noun} and the {noun}.', 'What to know about {topic}: how the {noun} {verb} {adv}.'];
    var SMALL = { a: 1, an: 1, the: 1, and: 1, of: 1, at: 1, on: 1, in: 1, for: 1, to: 1, with: 1, or: 1 };

    var pick = function (a) { return a[Math.floor(Math.random() * a.length)]; };
    var cap = function (w) { return w.charAt(0).toUpperCase() + w.slice(1); };
    var article = function (w) { return /^(honest|hour|heir)/i.test(w) || (/^[aeiou]/i.test(w) && !/^(uni|use|eu)/i.test(w)) ? 'an' : 'a'; };
    var third = function (v) { return /[^aeiou]y$/.test(v) ? v.slice(0, -1) + 'ies' : /(s|sh|ch|x|z)$/.test(v) ? v + 'es' : v + 's'; };
    var plural = function (n) { return /(s|sh|ch|x|z)$/.test(n) ? n + 'es' : /[^aeiou]y$/.test(n) ? n.slice(0, -1) + 'ies' : n + 's'; };
    var fresh = function (bank, used) { var w, i = 0; do { w = pick(bank); } while (used[w] && ++i < 40); used[w] = 1; return w; };
    var esc = function (t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); };

    function fill(tpl, topic) {
      var used = {};
      return tpl.replace(/\{(\w+)\}/g, function (_, t) {
        switch (t) {
          case 'topic': return topic;
          case 'Topic': return cap(topic);
          case 'Conn': return pick(BANK.conn);
          case 'adj': return fresh(BANK.adj, used);
          case 'Adj': return cap(fresh(BANK.adj, used));
          case 'a_adj': var a = fresh(BANK.adj, used); return article(a) + ' ' + a;
          case 'A_adj': var b = fresh(BANK.adj, used); return cap(article(b)) + ' ' + b;
          case 'noun': return fresh(BANK.noun, used);
          case 'Noun': return cap(fresh(BANK.noun, used));
          case 'nounPl': return plural(fresh(BANK.noun, used));
          case 'verb': return third(fresh(BANK.verb, used));
          case 'verbBase': return fresh(BANK.verb, used);
          case 'adv': return fresh(BANK.adv, used);
          case 'place': return pick(BANK.place);
          default: return '';
        }
      });
    }
    function titleCase(s) {
      var prev = '';
      return s.split(' ').map(function (w, i) { var r = i > 0 && !/:$/.test(prev) && SMALL[w.toLowerCase()] ? w.toLowerCase() : cap(w); prev = w; return r; }).join(' ');
    }
    // up to `max` characters: whole sentences first, then a cut at a word boundary
    function fit(text, max, dot) {
      if (!max || text.length <= max) return text;
      var cut = text.slice(0, max), sp = cut.lastIndexOf(' ');
      cut = (sp > max * 0.5 ? cut.slice(0, sp) : cut).replace(/[\s,;:\-–.!?]+$/, '');
      return dot && cut.length < max ? cut + '.' : cut;
    }
    function makeTitle(topic, max) { return fit(titleCase(fill(pick(topic ? TOPIC_TITLES : TITLES), topic)), max, false); }
    function makeSummary(topic, max) {
      var t = fill(pick(topic ? TOPIC_SUMMARIES : SUMMARIES), topic);
      if (Math.random() < 0.5) { var more = t + ' ' + fill(pick(SENT), topic); if (!max || more.length <= max) t = more; }
      return fit(t, max, true);
    }
    function paragraph(topic, withTopic) {
      var n = 3 + Math.floor(Math.random() * 3), out = [], last = -1;
      for (var i = 0; i < n; i++) {
        var useTopic = topic && ((withTopic && i === 0) || Math.random() < 0.3), tpl;
        if (useTopic) tpl = pick(TOPIC_SENT);
        else { var k; do { k = Math.floor(Math.random() * SENT.length); } while (k === last); last = k; tpl = SENT[k]; }
        out.push(fill(tpl, topic));
      }
      return out.join(' ');
    }
    function makeBody(topic, count) {
      var html = [];
      for (var i = 0; i < count; i++) html.push('<p>' + esc(paragraph(topic, i === 0)) + '</p>');
      return html.join('\n');
    }

    var ids = {}; try { ids = JSON.parse(sampleBox.getAttribute('data-sample-map') || '{}'); } catch (x) { ids = {}; }
    var topicEl = $('#sample_topic'), nEl = $('#sample_n'), repEl = $('#sample_replace'), msg = $('[data-sample-msg]', sampleBox), go = $('[data-sample-go]', sampleBox);
    var bodyHtmlEmpty = function (h) { return !/<(img|table|iframe|video|hr)\b/i.test(h) && h.replace(/<[^>]*>|&nbsp;|\s+/g, '') === ''; };
    var edOf = function (el) { var ed = window.tinymce && window.tinymce.get && window.tinymce.get(el.id); return ed && ed.initialized ? ed : null; };
    var say = function (t) { if (msg) msg.textContent = t; };

    function run() {
      var topic = topicEl ? topicEl.value.replace(/[\u0000-\u001f\u007f<>]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 60) : '';
      var count = nEl ? Math.min(Math.max(parseInt(nEl.value, 10) || 1, 1), 5) : 0;
      if (nEl) nEl.value = count;
      var replace = !!(repEl && repEl.checked), done = [], skipped = 0;
      var put = function (key, label, make) {
        var el = ids[key] ? document.getElementById(ids[key]) : null; if (!el) return;
        var ed = key === 'body' ? edOf(el) : null;
        var cur = key === 'body' ? (ed ? ed.getContent() : el.value) : el.value;
        var empty = key === 'body' ? bodyHtmlEmpty(cur) : cur.trim() === '';
        if (!empty && !replace) { skipped++; return; }
        var v = make(el.maxLength > 0 ? el.maxLength : 0);
        if (key === 'body') { if (ed) { ed.undoManager.add(); ed.setContent(v); ed.undoManager.add(); ed.save(); } else { el.value = v; } }
        else el.value = v;
        el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
        done.push(label);
      };
      put('title', 'title', function (m) { return makeTitle(topic, m); });
      put('summary', 'summary', function (m) { return makeSummary(topic, m); });
      put('body', 'text', function () { return makeBody(topic, count); });
      say(done.length ? 'Filled: ' + done.join(', ') + '. Review it, then press Save.' : 'Nothing to fill – these boxes already have content. Tick “Replace what is already written” to overwrite.');
    }
    go.addEventListener('click', run);
    if (topicEl) topicEl.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); run(); } });
    if (nEl) nEl.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); run(); } });
  })();
  // ---- Word (.docx) import (Pages, News & posts): converts in the browser and fills the editor.
  // Engine: assets/js/vendor/docx-converter.js (BungAku-DXC + libraries), loaded only when a file is chosen. The server still cleans everything on Save.
  var docxBox = $('[data-docx]');
  if (docxBox) (function () {
    var MAX = 20 * 1024 * 1024, BAD = '#unsupported', EXT = { 'image/png': 'png', 'image/jpeg': 'jpg', 'image/gif': 'gif' };
    var ids = {}; try { ids = JSON.parse(docxBox.getAttribute('data-docx-map') || '{}'); } catch (x) { ids = {}; }
    var fileEl = $('[data-docx-file]', docxBox), msg = $('[data-docx-msg]', docxBox), res = $('[data-docx-result]', docxBox), prev = $('[data-docx-prev]', docxBox),
      notes = $('[data-docx-notes]', docxBox), notesSum = $('[data-docx-notes-sum]', docxBox), notesList = $('[data-docx-notes-list]', docxBox),
      modeEl = $('[data-docx-mode]', docxBox), fillEl = $('[data-docx-fill]', docxBox), go = $('[data-docx-go]', docxBox);
    var buf = null, conv = null, loading = null, busy = false, seq = 0;
    var say = function (t) { msg.textContent = t || ''; };
    var el = function (k) { return ids[k] ? document.getElementById(ids[k]) : null; };
    var edOf = function (e) { var ed = e && window.tinymce && window.tinymce.get && window.tinymce.get(e.id); return ed && ed.initialized ? ed : null; };
    var htmlEmpty = function (h) { return !/<(img|table|iframe|video|hr)\b/i.test(h) && h.replace(/<[^>]*>|&nbsp;|\s+/g, '') === ''; };
    var txt = function (n) { return (n.textContent || '').replace(/\s+/g, ' ').trim(); };
    var fire = function (e) { e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); };
    var unwrap = function (n) { while (n.firstChild) n.parentNode.insertBefore(n.firstChild, n); n.parentNode.removeChild(n); };
    var rename = function (n, tag) { var r = n.ownerDocument.createElement(tag); while (n.firstChild) r.appendChild(n.firstChild); n.parentNode.replaceChild(r, n); return r; };
    var cut = function (t, max) { if (t.length <= max) return t; var c = t.slice(0, max - 1), i = c.lastIndexOf(' '); return (i > max * 0.6 ? c.slice(0, i) : c).replace(/[\s,;:.\-–]+$/, '') + '…'; };
    var wantFill = function () { return !!(fillEl && fillEl.checked); };

    function loadEngine() {
      if (window.BungAkuDocx) return Promise.resolve();
      if (loading) return loading;
      loading = new Promise(function (ok, no) {
        var sc = document.createElement('script'); sc.src = docxBox.getAttribute('data-docx-src');
        sc.onload = function () { if (window.BungAkuDocx) ok(); else { loading = null; no(new Error('engine')); } };
        sc.onerror = function () { loading = null; no(new Error('engine')); };
        document.head.appendChild(sc);
      });
      return loading;
    }

    /* Clean the converter output for the editor. Returns { html, title, summary } (title only when takeTitle). */
    function tidy(markup, takeTitle) {
      var doc = new DOMParser().parseFromString('<!doctype html><body>' + markup, 'text/html'), root = doc.body, title = '', summary = '', sub = '';
      $$('a', root).forEach(function (a) {
        var h = (a.getAttribute('href') || '').replace(/[\u0000- ]+/g, '');
        if (/^www\./i.test(h)) { a.setAttribute('href', 'https://' + h); return; }
        if (/^(https?:|mailto:|tel:)/i.test(h)) return;
        if (h.charAt(0) === '#' && txt(a) === '↑') a.parentNode.removeChild(a); else unwrap(a);
      });
      $$('img', root).forEach(function (im) { var sr = im.getAttribute('src') || ''; if (!sr || sr === BAD) im.parentNode.removeChild(im); });
      var s1 = $('p.doc-subtitle', root); if (s1) sub = txt(s1);
      $$('*', root).forEach(function (n) { n.removeAttribute('class'); n.removeAttribute('id'); if (n.tagName !== 'IMG') n.removeAttribute('style'); });
      $$('p', root).forEach(function (n) { if (!txt(n) && !$('img', n)) n.parentNode.removeChild(n); });
      $$('td > p:only-child, th > p:only-child', root).forEach(unwrap);
      var first = root.firstElementChild, h2s = $$('h2', root), h1s = $$('h1', root);
      if (takeTitle && first && first.tagName === 'H1') { title = txt(first); root.removeChild(first); h1s.shift(); }
      else if (takeTitle && first && first.tagName === 'H2' && h2s.length === 1 && !h1s.length) {
        /* a single "Heading 1" at the top is the page title: the headings below move up one level, so none is skipped */
        title = txt(first); root.removeChild(first);
        $$('h3', root).forEach(function (n) { rename(n, 'h2'); });
        $$('h4', root).forEach(function (n) { rename(n, 'h3'); });
      }
      h1s.forEach(function (n) { rename(n, 'h2'); });
      if (title) title = cut(title, el('title') && el('title').maxLength > 0 ? el('title').maxLength : 200);
      var cand = sub, ps = $$('p', root);
      if (!cand) { for (var i = 0; i < ps.length; i++) { var t = txt(ps[i]); if (t.length >= 30) { cand = t; break; } } if (!cand && ps.length) cand = txt(ps[0]); }
      var se = el('summary'), lim = Math.min(se && se.maxLength > 0 ? se.maxLength : 180, 180);
      summary = cand ? cut(cand, lim) : '';
      return { html: Array.prototype.map.call(root.children, function (n) { return n.outerHTML; }).join('\n'), title: title, summary: summary, noAlt: $$('img', root).filter(function (im) { return !(im.getAttribute('alt') || '').trim(); }).length };
    }

    function canTakeTitle() { var t = el('title'); return wantFill() && !!t && t.value.trim() === ''; }

    function showNotes(extra) {
      var seen = {}, list = [];
      ((conv && conv.messages) || []).forEach(function (m) { var t = String(m.message || '').trim(); if (t && !seen[t]) { seen[t] = 1; list.push(t); } });
      extra.forEach(function (t) { list.push(t); });
      notesList.replaceChildren();
      list.slice(0, 8).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; notesList.appendChild(li); });
      if (list.length > 8) { var more = document.createElement('li'); more.textContent = '…and ' + (list.length - 8) + ' more.'; notesList.appendChild(more); }
      notes.hidden = !list.length;
      notesSum.textContent = list.length ? 'Notes (' + list.length + ') – please have a look' : '';
    }

    function altNote(n) { return n ? [n + ' picture' + (n === 1 ? ' has' : 's have') + ' no description for screen readers. After inserting, click the picture, press the image button and fill “Alternative description”.'] : []; }

    function renderPreview() {
      if (!conv) return;
      var t = tidy(conv.value, canTakeTitle());
      setHtml(prev, t.html, true, true); showNotes(altNote(t.noAlt));
      $$('img', prev).forEach(function (im) { if (!(im.getAttribute('alt') || '').trim()) im.setAttribute('alt', 'Picture from the document'); });
      $$('h2,h3,h4', prev).forEach(function (h) { var p = rename(h, 'p'); p.className = 'ph ph-' + h.tagName.toLowerCase(); });
      var bits = [];
      if (t.title) bits.push('title “' + t.title + '”');
      if (t.summary && wantFill() && el('summary') && el('summary').value.trim() === '') bits.push('summary');
      var imgs = $$('img', prev).length;
      say('Ready: ' + (txt(prev).split(' ').filter(Boolean).length) + ' words' + (imgs ? ', ' + imgs + ' picture' + (imgs === 1 ? '' : 's') : '') + '.' + (bits.length ? ' Will also fill the ' + bits.join(' and ') + '.' : ''));
    }

    function reset() { buf = null; conv = null; res.hidden = true; prev.replaceChildren(); showNotes([]); $('.docx-prev-wrap', docxBox).hidden = false; $('.docx-opts', docxBox).hidden = false; go.hidden = false; }

    fileEl.addEventListener('change', function () {
      var f = fileEl.files && fileEl.files[0], my = ++seq; reset(); say('');
      if (!f) return;
      if (/\.doc$/i.test(f.name)) { say('Old .doc files cannot be read. In Word choose File › Save As › Word Document (.docx), then try again.'); return; }
      if (!/\.docx$/i.test(f.name)) { say('Please choose a Word file ending in .docx.'); return; }
      if (!f.size) { say('This file is empty.'); return; }
      if (f.size > MAX) { say('This file is larger than 20 MB. Remove big pictures in Word or split the document.'); return; }
      say('Reading…');
      var rd = f.arrayBuffer ? f.arrayBuffer() : new Promise(function (ok, no) { var r = new FileReader(); r.onload = function () { ok(r.result); }; r.onerror = no; r.readAsArrayBuffer(f); });
      rd.then(function (ab) {
        if (my !== seq) return;
        var h = new Uint8Array(ab, 0, 2);
        if (h[0] !== 0x50 || h[1] !== 0x4b) throw new Error('notzip');
        buf = ab; say('Converting…');
        return loadEngine().then(function () { return window.BungAkuDocx.convert(ab); }).then(function (r) {
          if (my !== seq) return;
          conv = r;
          if (!txt(new DOMParser().parseFromString('<!doctype html><body>' + r.value, 'text/html').body) && !/<img\b/i.test(r.value)) { reset(); say('No text was found in this document.'); return; }
          showNotes([]); res.hidden = false; renderPreview();
        });
      }).catch(function (e) {
        if (my !== seq) return;
        reset();
        say(e && e.message === 'engine' ? 'The converter could not be loaded. Reload the page and try again.'
          : 'This file could not be read. Make sure it is a Word document (.docx) that opens normally in Word.');
      });
    });
    if (fillEl) fillEl.addEventListener('change', renderPreview);

    go.addEventListener('click', function () {
      if (!buf || busy) return;
      busy = true; go.disabled = true; say('Saving pictures and inserting…');
      var chain = Promise.resolve(), failed = 0, bad = 0;
      var saveImage = function (i) {
        var ext = EXT[i.contentType];
        if (!ext) { bad++; return Promise.resolve(BAD); }
        chain = chain.then(function () {
          return new Promise(function (ok) {
            var file = new File([i.arrayBuffer], 'word-image-' + i.number + '.' + ext, { type: i.contentType });
            upload('/admin/media/upload', file, function (r) { if (r && r.ok && r.url) ok(r.url); else { failed++; ok(BAD); } });
          });
        });
        return chain;
      };
      window.BungAkuDocx.convertAndSaveImages(buf, saveImage).then(function (r) {
        conv = r;
        var t = tidy(r.value, canTakeTitle()), bodyEl = el('body'), ed = edOf(bodyEl), cur = ed ? ed.getContent() : (bodyEl ? bodyEl.value : '');
        var next = (modeEl.value === 'replace' || htmlEmpty(cur)) ? t.html : cur + '\n' + t.html;
        if (ed) { ed.undoManager.add(); ed.setContent(next); ed.undoManager.add(); ed.save(); } else if (bodyEl) bodyEl.value = next;
        if (bodyEl) fire(bodyEl);
        var te = el('title'), se = el('summary'), filled = [];
        if (wantFill() && t.title && te && te.value.trim() === '') { te.value = t.title; fire(te); filled.push('title'); }
        if (wantFill() && t.summary && se && se.value.trim() === '') { se.value = t.summary; fire(se); filled.push('summary'); }
        var extra = [];
        if (bad) extra.push(bad + ' picture' + (bad === 1 ? ' was' : 's were') + ' left out because the format is not supported (use PNG, JPG or GIF in Word).');
        if (failed) extra.push(failed + ' picture' + (failed === 1 ? ' was' : 's were') + ' left out because it could not be saved (too large or not a valid image).');
        var left = extra.length;
        showNotes(extra.concat(altNote(t.noAlt)));
        say('Inserted' + (filled.length ? ' (also filled the ' + filled.join(' and ') + ')' : '') + '. Review the text, then press Save.' + (left ? ' Some pictures were left out – see the notes.' : (t.noAlt ? ' See the notes about picture descriptions.' : '')) + ' Use Undo in the editor to take it back.');
        buf = null; conv = null; res.hidden = true; prev.replaceChildren(); fileEl.value = '';
        if (notes.hidden === false) { res.hidden = false; $('.docx-prev-wrap', docxBox).hidden = true; $('.docx-opts', docxBox).hidden = true; go.hidden = true; }
      }).catch(function () {
        say('Something went wrong while inserting. Nothing was changed on the page; try again.');
      }).then(function () { busy = false; go.disabled = false; });
    });
  })();
})();
