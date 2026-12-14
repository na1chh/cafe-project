<?php
/**
 * Masadaki QR kodun açtığı ekran: checkin.php?table_id=7
 * Sayfayı açmak durumu değiştirmez; masa yalnızca düğmeye basılınca "Oturuyor" olur.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/floorplan_svg.php';

expire_reservations();

$table = find_table((int) ($_GET['table_id'] ?? 0));
if ($table === null) {
    redirect_to('masa_sec.php');
}
$id      = (int) $table['id'];
$user    = current_user();
$held    = $table['status'] === 'reserved' ? table_reservation($id) : null;
$isMine  = $held && $user && (int) $held['user_id'] === (int) $user['id'];
$other   = $user ? active_reservation((int) $user['id']) : null;
$other   = $other && (int) $other['table_id'] !== $id ? $other : null;
$left    = $held ? minutes_left($held['seconds_left']) : 0;

$page_title  = 'Masa ' . $table['table_code'] . ' | Atelier Roast & Lounge';
$active_page = 'dine';
require __DIR__ . '/includes/header.php';
?>
<div class="wrap checkin">
  <section class="confirm__card">
    <?= zone_scene($table['zone']) ?>
    <div class="confirm__body">
      <h1>Masa <?= e($table['table_code']) ?></h1>
      <p><?= e($table['table_name']) ?>, <?= e($table['zone']) ?>, <?= (int) $table['capacity'] ?> kişilik.</p>

      <?php if ($held && !$isMine): ?>
        <p class="notice notice--amber">Bu masa <?= $left ?> dakika içinde gelecek bir misafirimize ayrıldı.</p>
        <?php if (!$user): ?>
          <a class="btn" href="login.php?redirect=<?= e(rawurlencode('checkin.php?table_id=' . $id)) ?>">Ben ayırttım, giriş yapayım</a>
        <?php endif; ?>
        <a class="btn btn--ghost" href="kroki.php">Müsait masaları göster</a>
      <?php else: ?>
        <?php if ($isMine): ?>
          <p class="notice">Hoş geldiniz <?= e(explode(' ', $user['full_name'])[0]) ?>, masanız sizi bekliyor. Oturduktan sonra süre sınırı yok.</p>
        <?php elseif ($table['status'] === 'occupied'): ?>
          <p class="notice">Bu masada oturan var. Arkadaşlarınıza katıldıysanız ya da siz oturuyorsanız devam edin.</p>
        <?php else: ?>
          <p class="notice">Masa müsait. Oturduğunuzu bildirin; krokide "Oturuyor" görünsün, siz menüye geçin.</p>
        <?php endif; ?>
        <?php if ($other): ?><p class="notice notice--amber">Adınıza ayrılan <?= e($other['table_code']) ?> masası, burada oturduğunuzda başka misafirlere açılır.</p><?php endif; ?>
        <p class="notice notice--error" id="checkError" role="alert" hidden></p>
        <button type="button" class="btn" id="checkGo"><?= $isMine ? 'Masaya Geldim, Oturdum (Check-in)' : ($table['status'] === 'occupied' ? 'Masaya Katıl &amp; Menüye Geç' : 'Bu Masaya Oturdum &amp; Menüye Geç') ?></button>
        <?php if (!$user): ?><p class="checkin__login">Masayı önceden ayırttıysanız ya da damga topluyorsanız <a href="login.php?redirect=<?= e(rawurlencode('checkin.php?table_id=' . $id)) ?>">giriş yapın</a>.</p><?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</div>
<script>
jQuery(function ($) {
  'use strict';
  var A = window.ATELIER;
  $('#checkGo').on('click', function () {
    var $btn = $(this).prop('disabled', true);
    A.api('POST', 'check_in.php', { table_id: <?= $id ?> }).done(function (res) {
      A.flash(res.message);
      window.location.href = A.base + res.redirect;
    }).fail(function (err) {
      $('#checkError').text(err.message).prop('hidden', false);
      $btn.prop('disabled', false);
    });
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
