<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title  = 'Siparişinizin durumu | Fare\'nin Evi';
$active_page = 'dine';

$ids     = open_order_ids();
$orderId = (int) ($_GET['order'] ?? 0);
if ($orderId > 0 && !in_array($orderId, $ids, true)) {
    if (can_view_order($orderId)) {
        $ids[] = $orderId;
    } else {
        $orderId = 0;
    }
}
$orderId = $orderId ?: ($ids[0] ?? 0);
$orders  = orders_payload($ids);
$current = null;
foreach ($orders as $o) {
    if ($o['id'] === $orderId) {
        $current = $o;
    }
}
// Hesap kapandıysa bu tarayıcının masa oturumu da biter.
if ($current && $current['status'] === 'closed' && (int) ($_SESSION['active_table'] ?? 0) === $current['table_id']) {
    clear_active_table();
}

$page_scripts = $current ? ['order-change.js'] : [];

require __DIR__ . '/includes/header.php';
?>
<?php if (!$current): ?>
  <div class="wrap page-head blank-page">
    <?php if (isset($_GET['iptal'])): ?><p class="notice" role="status">Siparişiniz iptal edildi.</p><?php endif; ?>
    <h1>Takip edilecek bir sipariş yok</h1>
    <p>Masanızı seçip ilk siparişinizi verdiğinizde Fare burada size haber verecek.</p>
    <a class="btn" href="qr_checkin.php" data-qr-open>Masanın QR kodunu okut</a>
  </div>
