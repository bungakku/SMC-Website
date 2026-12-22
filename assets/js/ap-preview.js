/* Loaded only inside the Admin > Appearance preview frame (signed-in admins, ?ap_preview=1).
   Applies the draft CSS sent by the admin page and keeps navigation inside preview mode. */
(function () {
  'use strict';
  if (!document.body || !document.body.hasAttribute('data-ap-preview')) { return; }

  function brand(accent) {
    var el = document.querySelector('.brand-name');
    if (!el) { return; }
    var name = el.textContent;
    el.textContent = '';
    var i = accent ? name.indexOf(accent) : -1;
    if (i < 0) { el.textContent = name; return; }
    el.appendChild(document.createTextNode(name.slice(0, i)));
    var s = document.createElement('span');
    s.className = 'brand-accent';
    s.textContent = accent;
    el.appendChild(s);
    el.appendChild(document.createTextNode(name.slice(i + accent.length)));
  }

  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || e.source !== window.parent) { return; }
    var d = e.data;
    if (!d || d.type !== 'ap-draft') { return; }
    var st = document.getElementById('ap-css');
    if (st && typeof d.css === 'string') { st.textContent = d.css; }
    var b = document.body;
    Array.prototype.slice.call(b.classList).forEach(function (c) { if (c.indexOf('ap-') === 0) { b.classList.remove(c); } });
    (d.classes || []).forEach(function (c) { if (/^ap-[a-z0-9-]+$/.test(c)) { b.classList.add(c); } });
    brand(typeof d.accent === 'string' ? d.accent : '');
  });

  /* keep links in preview mode */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') { return; }
    var u;
    try { u = new URL(a.href, location.href); } catch (err) { return; }
    if (u.origin !== location.origin || u.hash && u.pathname === location.pathname) { return; }
    if (/^\/?(admin|uploads)\b/.test(u.pathname.replace(/^.*?\/(admin|uploads)/, '/$1'))) { return; }
    u.searchParams.set('ap_preview', '1');
    e.preventDefault();
    location.href = u.toString();
  }, true);
})();
