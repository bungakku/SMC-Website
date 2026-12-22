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
  function okUrl(v, img) {
    var p = String(v).replace(/[\u0000-\u0020]+/g, ''), m = /^([a-z][a-z0-9+.\-]*):/i.exec(p);
    return !p ? false : (m ? (img ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel']).indexOf(m[1].toLowerCase()) > -1 : true);
  }
  /* Same allow-list as the server (app/lib/sanitize.php): the server stays the authority, this is defence in depth. */
  function scrub(node) {
    Array.prototype.slice.call(node.childNodes).forEach(function (c) {
      if (c.nodeType === 3) return;
      if (c.nodeType !== 1) { node.removeChild(c); return; }
      var t = c.tagName.toLowerCase();
      if (DROP.indexOf(t) > -1) { node.removeChild(c); return; }
      scrub(c);
      if (!ALLOW[t]) { while (c.firstChild) node.insertBefore(c.firstChild, c); node.removeChild(c); return; }
      Array.prototype.slice.call(c.attributes).forEach(function (a) {
        var n = a.name.toLowerCase();
        if (ALLOW[t].indexOf(n) < 0) { c.removeAttribute(a.name); return; }
        if ((n === 'href' || n === 'src') && !okUrl(a.value, n === 'src')) c.removeAttribute(a.name);
        if (n === 'target' && a.value !== '_blank') c.removeAttribute(a.name);
      });
      if (t === 'a' && c.getAttribute('target') === '_blank') c.setAttribute('rel', 'noopener noreferrer');
    });
  }
  /* Replace the children of el with parsed markup. Parsing happens in an inert document; clean = true applies the allow-list. */
  function setHtml(el, markup, clean) {
    var doc = new DOMParser().parseFromString('<!doctype html><body>' + markup, 'text/html');
    if (clean) scrub(doc.body);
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

  // settings tabs
  $$('[data-tabs]').forEach(function (t) {
    $$('button', t).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('button', t).forEach(function (x) { x.classList.remove('on'); x.setAttribute('aria-selected', 'false'); });
        $$('.tabpane').forEach(function (p) { p.hidden = true; });
        b.classList.add('on'); b.setAttribute('aria-selected', 'true'); document.getElementById(b.getAttribute('data-tab')).hidden = false;
      });
    });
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
  if (rf) {
    var mx = { i: +rf.getAttribute('data-mi'), e: +rf.getAttribute('data-me'), p: +rf.getAttribute('data-mp') };
    var rows = $('[data-rows]', rf), tpl = $('[data-row-tpl]', rf);
    var grade = function (p) { return p >= 90 ? 'A+' : p >= 80 ? 'A' : p >= 70 ? 'B+' : p >= 60 ? 'B' : p >= 50 ? 'C' : p >= 40 ? 'D' : 'F'; };
    var calc = function () {
      var sum = 0, n = 0, per = mx.i + mx.e + mx.p;
      $$('.srow', rows).forEach(function (r) {
        var t = 0, has = ($('[name="s_name[]"]', r).value || '').trim() !== '';
        $$('input[data-m]', r).forEach(function (i) { var v = Math.max(0, parseFloat(i.value) || 0), m = mx[i.getAttribute('data-m')]; if (m > 0) v = Math.min(v, m); t += v; });
        $('[data-tot]', r).textContent = +t.toFixed(2); if (has) { sum += t; n++; }
      });
      var max = n * per, pct = max ? sum / max * 100 : 0;
      $('[data-overall]', rf).textContent = +sum.toFixed(2) + (max ? ' / ' + max : '');
      $('[data-pct]', rf).textContent = max ? '(' + pct.toFixed(2) + '% – grade ' + grade(pct) + ')' : '';
    };
    rf.addEventListener('input', calc);
    $('[data-add-row]', rf).addEventListener('click', function () { rows.appendChild(tpl.content.cloneNode(true)); var l = rows.lastElementChild; $('input', l).focus(); calc(); });
    rows.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-row]'); if (b && $$('.srow', rows).length > 1) { b.closest('.srow').remove(); calc(); } });
    calc();
  }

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

  // ---- rich text editor
  function initRte(wrap) {
    var ta = $('textarea', wrap); if (!ta) return;
    var area = document.createElement('div'); area.className = 'rte-area'; area.contentEditable = 'true'; area.setAttribute('role', 'textbox'); area.setAttribute('aria-multiline', 'true'); area.setAttribute('aria-label', 'Content editor'); setHtml(area, ta.value, true);
    var bar = document.createElement('div'); bar.className = 'rte-bar'; bar.setAttribute('role', 'toolbar');
    ta.hidden = true; wrap.insertBefore(bar, ta); wrap.insertBefore(area, ta);
    var src = false;
    var cmd = function (c, v) { area.focus(); document.execCommand(c, false, v || null); };
    var btns = [
      ['B', 'Bold', function () { cmd('bold'); }], ['I', 'Italic', function () { cmd('italic'); }], ['U', 'Underline', function () { cmd('underline'); }], '|',
      ['H2', 'Heading', function () { cmd('formatBlock', 'h2'); }], ['H3', 'Sub-heading', function () { cmd('formatBlock', 'h3'); }], ['¶', 'Paragraph', function () { cmd('formatBlock', 'p'); }], '|',
      ['• List', 'Bulleted list', function () { cmd('insertUnorderedList'); }], ['1. List', 'Numbered list', function () { cmd('insertOrderedList'); }], ['“ ”', 'Quote', function () { cmd('formatBlock', 'blockquote'); }], '|',
      ['Link', 'Insert link', function () { var u = window.prompt('Link address (https://… or /page):', 'https://'); if (u) cmd('createLink', u); }], ['Unlink', 'Remove link', function () { cmd('unlink'); }],
      ['Image', 'Insert image', function () { area.focus(); var sel = window.getSelection(), rg = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null; openPicker(function (m) { area.focus(); if (rg) { sel.removeAllRanges(); sel.addRange(rg); } document.execCommand('insertImage', false, m.url); }); }],
      ['Table', 'Insert table', function () {
        var r = parseInt(window.prompt('Number of rows (including header):', '4'), 10), c = parseInt(window.prompt('Number of columns:', '3'), 10); if (!r || !c) return;
        r = Math.min(r, 40); c = Math.min(c, 10); var h = '<table><thead><tr>', i, j; for (j = 0; j < c; j++) h += '<th>Heading</th>'; h += '</tr></thead><tbody>';
        for (i = 1; i < r; i++) { h += '<tr>'; for (j = 0; j < c; j++) h += '<td><br></td>'; h += '</tr>'; } h += '</tbody></table><p><br></p>'; cmd('insertHTML', h);
      }], ['―', 'Divider', function () { cmd('insertHorizontalRule'); }], '|',
      ['Clear', 'Clear formatting', function () { cmd('removeFormat'); }],
      ['</>', 'Edit HTML', function (b) { src = !src; if (src) { ta.value = area.innerHTML; ta.hidden = false; area.hidden = true; } else { setHtml(area, ta.value, true); ta.hidden = true; area.hidden = false; } b.classList.toggle('on', src); }]
    ];
    btns.forEach(function (d) {
      if (d === '|') { var s = document.createElement('span'); s.className = 'sep'; bar.appendChild(s); return; }
      var b = document.createElement('button'); b.type = 'button'; b.textContent = d[0]; b.title = d[1]; var vt = d[0].replace(/[^A-Za-z0-9 ]/g, '').trim().toLowerCase(); b.setAttribute('aria-label', vt && d[1].toLowerCase().indexOf(vt) < 0 ? d[0] + ' – ' + d[1] : d[1]);
      b.addEventListener('mousedown', function (e) { e.preventDefault(); }); b.addEventListener('click', function () { d[2](b); }); bar.appendChild(b);
    });
    var sync = function () { ta.value = src ? ta.value : area.innerHTML; };
    var form = wrap.closest('form'); if (form) form.addEventListener('submit', sync);
    area.addEventListener('input', sync);
  }
  $$('[data-rte]').forEach(initRte);
})();
