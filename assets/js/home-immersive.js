/* Immersive home design: pointer depth for the hero and a light tilt on cards.
   Progressive enhancement – the design is complete without this file. It does nothing for visitors who prefer reduced motion,
   on touch screens, with Save-Data on, or on low-memory / low-core devices, and it stops working while the hero is off-screen. */
(function () {
  'use strict';
  var b = document.body;
  if (!b || !b.classList.contains('hd-immersive') || !window.matchMedia) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;
  var n = navigator, c = n.connection || {};
  if (c.saveData || (n.deviceMemory && n.deviceMemory <= 2) || (n.hardwareConcurrency && n.hardwareConcurrency <= 2)) return;

  // ---- hero: --mx / --my (-1..1) drive the layers, --px / --py place the light
  var hero = document.querySelector('.hero');
  if (hero) {
    var raf = 0, mx = 0, my = 0, px = 72, py = 28, seen = true;
    var paint = function () {
      raf = 0;
      hero.style.setProperty('--mx', mx.toFixed(3));
      hero.style.setProperty('--my', my.toFixed(3));
      hero.style.setProperty('--px', px.toFixed(1) + '%');
      hero.style.setProperty('--py', py.toFixed(1) + '%');
    };
    var aim = function (x, y, lx, ly) { mx = x; my = y; px = lx; py = ly; if (!raf) raf = requestAnimationFrame(paint); };
    hero.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse' || !seen) return;
      var r = hero.getBoundingClientRect();
      var fx = (e.clientX - r.left) / r.width, fy = (e.clientY - r.top) / r.height;
      aim((fx - .5) * 2, (fy - .5) * 2, fx * 100, fy * 100);
    }, { passive: true });
    hero.addEventListener('pointerleave', function () { aim(0, 0, 72, 28); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { seen = en[0].isIntersecting; if (!seen) aim(0, 0, 72, 28); }, { threshold: 0 }).observe(hero);
    }
    hero.classList.add('is-live');
  }

  // ---- cards: --rx / --ry (degrees)
  function tilt(el, max) {
    var raf = 0, rx = 0, ry = 0;
    var paint = function () { raf = 0; el.style.setProperty('--rx', rx.toFixed(2) + 'deg'); el.style.setProperty('--ry', ry.toFixed(2) + 'deg'); };
    el.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse') return;
      var r = el.getBoundingClientRect();
      ry = ((e.clientX - r.left) / r.width - .5) * max * 2;
      rx = -((e.clientY - r.top) / r.height - .5) * max * 2;
      if (!raf) raf = requestAnimationFrame(paint);
    }, { passive: true });
    el.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') el.classList.add('is-tilt'); });
    el.addEventListener('pointerleave', function () { rx = 0; ry = 0; el.classList.remove('is-tilt'); if (!raf) raf = requestAnimationFrame(paint); });
  }
  Array.prototype.forEach.call(document.querySelectorAll('.quick a'), function (el) { tilt(el, 5); });
  Array.prototype.forEach.call(document.querySelectorAll('.upd-col'), function (el) { tilt(el, 1.4); });
})();
