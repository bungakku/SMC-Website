/* Loaded only inside the Admin > Appearance preview frame (signed-in admins, ?ap_preview=1).
   Applies the draft CSS sent by the admin page and keeps links, forms and redirects inside preview mode. */
(function () {
  'use strict';
  var body = document.body;
  if (!body || !body.hasAttribute('data-ap-preview')) { return; }
  var skip = (body.getAttribute('data-ap-skip') || '').split('|').filter(Boolean);

  /* name: the header text with "\n" where a line break was typed ('' = keep what the page rendered). */
  function brand(name, accent) {
    var el = document.querySelector('.brand-name');
    if (!el) { return; }
    if (typeof name !== 'string' || name === '') {
      name = Array.prototype.map.call(el.childNodes, function (n) { return n.nodeName === 'BR' ? '\n' : n.textContent; }).join('').replace(/ \n/g, '\n');
    }
    el.textContent = '';
    function add(parent, txt) {
      txt.split('\n').forEach(function (part, k) {
        if (k) {
          parent.appendChild(document.createTextNode(' '));
          var br = document.createElement('br');
          br.className = 'nb';
          parent.appendChild(br);
        }
        if (part) { parent.appendChild(document.createTextNode(part)); }
      });
    }
    var i = accent ? name.indexOf(accent) : -1;
    if (i < 0) { add(el, name); return; }
    add(el, name.slice(0, i));
    var s = document.createElement('span');
    s.className = 'brand-accent';
    s.textContent = accent;
    el.appendChild(s);
    add(el, name.slice(i + accent.length));
  }

  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || e.source !== window.parent) { return; }
    var d = e.data;
    if (!d || d.type !== 'ap-draft') { return; }
    var st = document.getElementById('ap-css');
    if (st && typeof d.css === 'string') { st.textContent = d.css; }
    Array.prototype.slice.call(body.classList).forEach(function (c) { if (c.indexOf('ap-') === 0) { body.classList.remove(c); } });
    (d.classes || []).forEach(function (c) { if (/^ap-[a-z0-9-]+$/.test(c)) { body.classList.add(c); } });
    brand(typeof d.brand === 'string' ? d.brand : '', typeof d.accent === 'string' ? d.accent : '');
  });

  /* Is this URL a normal public page of this site (not admin, not a file download)? */
  function inScope(u) {
    if (u.origin !== location.origin) { return false; }
    for (var i = 0; i < skip.length; i++) {
      if (u.pathname === skip[i] || u.pathname.indexOf(skip[i] + '/') === 0) { return false; }
    }
    return true;
  }
  function parse(href) {
    try { return new URL(href, location.href); } catch (err) { return null; }
  }

  /* links: add the flag up front so scripts that read link.href (e.g. "load more") keep it */
  function tagLinks(root) {
    (root.querySelectorAll ? root : document).querySelectorAll('a[href]').forEach(function (a) {
      var h = a.getAttribute('href');
      if (!h || h.charAt(0) === '#' || /^(mailto|tel|javascript):/i.test(h) || a.target === '_blank' || a.hasAttribute('download')) { return; }
      var u = parse(h);
      if (!u || !inScope(u) || u.searchParams.has('ap_preview')) { return; }
      u.searchParams.set('ap_preview', '1');
      a.setAttribute('href', u.pathname + u.search + u.hash);
    });
  }
  tagLinks(document);
  if (window.MutationObserver) {
    new MutationObserver(function (list) {
      list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { tagLinks(n); } }); });
    }).observe(document.body, { childList: true, subtree: true });
  }

  /* forms (search, contact, results lookup): keep the flag on submit; the server keeps it on redirects */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || f.tagName !== 'FORM' || f.target === '_blank') { return; }
    var u = parse(f.getAttribute('action') || location.href);
    if (!u || !inScope(u)) { return; }
    if ((f.getAttribute('method') || 'get').toLowerCase() === 'get') {
      if (!f.querySelector('input[name="ap_preview"]')) {
        var i = document.createElement('input');
        i.type = 'hidden'; i.name = 'ap_preview'; i.value = '1';
        f.appendChild(i);
      }
    } else if (!u.searchParams.has('ap_preview')) {
      u.searchParams.set('ap_preview', '1');
      f.setAttribute('action', u.pathname + u.search + u.hash);
    }
  }, true);
})();
