/* =====================================================================
 * Ana sayfa hero: fare hareketine çok hafif derinlik (±8px).
 * body.motion-off ya da "hareketi azalt" tercihi açıkken devre dışıdır.
 * =================================================================== */
(function () {
  'use strict';

  var hero = document.querySelector('.hero');
  if (!hero || !window.matchMedia) { return; }

  var MAX = 8, frame = 0, x = 0, y = 0;
  var wide = window.matchMedia('(min-width: 960px)');
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

  function still() { return document.body.classList.contains('motion-off') || reduced.matches || !wide.matches; }

  function paint() {
    frame = 0;
    hero.style.setProperty('--px', (still() ? 0 : x).toFixed(1) + 'px');
    hero.style.setProperty('--py', (still() ? 0 : y).toFixed(1) + 'px');
  }
  function queue() { if (!frame) { frame = window.requestAnimationFrame(paint); } }
  function reset() { x = 0; y = 0; queue(); }

  hero.addEventListener('pointermove', function (ev) {
    if (ev.pointerType !== 'mouse' || still()) { return; }
    var r = hero.getBoundingClientRect();
    x = -((ev.clientX - r.left) / r.width - 0.5) * 2 * MAX;
    y = -((ev.clientY - r.top) / r.height - 0.5) * 2 * MAX;
    queue();
  });
  hero.addEventListener('pointerleave', reset);

  /* Animasyon düğmesine basılır basılmaz derinlik sıfırlanır */
  new MutationObserver(function () { if (still()) { reset(); paint(); } })
    .observe(document.body, { attributes: true, attributeFilter: ['class'] });
}());
