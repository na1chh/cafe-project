<?php
/**
 * Masadaki QR kodun açtığı sayfa: qr_checkin.php?table=P1 (eski basılı kodlar: ?table_id=7).
 * Sayfayı açmak (GET) durumu değiştirmez; kod assets/js/scan.js ile api/check_in.php'ye POST edilir.
 * Kod verilmediyse QR okuma penceresi açılır.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$code = $_GET['table'] ?? '';
$code = is_string($code) && preg_match('~^[A-Za-z0-9]{1,10}$~', $code) ? strtoupper($code) : '';
if ($code === '' && isset($_GET['table_id'])) {
    $found = find_table((int) $_GET['table_id']);
    $code  = $found ? $found['table_code'] : '';
}

$page_title  = 'QR ile masaya otur | Fare\'nin Evi';
$active_page = 'dine';
require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head qr-page" id="qrPage" data-code="<?= e($code) ?>">
  <?php if ($code !== ''): ?>
    <h1>Masa <?= e($code) ?></h1>
    <p>Masanız hazırlanıyor, bir an bekleyin.</p>
  <?php else: ?>
    <h1>Masanızdaki QR kodu okutun</h1>
    <p>Her masada bir QR kod var. Okuttuğunuzda oturumunuz başlar ve doğrudan menüye geçersiniz.</p>
  <?php endif; ?>
  <div class="qr-result" role="status" aria-live="polite"></div>
  <button type="button" class="btn" data-qr-open>QR Okut</button>
  <a class="link-arrow" href="menu.php">Yalnızca menüye bak</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
