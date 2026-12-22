/* St. Mary's Cathedral HSS – front-end behaviour (vanilla JS, no dependencies) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  // remove active content (scripts, frames, on* handlers, javascript: URLs) from a node fetched from the server
  var BAD = 'SCRIPT,STYLE,IFRAME,OBJECT,EMBED,LINK,META,BASE,FORM,SVG,MATH';
  function scrub(node) {
    if (node.matches && node.matches(BAD)) { node.remove(); return; }
    Array.prototype.slice.call(node.attributes || []).forEach(function (a) {
      var n = a.name.toLowerCase(), v = a.value.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
      if (n.indexOf('on') === 0 || ((n === 'href' || n === 'src' || n === 'srcset' || n === 'xlink:href') && /^(javascript|data|vbscript):/.test(v))) { node.removeAttribute(a.name); }
    });
    Array.prototype.slice.call(node.children || []).forEach(scrub);
  }
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  // print button (marksheet)
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

  // ---- header: shrink on scroll + mobile nav
  var header = $('[data-header]');
  if (header) {
    var onScroll = function () {
      var y = window.scrollY;
      if (y > 80) header.classList.add('is-scrolled'); else if (y < 10) header.classList.remove('is-scrolled');
    };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

    var toggle = $('[data-nav-toggle]', header), nav = $('#site-nav', header);
    var setTop = function () { if (nav && window.innerWidth <= 1120) nav.style.top = header.getBoundingClientRect().bottom + 'px'; else if (nav) nav.style.top = ''; };
    var setOpen = function (open) {
      header.classList.toggle('nav-open', open);
      document.body.classList.toggle('nav-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      setTop();
    };
    if (toggle) {
      toggle.addEventListener('click', function () { setOpen(!header.classList.contains('nav-open')); });
      window.addEventListener('resize', function () { if (window.innerWidth > 1120) setOpen(false); else setTop(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setOpen(false); $$('.has-sub.is-open').forEach(function (l) { l.classList.remove('is-open'); }); } });
    }
    // ---- search: the header button opens the slide-down bar (without JavaScript it is a plain link to the search page)
    var sBtn = $('[data-search-toggle]', header), sPanel = $('[data-search-panel]', header);
    if (sBtn && sPanel) {
      var sInput = $('input[type=search]', sPanel), sTimer = 0;
      sBtn.setAttribute('role', 'button'); sBtn.setAttribute('aria-expanded', 'false');
      var sOpen = function (open, focusBack) {
        clearTimeout(sTimer);
        sBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
          sPanel.hidden = false;
          if (reduce) sPanel.classList.add('is-open');
          else requestAnimationFrame(function () { requestAnimationFrame(function () { sPanel.classList.add('is-open'); }); });
          sInput.focus(); sInput.select();
        } else {
          sPanel.classList.remove('is-open');
          sTimer = setTimeout(function () { sPanel.hidden = true; }, reduce ? 0 : 240);
          if (focusBack) sBtn.focus();
        }
      };
      sBtn.addEventListener('click', function (e) { e.preventDefault(); sOpen(sPanel.hidden || !sPanel.classList.contains('is-open')); });
      sBtn.addEventListener('keydown', function (e) { if (e.key === ' ') { e.preventDefault(); sBtn.click(); } });
      var sClose = $('[data-search-close]', sPanel);
      if (sClose) sClose.addEventListener('click', function () { sOpen(false, true); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !sPanel.hidden) sOpen(false, sPanel.contains(document.activeElement)); });
      document.addEventListener('click', function (e) { if (!sPanel.hidden && !sPanel.contains(e.target) && !sBtn.contains(e.target)) sOpen(false); });
      window.addEventListener('resize', function () { if (window.innerWidth <= 1120 && !sPanel.hidden) { sPanel.classList.remove('is-open'); sPanel.hidden = true; sBtn.setAttribute('aria-expanded', 'false'); } });
    }
    $$('.sub-toggle', header).forEach(function (b) {
      b.addEventListener('click', function () {
        var li = b.parentNode, open = !li.classList.contains('is-open');
        li.classList.toggle('is-open', open);
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });
    // desktop: keep aria-expanded in sync with focus/hover for assistive tech
    $$('.has-sub', header).forEach(function (li) {
      var b = $('.sub-toggle', li);
      li.addEventListener('focusin', function () { if (b && window.innerWidth > 1120) b.setAttribute('aria-expanded', 'true'); });
      li.addEventListener('focusout', function () { if (b && window.innerWidth > 1120) b.setAttribute('aria-expanded', 'false'); });
    });
  }

  // ---- ticker
  var ticker = $('[data-ticker]');
  if (ticker) {
    var track = $('.ticker-track', ticker), speed = parseInt(ticker.getAttribute('data-speed'), 10) || 60;
    var fit = function () {
      var list = $('.ticker-list', ticker); if (!list) return;
      var w = list.scrollWidth || window.innerWidth;
      track.style.setProperty('--dur', Math.max(15, Math.round(w / speed)) + 's');
    };
    var btn = $('[data-ticker-toggle]', ticker);
    if (btn) btn.addEventListener('click', function () {
      var p = ticker.classList.toggle('is-paused');
      btn.setAttribute('aria-pressed', p ? 'true' : 'false');
      btn.setAttribute('aria-label', p ? 'Resume announcements' : 'Pause announcements');
    });
    fit(); window.addEventListener('resize', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);

    // live refresh: pick up new / expired / edited items without a reload
    var feed = ticker.getAttribute('data-feed'), last = null;
    var build = function (items, hidden) {
      var ul = document.createElement('ul'); ul.className = 'ticker-list'; if (hidden) ul.setAttribute('aria-hidden', 'true');
      items.forEach(function (t) {
        var li = document.createElement('li');
        if (t.url) {
          var a = document.createElement('a'); a.href = t.url; a.textContent = t.text;
          if (t.new_tab) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
          if (hidden) a.tabIndex = -1;
          li.appendChild(a);
        } else { var s = document.createElement('span'); s.textContent = t.text; li.appendChild(s); }
        ul.appendChild(li);
      });
      return ul;
    };
    var poll = function () {
      if (!feed || document.hidden) return;
      fetch(feed, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (items) {
        var sig = JSON.stringify(items);
        if (last === null) {
          // first poll: compare with what the server rendered
          var cur = $$('.ticker-list:first-child li', ticker).map(function (li) { return li.textContent; }).join('|');
          last = items.map(function (i) { return i.text; }).join('|') === cur ? sig : null;
          if (last !== null) return;
        }
        if (sig === last) return;
        last = sig;
        if (!items.length) { ticker.remove(); return; }
        track.replaceChildren(); track.appendChild(build(items, false)); track.appendChild(build(items, true)); fit();
      }).catch(function () {});
    };
    setInterval(poll, 120000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
  }

  // ---- hero slider
  var hero = $('[data-hero]');
  if (hero) {
    var slides = $$('.slide', hero), dots = $$('[data-dot]', hero), i = 0, timer = null, paused = false;
    var go = function (n) {
      if (slides.length < 2) return;
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.classList.toggle('is-active', k === i); s.setAttribute('aria-hidden', k === i ? 'false' : 'true'); });
      dots.forEach(function (d, k) { d.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    };
    var start = function () { stop(); if (!paused && !reduce && slides.length > 1) timer = setInterval(function () { go(i + 1); }, 6500); };
    var stop = function () { if (timer) clearInterval(timer); timer = null; };
    var pb = $('[data-hero-toggle]', hero);
    $('[data-next]', hero) && $('[data-next]', hero).addEventListener('click', function () { go(i + 1); start(); });
    $('[data-prev]', hero) && $('[data-prev]', hero).addEventListener('click', function () { go(i - 1); start(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.getAttribute('data-dot')); start(); }); });
    if (pb) pb.addEventListener('click', function () {
      paused = !paused; pb.setAttribute('aria-pressed', paused ? 'true' : 'false');
      pb.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow'); paused ? stop() : start();
    });
    hero.addEventListener('mouseenter', stop); hero.addEventListener('mouseleave', start);
    hero.addEventListener('focusin', stop); hero.addEventListener('focusout', start);
    go(0); start();
    // swipe
    var x0 = null;
    hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 50) { go(i + (dx < 0 ? 1 : -1)); start(); } x0 = null; });
  }

  // ---- reveal on scroll
  var rv = $$('[data-reveal]');
  if (rv.length) {
    if ('IntersectionObserver' in window && !reduce) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
      rv.forEach(function (el, k) { el.style.transitionDelay = Math.min(k % 6, 5) * 70 + 'ms'; io.observe(el); });
    } else { rv.forEach(function (el) { el.classList.add('is-in'); }); }
  }

  // ---- news: "Load more" replaces pagination links
  var pager = $('[data-pager]'), list = $('[data-loadmore-list]');
  if (pager && list) {
    var more = $('[data-more]', pager), url = pager.getAttribute('data-url');
    if (more) {
      more.textContent = 'Load more'; more.setAttribute('role', 'button');
      var prev = $('[rel=prev]', pager); if (prev) prev.remove();
      var info = $('.pager-info', pager); if (info) info.remove();
      more.addEventListener('click', function (e) {
        e.preventDefault();
        var next = +pager.getAttribute('data-next'); if (!next) return;
        more.setAttribute('aria-busy', 'true'); more.textContent = 'Loading…';
        fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + 'page=' + next, { headers: { 'X-Requested-With': 'fetch' } }).then(function (r) {
          var hasMore = r.headers.get('X-Has-More') === '1';
          return r.text().then(function (html) { return { html: html, hasMore: hasMore }; });
        }).then(function (res) {
          // parse in an inert document and strip anything active before it reaches the page
          var inert = new DOMParser().parseFromString('<!doctype html><body>' + res.html, 'text/html');
          var first = null;
          Array.prototype.slice.call(inert.body.children).forEach(function (n) {
            n = document.importNode(n, true); scrub(n); n.classList.add('is-in'); list.appendChild(n); first = first || n;
          });
          if (res.hasMore) { pager.setAttribute('data-next', next + 1); more.textContent = 'Load more'; more.removeAttribute('aria-busy'); }
          else { pager.remove(); }
          var a = first && first.querySelector('a'); if (a) a.focus({ preventScroll: true });
        }).catch(function () { window.location = more.href; });
      });
    }
  }

  // ---- lightbox
  var lbList = $('[data-lightbox]'), dlg = $('[data-lightbox-dialog]');
  if (lbList && dlg && typeof dlg.showModal === 'function') {
    var links = $$('a', lbList), cur = 0, img = $('img', dlg), cap = $('figcaption', dlg);
    var show = function (n) {
      cur = (n + links.length) % links.length;
      var a = links[cur]; img.src = a.getAttribute('href'); img.alt = a.querySelector('img').alt; cap.textContent = a.getAttribute('data-caption') || '';
    };
    links.forEach(function (a, k) { a.addEventListener('click', function (e) { e.preventDefault(); show(k); dlg.showModal(); }); });
    $('[data-lb-close]', dlg).addEventListener('click', function () { dlg.close(); });
    $('[data-lb-prev]', dlg).addEventListener('click', function () { show(cur - 1); });
    $('[data-lb-next]', dlg).addEventListener('click', function () { show(cur + 1); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
  }

  // ---- events / news / notices: tabs on small screens
  $$('[data-updates]').forEach(function (sec) {
    var btns = $$('.upd-tabs button', sec), cols = $$('.upd-col', sec);
    if (!btns.length || !cols.length) return;
    sec.classList.add('upd-js');
    function show(k) {
      btns.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-tab') === k ? 'true' : 'false'); });
      cols.forEach(function (c) { c.classList.toggle('is-on', c.id === 'upd-' + k); });
    }
    btns.forEach(function (b, i) {
      b.addEventListener('click', function () { show(b.getAttribute('data-tab')); });
      b.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        var n = btns[(i + d + btns.length) % btns.length];
        n.focus(); show(n.getAttribute('data-tab')); e.preventDefault();
      });
    });
    var first = cols.filter(function (c) { return !c.querySelector('.upd-empty'); })[0] || cols[0];
    show(first.id.replace('upd-', ''));
  });

  // ---- YouTube: click-to-load players (privacy-enhanced domain)
  function ytLoad(stage, id, title) {
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
    var f = document.createElement('iframe');
    f.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1&playsinline=1';
    f.title = title || 'Video';
    f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen';
    f.setAttribute('allowfullscreen', '');
    f.referrerPolicy = 'strict-origin-when-cross-origin';
    stage.textContent = '';
    stage.appendChild(f);
  }
  // ---- Vimeo: same click-to-load idea (player.vimeo.com, Do-Not-Track on); unlisted videos carry their hash
  function vimeoLoad(stage, id, hash, title) {
    if (!/^\d{6,12}$/.test(id) || (hash && !/^[0-9a-f]{8,16}$/i.test(hash))) return;
    var f = document.createElement('iframe');
    f.src = 'https://player.vimeo.com/video/' + id + '?' + (hash ? 'h=' + hash + '&' : '') + 'autoplay=1&dnt=1&playsinline=1';
    f.title = title || 'Video';
    f.allow = 'autoplay; fullscreen; picture-in-picture; clipboard-write';
    f.referrerPolicy = 'strict-origin-when-cross-origin';
    stage.textContent = '';
    stage.appendChild(f);
  }
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || !e.target.closest) return;
    var a = e.target.closest('a.vid-play[data-yt], a.vid-play[data-vimeo]');
    if (!a || !a.parentNode) return;
    e.preventDefault();
    if (a.hasAttribute('data-vimeo')) vimeoLoad(a.parentNode, a.getAttribute('data-vimeo'), a.getAttribute('data-h') || '', a.getAttribute('data-title'));
    else ytLoad(a.parentNode, a.getAttribute('data-yt'), a.getAttribute('data-title'));
  });
  // thumbnail fallback (hq720 is missing for some older videos)
  function ytThumbFix(img) {
    var fb = img.getAttribute('data-fb');
    if (fb && (img.complete && (!img.naturalWidth || img.naturalWidth <= 120))) { img.removeAttribute('data-fb'); img.src = fb; }
  }
  document.addEventListener('error', function (e) { if (e.target && e.target.tagName === 'IMG' && e.target.getAttribute('data-fb')) { var i = e.target, f = i.getAttribute('data-fb'); i.removeAttribute('data-fb'); i.src = f; } }, true);
  document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IMG') ytThumbFix(e.target); }, true);
  $$('img[data-fb]').forEach(ytThumbFix);

  // ---- Media Block: photo carousel
  $$('[data-mcar]').forEach(function (car) {
    var slides = $$('.mslide', car), n = slides.length;
    if (!n) return;
    var cur = 0, timer = null, paused = !!reduce, hover = false, vis = true;
    var cap = $('[data-mcap]', car), alb = $('[data-malbum]', car), cnt = $('[data-mcount]', car), tog = $('[data-mtoggle]', car);
    function ensure(i) {
      var im = $('img', slides[i]);
      if (im && !im.getAttribute('src') && im.getAttribute('data-src')) im.src = im.getAttribute('data-src');
    }
    function show(k) {
      cur = (k + n) % n;
      ensure(cur); ensure((cur + 1) % n);
      slides.forEach(function (s, i) {
        s.classList.toggle('is-active', i === cur);
        if (i === cur) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
      });
      var d = slides[cur];
      if (cap) cap.textContent = d.getAttribute('data-cap') || '';
      if (alb) { alb.textContent = d.getAttribute('data-album') || ''; alb.hidden = !alb.textContent; }
      if (cnt) cnt.textContent = String(cur + 1);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function run() {
      stop();
      if (n > 1 && !paused && !hover && vis && !document.hidden) timer = setInterval(function () { show(cur + 1); }, 5500);
    }
    var prev = $('[data-mprev]', car), next = $('[data-mnext]', car);
    if (prev) prev.addEventListener('click', function () { show(cur - 1); run(); });
    if (next) next.addEventListener('click', function () { show(cur + 1); run(); });
    if (tog) {
      if (paused) { tog.setAttribute('aria-pressed', 'true'); tog.setAttribute('aria-label', 'Play slideshow'); }
      tog.addEventListener('click', function () {
        paused = !paused;
        tog.setAttribute('aria-pressed', paused ? 'true' : 'false');
        tog.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        run();
      });
    }
    car.addEventListener('mouseenter', function () { hover = true; run(); });
    car.addEventListener('mouseleave', function () { hover = false; run(); });
    car.addEventListener('focusin', function () { hover = true; run(); });
    car.addEventListener('focusout', function () { hover = false; run(); });
    car.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { show(cur - 1); run(); e.preventDefault(); }
      if (e.key === 'ArrowRight') { show(cur + 1); run(); e.preventDefault(); }
    });
    var sx = null;
    car.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    car.addEventListener('touchend', function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx; sx = null;
      if (Math.abs(dx) > 40) { show(cur + (dx < 0 ? 1 : -1)); run(); }
    }, { passive: true });
    document.addEventListener('visibilitychange', run);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { vis = en[0].isIntersecting; run(); }, { threshold: 0.25 }).observe(car);
    }
    ensure(1 % n);
    run();
  });

  // ---- Media Block: video switcher
  $$('[data-mvid]').forEach(function (box) {
    var slides = $$('[data-vslide]', box), n = slides.length;
    if (!n) return;
    var cur = 0, ttl = $('[data-vtitle]', box), cap = $('[data-vcap]', box), cnt = $('[data-vcount]', box);
    slides.forEach(function (s) { s._f = Array.prototype.slice.call(s.childNodes).map(function (c) { return c.cloneNode(true); }); });
    function show(k) {
      var old = slides[cur];
      if (old.querySelector('iframe')) old.replaceChildren.apply(old, old._f.map(function (c) { return c.cloneNode(true); }));   // stop playback when leaving
      cur = (k + n) % n;
      slides.forEach(function (s, i) { s.hidden = i !== cur; });
      var d = slides[cur];
      if (ttl) ttl.textContent = d.getAttribute('data-title') || '';
      if (cap) { cap.textContent = d.getAttribute('data-cap') || ''; cap.hidden = !cap.textContent; }
      if (cnt) cnt.textContent = String(cur + 1);
      $$('img[data-fb]', d).forEach(ytThumbFix);
    }
    var prev = $('[data-vprev]', box), next = $('[data-vnext]', box);
    if (prev) prev.addEventListener('click', function () { show(cur - 1); });
    if (next) next.addEventListener('click', function () { show(cur + 1); });
  });

  // scroll result into view after search
  var res = document.getElementById('result');
  if (res && res.children.length) { res.scrollIntoView({ block: 'start' }); res.focus({ preventScroll: true }); }
})();
