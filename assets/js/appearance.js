/* Admin > Appearance: form behaviour + live preview. The preview frame renders the real site;
   every change is posted to the server (which sanitises it and returns the CSS it produces),
   then handed to the frame with postMessage. Nothing is saved until the form is submitted. */
(function () {
  'use strict';
  var root = document.querySelector('[data-ap]');
  if (!root) { return; }
  var form = document.getElementById('ap-form');
  var frame = document.getElementById('ap-frame');
  var viewport = document.getElementById('ap-viewport');
  var statusEl = document.getElementById('ap-status');
  var dirtyEl = document.getElementById('ap-dirty');
  var meta = JSON.parse(document.getElementById('ap-meta').textContent);
  var draftUrl = root.getAttribute('data-draft');
  var HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

  function field(name) { return form.elements['ap[' + name + ']']; }
  function norm(h) { h = String(h || '').toLowerCase(); return h.length === 4 ? '#' + h[1] + h[1] + h[2] + h[2] + h[3] + h[3] : h; }

  /* ---------- colours ---------- */
  function shade(hex, f) {
    hex = norm(hex).slice(1);
    var o = '#';
    for (var i = 0; i < 6; i += 2) {
      var c = parseInt(hex.substr(i, 2), 16);
      c = f < 0 ? Math.round(c * (1 + f)) : Math.round(c + (255 - c) * f);
      o += ('0' + Math.max(0, Math.min(255, c)).toString(16)).slice(-2);
    }
    return o;
  }
  function resolve(id, depth) {
    depth = depth || 0;
    var c = meta.controls[id];
    if (!c || depth > 6) { return ''; }
    var f = field(id);
    if (f && HEX.test(f.value.trim())) { return norm(f.value.trim()); }
    var d = c.def || '';
    if (!d) { return ''; }
    if (d.charAt(0) !== '@') { return d; }
    var ref = d.slice(1);
    if (ref === 'primary_d') { return shade(resolve('primary', depth + 1), -0.35); }
    if (ref === 'accent_d') { return shade(resolve('accent', depth + 1), -0.3); }
    return resolve(ref, depth + 1);
  }
  function lum(hex) {
    hex = norm(hex).slice(1);
    var ch = [0, 2, 4].map(function (i) {
      var v = parseInt(hex.substr(i, 2), 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
  }
  function ratio(a, b) {
    var x = lum(a), y = lum(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
  }
  function mix(a, b, w) {
    a = norm(a).slice(1); b = norm(b).slice(1);
    var o = '#';
    for (var i = 0; i < 6; i += 2) {
      var c = Math.round(parseInt(a.substr(i, 2), 16) * w + parseInt(b.substr(i, 2), 16) * (1 - w));
      o += ('0' + c.toString(16)).slice(-2);
    }
    return o;
  }
  function updateContrast() {
    root.querySelectorAll('[data-ct]').forEach(function (el) {
      var id = el.closest('[data-id]').getAttribute('data-id');
      var k = meta.controls[id] && meta.controls[id].k;
      if (!k) { el.hidden = true; return; }
      var fg = resolve(k[0]), bg = resolve(k[1]);
      if (!fg || !bg) { el.hidden = true; return; }
      var r = ratio(fg, bg);
      if (k[1] === 'header_bg') {
        /* the header is 92% opaque on desktop: also check against the page colour showing through */
        var pg = resolve('page_bg');
        if (pg) { r = Math.min(r, ratio(fg, mix(bg, pg, 0.92))); }
      }
      el.hidden = false;
      el.classList.toggle('bad', r < 4.5);
      el.textContent = r >= 4.5 ? 'Contrast ' + r.toFixed(1) + ':1 – easy to read' : 'Contrast ' + r.toFixed(1) + ':1 – hard to read, pick a stronger colour (4.5:1 or more)';
    });
  }

  /* ---------- controls ---------- */
  function syncPicker(hexInput) {
    var pick = hexInput.parentNode.querySelector('.apc-pick');
    var id = hexInput.closest('[data-id]').getAttribute('data-id');
    var v = resolve(id);
    if (pick && HEX.test(v)) { pick.value = norm(v); }
    hexInput.placeholder = resolve(id) || 'Default';
  }
  function syncRange(numInput) {
    var rng = numInput.parentNode.querySelector('.apc-range');
    var wrap = numInput.closest('[data-id]');
    if (rng) { rng.value = numInput.value !== '' ? numInput.value : (wrap.getAttribute('data-hint') || rng.min); }
  }
  function resetControl(wrap) {
    var t, cls = wrap.className;
    if (cls.indexOf('apc-color') > -1) {
      wrap.querySelector('.apc-hex').value = '';
      syncPicker(wrap.querySelector('.apc-hex'));
    } else if (cls.indexOf('apc-dev') > -1) {
      wrap.querySelectorAll('input,select').forEach(function (i) { i.value = ''; });
    } else if (cls.indexOf('apc-numrow') > -1) {
      t = wrap.querySelector('.apc-num'); t.value = ''; syncRange(t);
    } else if (cls.indexOf('apc-selrow') > -1) {
      wrap.querySelector('select').value = wrap.getAttribute('data-def');
    } else if (cls.indexOf('apc-bool') > -1) {
      wrap.querySelector('input[type=checkbox]').checked = wrap.getAttribute('data-def') === '1';
    } else if (cls.indexOf('apc-textrow') > -1) {
      wrap.querySelector('.apc-txt').value = '';
    }
  }

  root.addEventListener('click', function (e) {
    var b = e.target.closest('[data-reset]');
    if (b) {
      var w = b.closest('.apc');
      resetControl(w);
      refreshColours(); changed(w);
      return;
    }
    var g = e.target.closest('[data-reset-group]');
    if (g) {
      var grp = g.closest('.ap-group');
      grp.querySelectorAll('.apc').forEach(resetControl);
      refreshColours(); changed(grp);
      return;
    }
    var p = e.target.closest('[data-preset]');
    if (p) { applyPreset(p.getAttribute('data-preset')); }
  });

  form.addEventListener('input', function (e) {
    var t = e.target;
    if (t.classList.contains('apc-pick')) {
      var hex = t.parentNode.querySelector('.apc-hex');
      hex.value = t.value;
    } else if (t.classList.contains('apc-range')) {
      var n = t.parentNode.querySelector('.apc-num');
      n.value = t.value;
    } else if (t.classList.contains('apc-num')) {
      syncRange(t);
    }
    refreshColours();
    changed(t);
  });
  form.addEventListener('change', function (e) { refreshColours(); changed(e.target); });

  function refreshColours() {
    form.querySelectorAll('.apc-hex').forEach(function (h) {
      /* a half-typed value is ignored until it is a valid colour */
      var v = h.value.trim();
      h.classList.toggle('invalid', v !== '' && !HEX.test(v));
      syncPicker(h);
    });
    updateContrast();
  }

  function applyPreset(id) {
    var set = meta.presets[id] || {};
    meta.presetKeys.forEach(function (k) {
      var f = field(k);
      if (f) { f.value = set[k] || ''; }
    });
    refreshColours();
    changed(form.querySelector('[data-id="primary"]'));
    say('Colour set applied – press Save to keep it.');
  }

  /* a link such as /admin/appearance#colours-maroon fills in that colour set (still needs Save) */
  (function () {
    var m = /^#colours-([a-z0-9_-]+)$/.exec(location.hash || '');
    if (m && meta.presets && meta.presets[m[1]]) { applyPreset(m[1]); }
  })();

  /* ---------- dirty state ---------- */
  function serialise() {
    var out = [];
    new FormData(form).forEach(function (v, k) { if (k.indexOf('ap[') === 0) { out.push(k + '=' + v); } });
    return out.join('&');
  }
  var initial = serialise();
  var saving = false;
  function isDirty() { return serialise() !== initial; }
  window.addEventListener('beforeunload', function (e) {
    if (!saving && isDirty()) { e.preventDefault(); e.returnValue = ''; }
  });
  form.addEventListener('submit', function (e) {
    var sub = e.submitter;
    if (sub && sub.hasAttribute('data-confirm') && !window.confirm(sub.getAttribute('data-confirm'))) { e.preventDefault(); return; }
    saving = true;
  });

  /* ---------- preview ---------- */
  var last = null, seq = 0, timer = 0, needReload = false;
  function say(t) { statusEl.textContent = t; }
  function changed(src) {
    dirtyEl.hidden = !isDirty();
    var w = src && src.closest ? src.closest('[data-id]') : null;
    if (w) {
      var c = meta.controls[w.getAttribute('data-id')];
      if (c && c.rl) { needReload = true; }
    }
    clearTimeout(timer);
    timer = setTimeout(push, 160);
  }
  function post(msg) {
    try { frame.contentWindow.postMessage(msg, location.origin); } catch (err) { /* frame not ready */ }
  }
  function push() {
    var mine = ++seq;
    var data = new FormData(form);
    data.delete('reset_all');
    say('Updating preview…');
    fetch(draftUrl, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
      .then(function (j) {
        if (mine !== seq) { return; }
        last = { type: 'ap-draft', css: j.css, classes: j.classes, accent: j.accent, brand: j.brand };
        if (needReload) { needReload = false; frame.contentWindow.location.reload(); } else { post(last); }
        say('Preview updated');
      })
      .catch(function () { say('Could not update the preview. Check your connection or sign in again.'); });
  }
  frame.addEventListener('load', function () { if (last) { post(last); } fit(); });

  /* device size + page */
  var devW = 1366;
  function fit() {
    var W = viewport.clientWidth, H = viewport.clientHeight;
    var s = Math.min(1, W / devW);
    frame.style.width = devW + 'px';
    frame.style.height = Math.round(H / s) + 'px';
    frame.style.transform = 'scale(' + s + ')';
    frame.style.marginLeft = Math.max(0, Math.round((W - devW * s) / 2)) + 'px';
  }
  root.querySelectorAll('[data-dev]').forEach(function (b) {
    b.addEventListener('click', function () {
      devW = parseInt(b.getAttribute('data-dev'), 10);
      root.querySelectorAll('[data-dev]').forEach(function (o) { o.classList.toggle('on', o === b); o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
      fit();
    });
  });
  window.addEventListener('resize', fit);
  var pageSel = document.getElementById('ap-page');
  pageSel.addEventListener('change', function () {
    var u = pageSel.value;
    frame.src = u + (u.indexOf('?') > -1 ? '&' : '?') + 'ap_preview=1';
  });

  refreshColours();
  fit();
})();
