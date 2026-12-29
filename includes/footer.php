<?php
/**
 * Ortak alt bölüm. $page_scripts = ['floorplan.js', ...] ile sayfaya özel betikler eklenir.
 */
$page_scripts = $page_scripts ?? [];
$foot_user    = current_user();
?>
</main>
<?php if (($active_page ?? '') !== 'home'): /* giriş sahnesi tek ekrandır */ ?>
<footer class="site-footer">
  <?= wave('wave--green', 5) ?>
  <div class="wrap site-footer__in">
    <div>
      <p class="site-footer__brand">Fare'nin Evi</p>
      <p class="site-footer__tag">MOKAPOT KAFE · SAKLI KAHVE EVİ</p>
      <p>Salı ve cuma sabahları kavuruyoruz, her gün yavaş yavaş demliyoruz.</p>
    </div>
    <dl class="site-footer__facts">
      <div><dt>Kapı açık</dt><dd>Her gün 08:00 – 23:00</dd></div>
      <div><dt>Masa ayırtma</dt><dd>En fazla 30 dk önceden</dd></div>
      <div><dt>Damga kartı</dt><dd>6 ziyarette 1 içecek bizden</dd></div>
      <div><dt>Yazın bize</dt><dd>merhaba@fareninevi.com</dd></div>
    </dl>
    <nav aria-label="Alt gezinme">
      <a href="<?= e(base_url('qr_checkin.php')) ?>">Masadan Sipariş</a>
      <a href="<?= e(base_url('kroki.php')) ?>">Randevu</a>
      <a href="<?= e(base_url('menu.php')) ?>">Menü</a>
      <a href="<?= e(base_url('musteri_paneli.php')) ?>#mesajlar">Bize Sorun</a>
    </nav>
  </div>
</footer>
<?php endif; ?>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<?php if (($active_page ?? '') !== 'report'): /* rapor sayfasında kendini göstermez */ ?>
<a class="report-pin" id="reportPin" href="<?= e(base_url('rapor.php')) ?>" title="Proje Raporu" aria-label="Proje Raporu">
  <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/></svg>
  <span>Rapor</span>
</a>
<?php endif; ?>
<button type="button" class="to-top" id="toTop" aria-label="Yukarı çık" title="Yukarı çık" tabindex="-1">
  <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg>
</button>

