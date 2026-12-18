<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/menu_illustrations.php';

$mode  = ($_GET['mode'] ?? '') === 'dine_in' ? 'dine_in' : 'browse';
$table = null;
if ($mode === 'dine_in') {
    $table = find_table((int) ($_GET['table_id'] ?? 0));
    if ($table === null) {
        redirect_to('masa_sec.php');
    }
    set_active_table((int) $table['id']);
} else {
    // Masasını daha önce seçmiş misafir menüye düz bağlantıdan dönerse kaldığı yerden sürer.
    $table = active_table();
    $mode  = $table ? 'dine_in' : 'browse';
}

// Masadaki oturumda daha önce verilenler; henüz oturulmadıysa bu masaya ait ön sipariş.
$sent    = $table ? open_table_orders((int) $table['id']) : [];
$pending = [];
$member  = current_user();
if ($table && $member) {
    expire_reservations();
    $held = active_reservation((int) $member['id']);
    if ($held && (int) $held['table_id'] === (int) $table['id']) {
        $pending = preorders_for([(int) $held['id']])[(int) $held['id']] ?? [];
    }
}

$page_title   = ($table ? 'Masa ' . $table['table_code'] . ' siparişi' : 'Menü') . ' | Fare\'nin Evi';
$active_page  = 'menu';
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
    <p><?= icon('table') ?><span><b>Masa <?= e($table['table_code']) ?></b> İçin Sipariş Veriyorsunuz <span class="dine-strip__name"><?= e($table['table_name']) ?>, <?= e($table['zone']) ?></span></span></p>
    <a href="masa_sec.php">Masa Değiştir</a>
  </div>
</div>
<?php endif; ?>

