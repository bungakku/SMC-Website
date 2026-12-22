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
  if (rf) {
    var mx = { i: +rf.getAttribute('data-mi'), e: +rf.getAttribute('data-me'), p: +rf.getAttribute('data-mp') };
    var rows = $('[data-rows]', rf), tpl = $('[data-row-tpl]', rf);
    var grade = function (p) { return p >= 90 ? 'A+' : p >= 80 ? 'A' : p >= 70 ? 'B+' : p >= 60 ? 'B' : p >= 50 ? 'C' : p >= 40 ? 'D' : 'F'; };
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
