<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/fiyat_gecmisi.php';

require_admin();

$ready = price_log_ready();
$items = $ready ? price_log_items() : [];
$item  = is_string($_GET['urun'] ?? null) && isset($items[(int) $_GET['urun']]) ? (int) $_GET['urun'] : 0;
$kind  = is_string($_GET['tur'] ?? null) && isset(PRICE_LOG_KINDS[$_GET['tur']]) ? $_GET['tur'] : '';
$page  = is_string($_GET['sayfa'] ?? null) ? min(100000, max(1, (int) $_GET['sayfa'])) : 1;
$log   = $ready ? price_log($item, $kind, $page) : ['events' => [], 'more' => false];
$link  = static fn(int $p) => 'fiyat_gecmisi.php?' . http_build_query(array_filter(['urun' => $item, 'tur' => $kind, 'sayfa' => $p > 1 ? $p : 0]));

$page_title  = 'Fiyat Geçmişi | Fare\'nin Evi';
$active_page = 'admin';
$tabs        = ['siparis' => 'Masa siparişleri', 'salon' => 'Canlı salon', 'rezerv' => 'Rezervasyonlar', 'menu' => 'Kahve menüsü', 'mesaj' => 'Müşteri mesajları'];

require __DIR__ . '/../includes/header.php';
?>
<div class="wrap admin">
  <header class="admin__head">
    <h1>Fiyat Geçmişi</h1>
  </header>

  <nav class="admin-tabs" aria-label="Yönetim bölümleri">
    <?php foreach ($tabs as $key => $label): ?><a href="index.php#<?= $key ?>"><?= e($label) ?></a><?php endforeach; ?>
    <a href="kazanc.php">Kazanç Defteri</a>
    <a href="fiyat_gecmisi.php" aria-current="page">Fiyat Geçmişi</a>
  </nav>

  <?php if (!$ready): ?>
    <p class="notice notice--error" role="alert">Geçmiş tablosu oluşturulamadı; veritabanı kullanıcısının tablo oluşturma (CREATE) yetkisi olmayabilir. Menü fiyatları yine de değiştirilebilir.</p>
  <?php else: ?>
  <form class="panel price-filter" method="get">
    <label class="field"><span>Ürün</span><select name="urun"><option value="0">Tüm ürünler</option><?php foreach ($items as $id => $name): ?><option value="<?= (int) $id ?>"<?= (int) $id === $item ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>İşlem</span><select name="tur"><option value="">Tüm işlemler</option><?php foreach (PRICE_LOG_KINDS as $k => $label): ?><option value="<?= e($k) ?>"<?= $k === $kind ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <button type="submit" class="btn">Göster</button>
  </form>

  <?php if (!$log['events']): ?>
    <section class="panel"><p class="empty"><?= $item || $kind !== '' || $page > 1 ? 'Bu seçimle eşleşen bir fiyat değişikliği yok.' : 'Henüz kayıt yok. Menüde bir fiyat değiştiğinde burada eski ve yeni hâliyle görünür.' ?></p></section>
  <?php else: ?>
  <ol class="price-log">
    <?php foreach ($log['events'] as $rows): $head = $rows[0]; $n = count($rows); $at = strtotime($head['created_at']); ?>
      <li class="panel price-log__item">
        <header>
          <span class="status price-log__kind--<?= e($head['kind']) ?>"><?= e(PRICE_LOG_KINDS[$head['kind']]) ?></span>
          <b><?= e($head['summary'] !== '' ? $head['summary'] : $head['item_name']) ?></b>
          <small><time datetime="<?= e(date('c', $at)) ?>"><?= e(date('d.m.Y H:i', $at)) ?></time><?= $head['admin_name'] !== '' ? ', ' . e($head['admin_name']) : '' ?></small>
        </header>
        <?php if ($n > 3): ?><details><summary><?= $n ?> ürünün fiyatını göster</summary><?php endif; ?>
        <ul>
          <?php foreach ($rows as $row): $was = (float) $row['old_price']; $now = (float) $row['new_price']; ?>
            <li><span><?= e($row['item_name']) ?></span><span class="num"><s><?= e(tr_money($was)) ?></s> <i aria-hidden="true">→</i> <b><?= e(tr_money($now)) ?></b></span><em class="<?= $now >= $was ? 'is-up' : 'is-down' ?>"><?= e(price_change_label($was, $now)) ?></em></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($n > 3): ?></details><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
  <?php if ($page > 1 || $log['more']): ?>
  <nav class="price-pages" aria-label="Sayfalar">
    <?php if ($page > 1): ?><a class="btn btn--ghost btn--small" href="<?= e($link($page - 1)) ?>">Daha yeni</a><?php endif; ?>
    <?php if ($log['more']): ?><a class="btn btn--ghost btn--small" href="<?= e($link($page + 1)) ?>">Daha eski</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
