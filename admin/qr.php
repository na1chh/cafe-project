<?php
/** Tüm masaların yazdırılabilir QR kodları. Kod, qr_checkin.php?table=KOD adresini açar. */

declare(strict_types=1);

require_once __DIR__ . '/../includes/floorplan_svg.php';

require_admin();
$page_title   = 'Masa QR kodları | Fare\'nin Evi';
$active_page  = 'admin';
$page_scripts = ['qr.js'];
$tables       = all_tables();

require __DIR__ . '/../includes/header.php';
?>
<div class="wrap admin">
  <div class="no-print">
    <header class="admin__head"><h1>Masa QR kodları</h1><button type="button" class="btn" id="printBtn">Yazdır</button></header>
    <p><a class="text-link" href="index.php#salon">Canlı salona dön</a></p>
    <p class="notice notice--amber" id="localNote" hidden>Şu an <b>localhost</b> adresindesiniz; bu kodlar telefonda açılmaz. Masalara koyacağınız kodları siteyi canlıya aldıktan sonra kendi alan adınızdan yazdırın. Aynı ağdaki telefonla denemek için bu sayfayı bilgisayarınızın yerel IP adresiyle açın.</p>
  </div>
  <div class="qr-sheet">
    <?php foreach ($tables as $t): ?>
      <section class="qr-card">
        <div class="qr-code" data-path="qr_checkin.php?table=<?= e($t['table_code']) ?>"></div>
        <h2>Masa <?= e($t['table_code']) ?></h2>
        <p><?= e($t['table_name']) ?></p>
        <p>Oturduğunuzu bildirin ve sipariş verin.</p>
        <small class="no-print"><a href="../qr_checkin.php?table=<?= e($t['table_code']) ?>" target="_blank" rel="noopener">Test et</a></small>
      </section>
    <?php endforeach; ?>
  </div>
</div>
<script>
jQuery(function ($) {
  'use strict';
  $('.qr-code').each(function () { $(this).html(window.AtelierQR.svg(window.location.origin + window.ATELIER.base + $(this).data('path'))); });
  $('#localNote').prop('hidden', !/^(localhost|127\.|\[::1\])/.test(window.location.hostname));
  $('#printBtn').on('click', function () { window.print(); });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
