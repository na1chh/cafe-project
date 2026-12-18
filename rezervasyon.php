<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/floorplan_svg.php';

$table  = find_table((int) ($_GET['table_id'] ?? 0));
$guests = min(6, max(1, (int) ($_GET['guests'] ?? 2)));
if ($table === null) {
    redirect_to('kroki.php');
}
$user = require_login('rezervasyon.php?' . http_build_query(['table_id' => (int) $table['id'], 'guests' => $guests]));

$page_title   = 'Masanızı ayırtın | Fare\'nin Evi';
$active_page  = 'booking';
$page_scripts = ['menu.js'];

expire_reservations();
$table  = find_table((int) $table['id']);
$guests = min($guests, (int) $table['capacity']);
$mine   = active_reservation((int) $user['id']);
$wait   = no_show_block((int) $user['id']);

// Aynı kurallar api/create_reservation.php içinde yeniden ve kilit altında denetlenir.
$problem = '';
if ($user['role'] !== 'customer') {
    $problem = 'Masa ayırtmak için müşteri hesabıyla giriş yapın. Yönetici, masaları canlı salondan yönetir.';
} elseif ($mine) {
    $problem = 'Adınıza ayrılmış bir masa zaten var: ' . $mine['table_code'] . ', ' . minutes_left($mine['seconds_left']) . ' dakikası kaldı. Başka masa için önce onu panelinizden iptal edin.';
} elseif ($wait > 0) {
    $problem = no_show_message($wait);
} elseif ($table['status'] !== 'available') {
    $problem = 'Masa ' . $table['table_code'] . ' şu an müsait değil. Krokiden yeşil bir masa seçin.';
}

$items = db()->query('SELECT * FROM menu_items WHERE is_available = 1 ORDER BY category, id')->fetchAll();
$byCat = [];
foreach ($items as $m) {
    $byCat[$m['category']][] = $m;
}

require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head">
  <h1>Masanızı ayırtın</h1>
  <p>Son bir bakış. İsterseniz kahvenizi de şimdiden söyleyin, geldiğinizde hazırlamaya başlayalım.</p>
</div>

<?php if ($problem !== ''): ?>
  <div class="wrap blank">
    <p><?= e($problem) ?></p>
    <a class="btn" href="<?= $mine ? 'musteri_paneli.php' : 'kroki.php' ?>"><?= $mine ? 'Panelime git' : 'Krokiye dön' ?></a>
  </div>
<?php else: ?>
<form class="wrap confirm" id="resForm">
  <section class="confirm__card">
    <?= zone_scene($table['zone']) ?>
    <div class="confirm__body">
      <h2><?= e($table['table_name']) ?></h2>
      <p><?= e($table['description']) ?></p>
      <dl class="summary">
        <div><dt>Masa</dt><dd><?= e($table['table_code']) ?>, <?= e($table['zone']) ?></dd></div>
        <div><dt>Kapasite</dt><dd><?= (int) $table['capacity'] ?> kişi</dd></div>
        <div><dt>Adına</dt><dd><?= e($user['full_name']) ?></dd></div>
      </dl>
      <a class="text-link" href="kroki.php?guests=<?= $guests ?>">Başka masa seç</a>
      <fieldset class="hold">
        <legend>Kaç dakika içinde burada olursunuz?</legend>
        <div class="hold__opts">
          <?php foreach (HOLD_OPTIONS as $m): ?><label><input type="radio" name="minutes" value="<?= $m ?>" <?= $m === 20 ? 'checked' : '' ?>><span><?= $m ?> dk</span></label><?php endforeach; ?>
        </div>
        <p>Süre dolduğunda gelmediyseniz masa kendiliğinden açılır. Oturduktan sonra süre sınırı yoktur.</p>
      </fieldset>
      <label class="field"><span>Kişi sayısı</span><select id="resGuests"><?php for ($g = 1; $g <= (int) $table['capacity']; $g++): ?><option value="<?= $g ?>" <?= $g === $guests ? 'selected' : '' ?>><?= $g ?> kişi</option><?php endfor; ?></select></label>
      <label class="field"><span>Notunuz (isteğe bağlı)</span><textarea id="resNote" rows="2" maxlength="255" placeholder="Mama sandalyesi, alerji…"></textarea></label>

      <div class="confirm__order">
        <h3>Ön siparişiniz</h3>
        <ul class="lines" id="preLines"></ul>
        <p class="ticket__total"><span>Masada ödenecek</span><b id="preTotal"></b></p>
      </div>
      <p class="notice notice--error" id="resError" role="alert" hidden></p>
      <button type="submit" class="btn" id="resGo">Masayı 20 Dakika Ayırt</button>
    </div>
  </section>

  <section class="confirm__menu" aria-labelledby="preTitle">
    <h2 id="preTitle">Gelmeden söylemek ister misiniz?</h2>
    <p>Ön sipariş isteğe bağlıdır. Ödemeyi masada yaparsınız.</p>
    <?php foreach (MENU_CATEGORIES as $cat): if (empty($byCat[$cat])) { continue; } ?>
      <h3><?= e($cat) ?></h3>
      <ul class="pre-list">
        <?php foreach ($byCat[$cat] as $m): ?>
          <li data-id="<?= (int) $m['id'] ?>">
            <div class="pre-name"><?= menu_mini($m) ?><div><b><?= e($m['name']) ?></b><small><?= e($m['tasting_notes']) ?></small><?= variant_picker($m) ?></div></div>
            <span class="price"><?= e(tr_money($m['price'])) ?></span>
            <div class="stepper"><button type="button" data-step="-1" aria-label="<?= e($m['name']) ?> azalt">−</button><output>0</output><button type="button" data-step="1" aria-label="<?= e($m['name']) ?> artır">+</button></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </section>
</form>
<script>
window.ATELIER_MENU = <?= js_json(['maxQty' => MAX_QTY, 'items' => array_map(static fn($m) => ['id' => (int) $m['id'], 'name' => $m['name'], 'price' => (float) $m['price'], 'options' => item_options($m['options'])], $items)]) ?>;
window.ATELIER_RES = <?= js_json(['table_id' => (int) $table['id']]) ?>;
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