<script>
window.ATELIER = <?= js_json([
    'base'   => base_url(),
    'csrf'   => csrf_token(),
    'stamps' => $foot_user ? (int) $foot_user['stamps'] : 0,
    'role'   => $foot_user['role'] ?? null,
]) ?>;
(function ($) {
  'use strict';

  var A = window.ATELIER;

  A.esc = function (v) {
    return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  A.money = function (n) {
    return Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';
  };

  A.toast = function (message, type) {
    var $t = $('<div class="toast"></div>').addClass('toast--' + (type || 'success')).text(message).appendTo('#toasts');
    setTimeout(function () { $t.addClass('is-leaving'); }, 5200);
    setTimeout(function () { $t.remove(); }, 5600);
  };

  /* Sayfa yenilenince gösterilecek bildirim */
  A.flash = function (message, type) {
    try { sessionStorage.setItem('atelier.flash', JSON.stringify([message, type || 'success'])); } catch (err) { /* özel mod */ }
  };

  /* Seçilen ürünler sayfalar arasında korunur: menüden masaya ya da ayırtma sayfasına taşınır. { urunId: adet } */
  var memory = {};
  A.tray = {
    get: function () {
      try { return JSON.parse(sessionStorage.getItem('atelier.tray')) || {}; } catch (err) { return memory; }
    },
    set: function (items) {
      memory = items;
      try { sessionStorage.setItem('atelier.tray', JSON.stringify(items)); } catch (err) { /* özel mod */ }
    },
    clear: function () { A.tray.set({}); }
  };

  /* Tüm AJAX çağrıları buradan geçer: JSON, CSRF ve Türkçe hata iletisi */
  A.api = function (method, path, data) {
    return $.ajax({
      url: A.base + 'api/' + path,
      method: method,
      data: data || {},
      dataType: 'json',
      headers: { 'X-CSRF-Token': A.csrf }
    }).then(null, function (xhr, status) {
      var body = xhr.responseJSON || {};
      return $.Deferred().reject({
        status: xhr.status,
        aborted: status === 'abort',
        body: body,
        message: body.message || 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edip yeniden deneyin.'
      });
    });
  };

  $(function () {
    var raw = null;
    try { raw = sessionStorage.getItem('atelier.flash'); sessionStorage.removeItem('atelier.flash'); } catch (err) { /* özel mod */ }
    if (raw) {
      var f = JSON.parse(raw);
      A.toast(f[0], f[1]);
    }
    $('.nav-toggle').on('click', function () {
      var open = $(this).attr('aria-expanded') !== 'true';
      $(this).attr({ 'aria-expanded': open, 'aria-label': open ? 'Menüyü kapat' : 'Menüyü aç' });
      $('#siteNav').toggleClass('is-open', open);
    });
    $('#siteNav a').on('click', function () {
      $('#siteNav').removeClass('is-open');
      $('.nav-toggle').attr('aria-expanded', false);
    });

    /* Animasyon düğmesi: body.motion-off tüm CSS/SVG hareketlerini durdurur, tercih saklanır */
    var $motion = $('#motionToggle');
    function paintMotion() {
      var on = !$('body').hasClass('motion-off');
      $motion.attr('aria-pressed', String(on)).text('Animasyon: ' + (on ? 'Açık' : 'Kapalı'));
    }
    $motion.on('click', function () {
      var off = $('body').toggleClass('motion-off').hasClass('motion-off');
      try { localStorage.setItem('pinhan.motion', off ? 'off' : 'on'); } catch (err) { /* özel mod */ }
      paintMotion();
    });
    paintMotion();
  });
})(jQuery);
</script>
<script>
/* Kapıdan geliş: kroki görseli hazır olunca (en geç 200 ms) perde dağılır; aşamalar style.css'tedir. */
(function () {
  var root = document.documentElement;
  var veil = document.getElementById('kroki-dream-veil');
  if (!root.classList.contains('entering-from-door')) { veil.remove(); return; }
  Array.prototype.forEach.call(document.querySelectorAll('#plan .tbl--badge'), function (pin, i) { pin.style.setProperty('--i', i); });
  var img = document.querySelector('#plan > img');
  var started = false;
  function start() {
    if (started) { return; }
    started = true;
    root.classList.add('dream-go');
    setTimeout(function () { veil.remove(); }, 480);
    setTimeout(function () { root.classList.remove('entering-from-door', 'dream-go'); }, 900);
  }
  if (!img || img.complete) { requestAnimationFrame(start); } else { img.addEventListener('load', start); img.addEventListener('error', start); }
  setTimeout(start, 200);
})();
</script>
<?php if (($active_page ?? '') !== 'admin') { array_unshift($page_scripts, 'scan.js'); } ?>
<?php foreach ($page_scripts as $script): ?>
<script src="<?= e(asset('assets/js/' . $script)) ?>"></script>
<?php endforeach; ?>
<script>
/* Yukarı çık (280px aşağıda görünür) ve sol alttaki Rapor düğmesi: alttaki sepet / ayırtma çubuklarının üstüne binmez. */
(function () {
  var btn = document.getElementById('toTop');
  if (!btn) { return; }
  var queued = false;
  var pin = document.getElementById('reportPin');
  function lift() {
    var h = window.innerHeight, w = window.innerWidth, up = 0, upLeft = 0;
    Array.prototype.forEach.call(document.querySelectorAll('.seat-bar, .tray-bar, .tray'), function (el) {
      var r = el.getBoundingClientRect();
      /* yalnız ekranın altına yapışık ve düğmenin köşesine uzanan çubuklar */
      if (!r.width || !r.height || r.top >= h || r.bottom < h - 40 || r.height > h * 0.45) { return; }
      if (r.right >= w - 80) { up = Math.max(up, h - r.top); }
      if (r.left <= 100) { upLeft = Math.max(upLeft, h - r.top); }
    });
    btn.style.setProperty('--lift', up + 'px');
    if (pin) { pin.style.setProperty('--lift', upLeft + 'px'); }
  }
  function paint() {
    queued = false;
    var on = window.scrollY > 280;
    btn.classList.toggle('is-on', on);
    btn.tabIndex = on ? 0 : -1;
    lift();
  }
  function queue() { if (!queued) { queued = true; requestAnimationFrame(paint); } }
  window.addEventListener('scroll', queue, { passive: true });
  window.addEventListener('resize', queue);
  document.addEventListener('click', function () { setTimeout(queue, 320); });
  btn.addEventListener('click', function () {
    var still = document.body.classList.contains('motion-off') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: still ? 'auto' : 'smooth' });
  });
  window.addEventListener('load', queue);
  /* Sepet çubuğu kaydırma olmadan da belirebilir (hidden kalkar) */
  Array.prototype.forEach.call(document.querySelectorAll('.seat-bar, .tray-bar'), function (el) {
    new MutationObserver(queue).observe(el, { attributes: true });
  });
  paint();
})();
</script>
</body>
</html>