<?php else: ?>
  <?php if (isset($_GET['geldin']) && $current['status'] !== 'closed'): ?>
    <div class="wrap">
      <p class="notice welcome" role="status">Hoş geldiniz! <?= e($current['table_name']) ?> oturumunuz başladı.<?= $current['preorder'] && $current['status'] === 'received' ? ' Ön siparişiniz Fare\'ye iletildi, hazırlanıyor.' : '' ?></p>
    </div>
  <?php endif; ?>
  <?php if (isset($_GET['tasindi'])): ?>
    <div class="wrap"><p class="notice welcome" role="status">Masanız <?= e($current['table_name']) ?> olarak değiştirildi.</p></div>
  <?php elseif (isset($_GET['iptal'])): ?>
    <div class="wrap"><p class="notice welcome" role="status">Siparişiniz iptal edildi.</p></div>
  <?php endif; ?>
  <div class="wrap track" id="track" data-order="<?= $orderId ?>">
    <section class="track__main">
      <p class="track__where">Masa <?= e($current['table_code']) ?>, <?= e($current['zone']) ?></p>
      <h1 id="trackTitle" aria-live="polite"></h1>
      <p class="track__hint" id="trackHint"></p>
      <ol class="steps" id="trackSteps">
        <?php
        /* Aşama animasyonu: listedeki adlardan ilk bulunan dosya gösterilir. */
        $stageFiles = [
            'received'  => ['durum-1', 'siparis-alindi'],
            'preparing' => ['durum-2', 'hazirlaniyor', 'siparisiniz-hazirlaniyor'],
            'served'    => ['durum-3', 'hazir'],
        ];
        ?>
        <?php foreach (['received' => ['check', 'Sipariş Alındı'], 'preparing' => ['cup', 'Siparişiniz Hazırlanıyor'], 'served' => ['table', 'Masanıza Servis Edildi']] as $step => [$ikon, $ad]): $art = null; foreach ($stageFiles[$step] as $file) { $art = $art ?? cafe_media($file, icon($ikon)); } ?>
          <li data-step="<?= $step ?>"><span<?= $art !== null ? ' class="has-art"' : '' ?>><?= $art ?? icon($ikon) ?></span><b><?= e($ad) ?></b></li>
        <?php endforeach; ?>
      </ol>
      <div class="track__cta">
        <a class="btn" id="trackMore" href="menu.php?mode=dine_in&amp;table_id=<?= $current['table_id'] ?>">Ek Sipariş Ver</a>
        <button type="button" class="btn btn--ghost" id="moveOpen"<?= $current['status'] === 'closed' ? ' hidden' : '' ?>>Masa Değiştir</button>
        <button type="button" class="btn btn--ghost" id="editOpen"<?= $current['status'] === 'closed' ? ' hidden' : '' ?>>Siparişi Değiştir</button>
        <button type="button" class="btn btn--ghost" id="billGo"<?= $current['status'] === 'closed' ? ' hidden' : '' ?><?= $current['bill'] ? ' disabled' : '' ?>><?= $current['bill'] ? 'Hesap istendi' : 'Hesap İste' ?></button>
        <?php if (!current_user()): ?><a class="link-arrow" href="login.php?redirect=<?= e(rawurlencode('siparis_durum.php?order=' . $orderId)) ?>">Giriş yap, bu ziyaret damgana sayılsın</a><?php endif; ?>
      </div>
    </section>
    <aside class="track__side" id="trackOrders"></aside>
  </div>

  <dialog class="dialog" id="moveDialog" aria-labelledby="moveTitle">
    <div class="dialog__head"><h2 id="moveTitle">Masa Değiştir</h2><button type="button" class="link-btn" data-close>Kapat</button></div>
    <div class="dialog__body">
      <div class="picks" id="moveList"></div>
      <div class="dialog__foot"><button type="button" class="btn" id="moveGo" disabled>Bu masaya geç</button></div>
    </div>
  </dialog>

  <dialog class="dialog" id="editDialog" aria-labelledby="editTitle">
    <div class="dialog__head"><h2 id="editTitle">Siparişi Değiştir</h2><button type="button" class="link-btn" data-close>Kapat</button></div>
    <div class="dialog__body">
      <div id="editLocked" hidden><p class="notice"></p><a class="btn" href="menu.php">Ek Ürün Ekle</a></div>
      <div id="editBody" hidden>
        <ul class="edit-lines" id="editLines"></ul>
        <label class="field"><span>Menüden ürün ekle</span><select id="editAdd"></select></label>
        <p class="ticket__total"><span>Yeni toplam</span><b id="editTotal"></b></p>
      </div>
      <div class="dialog__foot"><button type="button" class="btn btn--ghost" id="editCancel" hidden>Siparişi iptal et</button><button type="button" class="btn" id="editSave" hidden>Değişikliği kaydet</button></div>
    </div>
  </dialog>

  <script>
  jQuery(function ($) {
    'use strict';
    var A = window.ATELIER, id = <?= $orderId ?>, rank = { received: 0, preparing: 1, served: 2, closed: 3 }, last = null;
    var text = {
      received: ['Siparişiniz Fare\'de', 'Sıraya girdi. Hazırlanmaya başladığında bu sayfa kendiliğinden güncellenir.'],
      preparing: ['Kahveniz demleniyor', 'Fare şu an sizin fincanınızla ilgileniyor. Yerinizden kalkmayın, biz getiriyoruz.'],
      served: ['Afiyet olsun', 'Siparişiniz masanızda. Canınız bir şey daha çekerse buradayız.'],
      closed: ['Hesabınız kapatıldı', 'Bizi ziyaret ettiğiniz için teşekkürler. Yine bekleriz.']
    };

    function paint(orders) {
      var main = orders.filter(function (o) { return o.id === id; })[0];
      if (!main) { return; }
      if (last && last !== main.status && main.status === 'served') { A.toast('Siparişiniz masanıza geldi. Afiyet olsun!'); }
      last = main.status;
      $('#moveOpen, #editOpen').prop('hidden', main.status === 'closed');
      $('#billGo').prop('hidden', main.status === 'closed').prop('disabled', main.bill).text(main.bill ? 'Hesap istendi' : 'Hesap İste');
      $('#trackTitle').text(text[main.status][0]);
      $('#trackHint').text(text[main.status][1]);
      $('#trackSteps li').each(function () {
        var r = rank[$(this).data('step')], now = rank[main.status];
        $(this).toggleClass('is-done', r < now || now >= 2).toggleClass('is-now', r === now && now < 2).attr('aria-current', r === now ? 'step' : null);
      });
      if (main.status === 'closed') { $('#trackMore').text('Yeniden QR okut').attr({ href: 'qr_checkin.php', 'data-qr-open': '' }); }
      $('#trackOrders').html(orders.map(function (o) {
        return '<section class="ticket' + (o.id === id ? ' is-main' : '') + '"><header><h2>' + (o.id === id ? 'Siparişiniz' : 'Önceki siparişiniz') + '</h2><span class="status status--' + o.status + '">' + A.esc(o.status_label) + '</span></header>' +
          '<p class="ticket__meta">#' + o.id + ', masa ' + A.esc(o.table_code) + ', saat ' + o.time + '</p><ul class="lines">' + o.items.map(function (i) {
            return '<li><span>' + i.quantity + ' × ' + A.esc(i.name) + '</span><span>' + (i.unit_price ? A.money(i.unit_price * i.quantity) : 'Hediye') + '</span></li>';
          }).join('') + '</ul>' + (o.note ? '<p class="ticket__note">' + A.esc(o.note) + '</p>' : '') +
          '<p class="ticket__total"><span>Toplam</span><b>' + A.money(o.total) + '</b></p></section>';
      }).join(''));
    }

    $('#billGo').on('click', function () {
      var $btn = $(this).prop('disabled', true);
      A.api('POST', 'request_bill.php', { table_id: <?= (int) $current['table_id'] ?> }).done(function (res) {
        $btn.text('Hesap istendi');
        A.toast(res.message);
      }).fail(function (err) {
        $btn.prop('disabled', false);
        A.toast(err.message, 'error');
      });
    });

    paint(<?= js_json($orders) ?>);
    $('#track').on('refresh', function () { A.api('GET', 'get_order_status.php', { order_id: id }).done(function (res) { paint(res.orders); }); });
    var timer = setInterval(function () {
      if (document.hidden || last === 'closed') { return; }
      A.api('GET', 'get_order_status.php', { order_id: id }).done(function (res) { paint(res.orders); });
    }, 5000);
    $(window).on('pagehide', function () { clearInterval(timer); });
  });
  </script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
