<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title   = 'Fare\'nin Evi | Mokapot Kafe · Saklı Kahve Evi';
$active_page  = 'home';
$page_scripts = ['entrance.js'];

$table = active_table();
if ($table && !seated_here($table)) {
    $table = null;
}
// Dosya cafe/ ya da cafe/fareninevi/ altında aranır; uzantıya göre <video> ya da <img> basılır.
$find  = static fn(string $name, array $exts): ?string => cafe_image($name, $exts) ?? cafe_image('fareninevi/' . $name, $exts);
$isGif = static fn(string $url): bool => str_ends_with((string) parse_url($url, PHP_URL_PATH), '.gif');
// -hd: aynı görüntünün 1080p'ye büyütülüp keskinleştirilmiş kopyası; yoksa asıl dosya.
$intro = $find('giriskismi-hd', ['mp4']) ?? $find('giriskismi', ['mp4', 'gif']);
$door  = $find('kapiaciliyor-hd', ['mp4']) ?? $find('kapiaciliyor', ['mp4', 'webm', 'gif']);

require __DIR__ . '/includes/header.php';
?>
<section class="gate" id="gate" aria-labelledby="gateTitle">
  <div class="gate__stage">
    <?php if ($intro): ?>
      <?php if ($isGif($intro)): ?>
        <img class="gate__bg" src="<?= e($intro) ?>" alt="">
      <?php else: ?>
        <video class="gate__bg" src="<?= e($intro) ?>" muted loop playsinline preload="auto" aria-hidden="true"></video>
      <?php endif; ?>
      <canvas class="gate__still" width="1920" height="1080" aria-hidden="true"></canvas>
    <?php endif; ?>
    <?php if ($door): ?>
      <?php if ($isGif($door)): ?>
        <img class="gate__door" data-src="<?= e($door) ?>" alt="">
      <?php else: ?>
        <video class="gate__door" data-src="<?= e($door) ?>" muted playsinline preload="none" aria-hidden="true"></video>
      <?php endif; ?>
    <?php endif; ?>
    <a class="gate__hotspot" href="kroki.php" data-enter aria-label="Kafeye gir">
      <span class="gate__glow" aria-hidden="true"></span>
      <span class="gate__spill" aria-hidden="true"></span>
      <span class="gate__hint">İçeri girmek için kapıya dokun</span>
    </a>
  </div>

  <div class="gate__panel">
    <span class="stamp-tag">MOKAPOT KAFE · SAKLI KAHVE EVİ</span>
    <h1 class="gate__title" id="gateTitle">Fare'nin Evi</h1>
    <p class="gate__lead">Ocakta mokapot fokurduyor, masanız pencerenin yanında. Kapıyı çalın, içerisi sıcak.</p>
    <?php $me = current_user(); ?>
    <div class="gate__account">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c.8-4 3.6-5.6 7-5.6s6.2 1.6 7 5.6"/></svg>
      <?php if ($me === null): ?>
        <a class="gate__account-main" href="login.php">Giriş Yap</a>
        <a class="gate__account-side" href="register.php">Kayıt Ol</a>
      <?php else: ?>
        <a class="gate__account-main" href="<?= $me['role'] === 'admin' ? 'admin/index.php' : 'musteri_paneli.php' ?>"><span>Hoş geldin, <?= e(explode(' ', trim($me['full_name']))[0]) ?></span> · <?= $me['role'] === 'admin' ? 'Yönetim' : 'Hesabım' ?></a>
        <a class="gate__account-side" href="logout.php">Çıkış</a>
      <?php endif; ?>
    </div>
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
