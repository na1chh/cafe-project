<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title   = 'Farenin Evi | Mokapot Kafe · Saklı Kahve Evi';
$active_page  = 'home';
$page_scripts = ['entrance.js'];

$table = active_table();
$media = 'assets/images/cafe/fareninevi/';
$intro = is_file(__DIR__ . '/' . $media . 'giriskismi.mp4') ? asset($media . 'giriskismi.mp4') : null;
$door  = is_file(__DIR__ . '/' . $media . 'kapiaciliyor.mp4') ? asset($media . 'kapiaciliyor.mp4') : null;

require __DIR__ . '/includes/header.php';
?>
<section class="gate" id="gate" aria-labelledby="gateTitle">
  <div class="gate__stage">
    <?php if ($intro): ?>
      <video class="gate__bg" src="<?= e($intro) ?>" muted loop playsinline preload="auto" aria-hidden="true"></video>
      <canvas class="gate__still" width="1280" height="720" aria-hidden="true"></canvas>
    <?php endif; ?>
    <?php if ($door): ?>
      <video class="gate__door" data-src="<?= e($door) ?>" muted playsinline preload="none" aria-hidden="true"></video>
    <?php endif; ?>
    <a class="gate__hotspot" href="kroki.php" data-enter>
      <span class="gate__hint">Kapıyı Tıkla · İçeri Gir</span>
    </a>
  </div>

  <div class="gate__panel">
    <span class="stamp-tag">MOKAPOT KAFE · SAKLI KAHVE EVİ</span>
    <h1 class="gate__title" id="gateTitle">Farenin Evi</h1>
    <p class="gate__lead">Ocakta mokapot fokurduyor, masanız pencerenin yanında. Kapıyı çalın, içerisi sıcak.</p>
    <div class="gate__cta">
      <a class="btn" href="kroki.php" data-enter>Yer Ayırt</a>
      <?php if ($table): ?>
        <a class="btn btn--ghost" href="menu.php?mode=dine_in&amp;table_id=<?= (int) $table['id'] ?>" data-enter>Masadasın · Sipariş Ver</a>
      <?php else: ?>
        <a class="btn btn--ghost" href="menu.php" data-enter>Menüyü Keşfet</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="gate__veil" aria-hidden="true"></div>
  <button type="button" class="gate__skip" hidden>Geç <?= icon('arrow') ?></button>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