<div class="wrap menu-page" id="menuPage">
  <div class="menu-page__main">
    <div class="page-head">
      <h1>Bugünün <span class="accent">menü kâğıdı</span></h1>
      <p>Her kahvenin nereden geldiğini, nasıl kavrulduğunu ve yanına ne yakıştığını tek tek yazdık. Kararsızsanız üç soruda biz önerelim.</p>
    </div>

    <p class="counter-note" id="counterNote"<?= $note === '' ? ' hidden' : '' ?>><?= icon('cup') ?><span id="counterNoteText"><?= $note ?></span></p>

    <section class="wizard" id="sihirbaz" aria-labelledby="wizTitle">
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
      <div class="wizard__a" id="wizResult" aria-live="polite">
        <p class="wizard__wait">Üç kısa soru. Sonunda fincanınız ve yanına yakışan eşlikçi burada belirecek.</p>
      </div>
    </section>

    <nav class="menu-filter" aria-label="Menü filtresi">
      <button type="button" class="chip" data-cat="all" aria-pressed="true">Tümü</button>
      <button type="button" class="chip" data-cat="pick" aria-pressed="false"><?= icon('star') ?>Barista Tavsiyesi</button>
      <?php foreach (MENU_CATEGORIES as $cat): ?><button type="button" class="chip" data-cat="<?= e($cat) ?>" aria-pressed="false"><?= e($cat) ?></button><?php endforeach; ?>
    </nav>

    <?php foreach (MENU_CATEGORIES as $cat): if (empty($byCat[$cat])) { continue; } ?>
      <section class="menu-section bistro" data-cat="<?= e($cat) ?>">
        <header class="bistro__head">
          <h2><?= e($cat) ?></h2>
          <?= spot_art($cat === 'Fırından Tatlılar & Eşlikçiler' ? 'pastry' : 'coffee') ?>
        </header>
        <div class="bistro__list">
          <?php foreach ($byCat[$cat] as $m): $out = (int) $m['is_available'] === 0; ?>
            <?php
              $kahve   = in_array($m['category'], DRINK_CATEGORIES, true);
              $todayN  = $stats['today'][(int) $m['id']] ?? 0;
              $isStar  = in_array((int) $m['id'], $stats['star'], true);
            ?>
            <article class="menu-card<?= $out ? ' is-out' : '' ?>" id="urun-<?= (int) $m['id'] ?>" data-id="<?= (int) $m['id'] ?>" data-pick="<?= (int) $m['is_barista_pick'] ?>" data-kind="<?= $kahve ? 'coffee' : 'sweet' ?>">
              <?= menu_mini($m) ?>
              <div class="menu-card__body">
                <div class="menu-card__row">
                  <h3 class="menu-card__name"><?= e($m['name']) ?></h3>
                  <?php if ((int) $m['is_barista_pick'] === 1): ?><span class="menu-card__stamp">Barista Tavsiyesi</span><?php endif; ?>
                  <span class="menu-card__stamp menu-card__stamp--star" data-star="<?= (int) $m['id'] ?>"<?= $isStar ? '' : ' hidden' ?>>Haftanın Gözdesi</span>
                  <span class="menu-card__dots" aria-hidden="true"></span>
                  <span class="menu-card__price price"><?= e(tr_money($m['price'])) ?></span>
                  <?php if ($out): ?><span class="soldout">Bugün tükendi</span>
                  <?php else: ?><button type="button" class="btn btn--small btn--ghost menu-card__add" data-add="<?= (int) $m['id'] ?>">+ Ekle</button><?php endif; ?>
                </div>
                <p class="menu-card__meta"><span class="menu-card__notes"><?= e($m['tasting_notes']) ?></span><em class="menu-card__live" data-live="<?= (int) $m['id'] ?>" data-kind="<?= $kahve ? 'coffee' : 'sweet' ?>"<?= $todayN ? '' : ' hidden' ?>><?= $todayN ? ' &middot; ' . ($kahve ? 'Bugün ' . $todayN . ' fincan demlendi' : 'Bugün ' . $todayN . ' kişi tercih etti') : '' ?></em></p>
                <?php if (!$out) { echo variant_picker($m); } ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>

  <aside class="tray" id="tray" aria-label="Sipariş tepsisi">
    <form id="trayForm" novalidate>
      <header class="tray__head">
        <span class="receipt-stamp"><?= $table ? 'Masa ' . e($table['table_code']) : 'Tepsi' ?></span>
        <h2><?= $table ? 'Adisyon fişi' : 'Siparişiniz' ?></h2>
        <button type="button" class="icon-btn tray__close" aria-label="Tepsiyi kapat">×</button>
      </header>
      <?php if ($sent): ?>
        <section class="tray__sent">
          <h3>Mevcut / Gönderilmiş Siparişiniz</h3>
          <ul class="lines">
            <?php foreach ($sent as $o): foreach ($o['items'] as $i): ?>
              <li><span><?= $i['quantity'] ?> × <?= e($i['name']) ?></span><span><?= $i['unit_price'] ? e(tr_money($i['unit_price'] * $i['quantity'])) : 'Hediye' ?></span></li>
            <?php endforeach; endforeach; ?>
          </ul>
          <p class="ticket__total"><span>Gönderilen toplam</span><b><?= e(tr_money(array_sum(array_column($sent, 'total')))) ?></b></p>
          <a class="link-arrow" href="siparis_durum.php?order=<?= $sent[0]['id'] ?>">Takip et ve hesap iste <?= icon('arrow') ?></a>
        </section>
      <?php elseif ($pending): ?>
        <section class="tray__sent">
          <h3>Ön siparişiniz</h3>
          <ul class="lines">
            <?php $sum = 0; foreach ($pending as $i): $sum += $i['quantity'] * $i['unit_price']; ?>
              <li><span><?= $i['quantity'] ?> × <?= e($i['name']) ?></span><span><?= e(tr_money($i['quantity'] * $i['unit_price'])) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <p class="ticket__total"><span>Ön sipariş</span><b><?= e(tr_money($sum)) ?></b></p>
          <p>Oturduğunuzu bildirdiğinizde baristaya iletilecek; yeniden eklemeyin.</p>
          <a class="link-arrow" href="checkin.php?table_id=<?= (int) $table['id'] ?>">Masaya geldim <?= icon('arrow') ?></a>
        </section>
      <?php endif; ?>
      <?php if ($sent || $pending): ?><h3 class="tray__more">Ek Sipariş Sepeti</h3><?php endif; ?>
      <ul class="tray__lines" id="trayLines"></ul>

      <div class="tray__rest" id="trayRest" hidden>
        <?php if ($table): ?>
          <?php if ($user && $user['role'] === 'customer' && (int) $user['stamps'] >= STAMPS_FOR_FREE): ?>
            <label class="gift"><input type="checkbox" id="freeCoffee"><span><b>Hediye içeceğimi kullan</b><small>Damga kartınız doldu. Tepsinizdeki en yüksek fiyatlı içecek bizden.</small></span></label>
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
          <button type="submit" class="btn" id="trayGo">Siparişi Baristaya İlet</button>
        <?php else: ?>
          <a class="btn" href="masa_sec.php">Kafedeyim, masamı seç</a>
          <a class="btn btn--ghost" href="kroki.php">Masa ayırt, ön sipariş olarak ekle</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>
</div>

<button type="button" class="tray-bar" id="trayBar" hidden><span id="trayBarCount"></span><b id="trayBarTotal"></b><span>Tepsiyi aç</span></button>

<script>window.ATELIER_MENU = <?= js_json(['items' => $js, 'table' => $table ? (int) $table['id'] : 0, 'maxQty' => MAX_QTY, 'sent' => $sent || $pending]) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
