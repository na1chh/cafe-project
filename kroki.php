<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/floorplan_svg.php';

$page_title   = 'Canlı kroki ve masa ayırtma | Fare\'nin Evi';
$active_page  = 'booking';
$page_scripts = ['floorplan.js'];

expire_reservations();

$guests = min(6, max(1, (int) ($_GET['guests'] ?? 2)));
$tables = all_tables();

require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head">
  <h1>Köşenizi krokiden seçin</h1>
  <p>Salon şu an böyle görünüyor. Yeşil bir masayı en fazla <?= max(HOLD_OPTIONS) ?> dakika önceden ayırtın; gelince dilediğiniz kadar oturun.</p>
</div>

<div class="wrap" id="bookPage">
  <form class="controls controls--live" id="slotForm">
    <label class="field"><span>Kişi sayısı</span>
      <select id="fGuests">
        <?php for ($g = 1; $g <= 6; $g++): ?><option value="<?= $g ?>" <?= $g === $guests ? 'selected' : '' ?>><?= $g ?> kişi</option><?php endfor; ?>
      </select>
    </label>
    <div class="chips" role="group" aria-label="Filtreler">
      <button type="button" class="chip" data-zone="" aria-pressed="true">Tümü</button>
      <?php foreach (TABLE_ZONES as $z): ?><button type="button" class="chip" data-zone="<?= e($z) ?>" aria-pressed="false"><?= e($z) ?></button><?php endforeach; ?>
      <button type="button" class="chip" data-filter="outlet" aria-pressed="false"><?= icon('bolt') ?>Priz olsun</button>
      <button type="button" class="chip" data-filter="quiet" aria-pressed="false"><?= icon('book') ?>Sessiz olsun</button>
    </div>
    <p class="mood" id="mood" aria-live="polite"></p>
  </form>

  <?= render_floorplan($tables, light_for(now_minutes()), 'Canlı salon krokisi. Masalar arasında Tab ile gezinip Enter ile bilgilerini açabilirsiniz.') ?>
  <ul class="legend">
    <li><i class="is-available"></i>Müsait</li>
    <li><i class="is-reserved"></i>Rezerve, yazan dakika içinde gelecek</li>
    <li><i class="is-occupied"></i>Müşteri oturuyor</li>
    <li><?= icon('bolt') ?>Priz</li>
    <li><?= icon('book') ?>Sessiz köşe</li>
  </ul>
</div>

<script>window.ATELIER_BOOK = <?= js_json(['tables' => array_map('table_js', $tables), 'selected' => (int) ($_GET['table_id'] ?? 0)]) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
