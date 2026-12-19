<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/menu_illustrations.php';

$mode  = ($_GET['mode'] ?? '') === 'dine_in' ? 'dine_in' : 'browse';
$table = null;
if ($mode === 'dine_in') {
    // Masadan sipariş yalnızca QR ile oturmuş ziyaretçiye açılır (includes/auth.php seated_here).
    $table = find_table((int) ($_GET['table_id'] ?? 0));
    if ($table === null || !seated_here($table)) {
        redirect_to('qr_checkin.php');
    }
    set_active_table((int) $table['id']);
} else {
    // Oturmuş misafir menüye düz bağlantıdan dönerse kaldığı yerden sürer.
    $table = active_table();
    if ($table && !seated_here($table)) {
        $table = null;
    }
    $mode = $table ? 'dine_in' : 'browse';
}

// Masadaki oturumda daha önce verilenler.
$sent = $table ? open_table_orders((int) $table['id']) : [];

$page_title   = ($table ? 'Masa ' . $table['table_code'] . ' siparişi' : 'Menü') . ' | Fare\'nin Evi';
$active_page  = 'menu';
$body_class   = 'page-drift';
$page_scripts = ['menu.js'];

$stats  = menu_stats();
$note   = counter_note_html($stats);
$items  = db()->query('SELECT * FROM menu_items ORDER BY category, is_barista_pick DESC, id')->fetchAll();
$user   = current_user();
$byCat  = [];
$js     = [];
foreach ($items as $m) {
    $byCat[$m['category']][] = $m;
    if ((int) $m['is_available'] === 1) {
        $js[] = [
            'id'       => (int) $m['id'],
            'options'  => item_options($m['options']),
            'name'     => $m['name'],
            'price'    => (float) $m['price'],
            'drink'    => in_array($m['category'], DRINK_CATEGORIES, true),
            'roast'    => $m['roast_intensity'],
            'temp'     => $m['temp_type'],
            'flavors'  => array_values(array_filter(explode(' ', flavor_families($m['tasting_notes'])))),
            'pick'     => (int) $m['is_barista_pick'],
            'notes'    => $m['tasting_notes'],
            'pairing'  => $m['pairing_tip'],
        ];
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($table): ?>
<div class="dine-strip">
  <div class="wrap dine-strip__in">
    <p><span class="place-art"><?= place_art() ?></span><span><span class="dine-strip__say"><b>Masa <?= e($table['table_code']) ?></b> İçin Sipariş Veriyorsunuz </span><em class="qr-tag">Masa <?= e($table['table_code']) ?> · QR ile bağlandı</em> <span class="dine-strip__name"><?= e($table['table_name']) ?>, <?= e($table['zone']) ?></span></span></p>
    <a href="qr_checkin.php" data-qr-open>Masa Değiştir</a>
  </div>
</div>
<?php endif; ?>

<div class="wrap menu-page" id="menuPage">
  <div class="menu-page__main">
    <div class="page-head">
      <h1>Fare'nin <span class="accent">Menüsü</span></h1>
      <p>Her kahvenin nereden geldiğini, nasıl kavrulduğunu ve yanına ne yakıştığını tek tek yazdık. Kararsızsanız üç soruda biz önerelim.</p>
    </div>

    <p class="counter-note" id="counterNote"<?= $note === '' ? ' hidden' : '' ?>><?= icon('cup') ?><span id="counterNoteText"><?= $note ?></span></p>

    <section class="wizard storybook-corner" id="sihirbaz" aria-labelledby="wizTitle">
      <div class="wizard__q">
        <h2 id="wizTitle">Sana Özel Kahve Tavsiyesi</h2>
        <div class="wizard__progress" aria-hidden="true"><i class="is-done"></i><i></i><i></i></div>

        <fieldset data-step="temp">
          <legend>Bugün nasıl bir fincan istersin?</legend>
          <div class="wizard__opts">
            <button type="button" data-val="hot"><b>Sıcak</b><span>Ellerimi ısıtsın</span></button>
            <button type="button" data-val="cold"><b>Soğuk</b><span>Serinletsin, buzlu olsun</span></button>
          </div>
        </fieldset>
        <fieldset data-step="roast" hidden>
          <legend>Gövdesi ne kadar yoğun olsun?</legend>
          <div class="wizard__opts wizard__opts--3">
            <button type="button" data-val="soft"><b>Yumuşak</b><span>Hafif ve ferah</span></button>
            <button type="button" data-val="balanced"><b>Dengeli</b><span>Ne az ne çok</span></button>
            <button type="button" data-val="strong"><b>Güçlü</b><span>Beni uyandırsın</span></button>
          </div>
        </fieldset>
        <fieldset data-step="flavor" hidden>
          <legend>Hangi koku seni çeker?</legend>
          <div class="wizard__opts wizard__opts--3">
            <button type="button" data-val="fruity"><b>Meyve ve çiçek</b><span>Bergamot, şeftali, yasemin</span></button>
            <button type="button" data-val="cocoa"><b>Kakao ve fındık</b><span>Çikolata, badem, ceviz</span></button>
            <button type="button" data-val="spice"><b>Karamel ve baharat</b><span>Vanilya, kakule, bal</span></button>
          </div>
        </fieldset>
        <button type="button" class="wizard__back" hidden>Önceki soru</button>
      </div>
      <div class="wizard__a">
        <div class="wizard__stage" id="wizStage" aria-hidden="true">
          <?php foreach ([1, 2, 3] as $n): ?>
            <figure class="wizard__art<?= $n === 1 ? ' is-on' : '' ?>"><?= cafe_media('tavsiye-soru-' . $n, mouse_art()) ?? mouse_art() ?></figure>
          <?php endforeach; ?>
        </div>
        <div id="wizResult" aria-live="polite" hidden></div>
      </div>
    </section>

    <?= menu_filter_html() ?>

    <?php foreach (MENU_CATEGORIES as $cat): if (empty($byCat[$cat])) { continue; } ?>
      <section class="menu-section bistro" data-cat="<?= e($cat) ?>">
        <header class="bistro__head storybook-corner">
          <h2><?= e($cat) ?></h2>
          <?= spot_art($cat) ?>
        </header>
        <div class="bistro__list">
          <?php foreach ($byCat[$cat] as $m) { echo menu_card($m, $stats); } ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>

  <aside class="tray storybook-corner" id="tray" aria-label="Siparişiniz">
    <form id="trayForm" novalidate>
      <header class="tray__head">
        <?php if ($table): ?><span class="receipt-stamp">Masa <?= e($table['table_code']) ?></span><?php endif; ?>
        <h2>Siparişiniz</h2>
        <button type="button" class="icon-btn tray__close" aria-label="Siparişinizi kapat">×</button>
      </header>
      <?php if ($sent): ?>
        <section class="tray__sent">
          <h3>Gönderilmiş Siparişiniz</h3>
          <ul class="lines">
            <?php foreach ($sent as $o): foreach ($o['items'] as $i): ?>
              <li><span><?= $i['quantity'] ?> × <?= e($i['name']) ?></span><span><?= $i['unit_price'] ? e(tr_money($i['unit_price'] * $i['quantity'])) : 'Hediye' ?></span></li>
            <?php endforeach; endforeach; ?>
          </ul>
          <p class="ticket__total"><span>Gönderilen toplam</span><b><?= e(tr_money(array_sum(array_column($sent, 'total')))) ?></b></p>
          <a class="link-arrow" href="siparis_durum.php?order=<?= $sent[0]['id'] ?>">Takip et ve hesap iste <?= icon('arrow') ?></a>
        </section>
      <?php endif; ?>
      <?php if ($sent): ?><h3 class="tray__more">Yeni Ekledikleriniz</h3><?php endif; ?>
      <ul class="tray__lines" id="trayLines"></ul>

      <div class="tray__rest" id="trayRest" hidden>
        <?php if ($table): ?>
          <?php if ($user && $user['role'] === 'customer' && (int) $user['stamps'] >= STAMPS_FOR_FREE): ?>
            <label class="gift"><input type="checkbox" id="freeCoffee"><span><b>Hediye içeceğimi kullan</b><small>Damga kartınız doldu. Siparişinizdeki en yüksek fiyatlı içecek bizden.</small></span></label>
          <?php endif; ?>
          <label class="field"><span>Sipariş notu (isteğe bağlı)</span><textarea id="orderNote" rows="2" maxlength="255" placeholder="Yulaf sütü ile, şekersiz…"></textarea></label>
          <?php if ($user): ?>
            <p class="tray__who"><b><?= e($user['full_name']) ?></b> adına</p>
          <?php else: ?>
            <label class="field"><span>Adınız</span><input id="guestName" maxlength="100" autocomplete="given-name" placeholder="Siparişi kime getirelim?"></label>
            <p class="tray__who"><a href="login.php?redirect=<?= e(rawurlencode('menu.php?mode=dine_in&table_id=' . (int) $table['id'])) ?>">Giriş yaparsanız</a> bu ziyaret damga kartınıza işlenir.</p>
          <?php endif; ?>
        <?php endif; ?>
        <p class="tray__total"><span>Toplam</span><b id="trayTotal"></b></p>
        <p class="notice notice--error" id="trayError" role="alert" hidden></p>
        <?php if ($table): ?>
          <button type="submit" class="btn" id="trayGo">Siparişi Fare'ye İlet</button>
        <?php else: ?>
          <a class="btn" href="qr_checkin.php" data-qr-open>Kafedeyim, QR okut</a>
          <a class="btn btn--ghost" href="kroki.php">Masa ayırt, ön sipariş olarak ekle</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>
</div>

<button type="button" class="tray-bar" id="trayBar" hidden><span id="trayBarCount"></span><b id="trayBarTotal"></b><span>Siparişiniz</span></button>

<p class="wrap storybook-footnote">Fare'nin Notu: Moka pot ocağa konduğunda zaman biraz yavaşlar.</p>

<script>window.ATELIER_MENU = <?= js_json(['items' => $js, 'table' => $table ? (int) $table['id'] : 0, 'maxQty' => MAX_QTY, 'sent' => (bool) $sent]) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
