<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/floorplan_svg.php';

$page_title   = 'Oturduğunuz masayı seçin | Atelier Roast & Lounge';
$active_page  = 'dine';
$page_scripts = ['floorplan.js'];

expire_reservations();

$tables = all_tables();
$active = active_table();
$asked  = (int) ($_GET['table_id'] ?? 0);
$byZone = [];
foreach ($tables as $t) {
    $byZone[$t['zone']][] = $t;
}

require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head">
  <h1>Hangi masada oturuyorsunuz?</h1>
  <p>Masanızın üzerindeki pirinç plakada kodu yazar. Krokiden masaya dokunun ya da listeden kodu seçin.</p>
</div>

<div class="wrap seat" id="seatPage">
  <div class="seat__plan">
    <?= render_floorplan($tables, light_for(now_minutes()), 'Salon krokisi. Masalar arasında Tab ile gezinip Enter ile bilgilerini açabilirsiniz.') ?>
    <ul class="legend">
      <li><i class="is-available"></i>Müsait</li>
      <li><i class="is-reserved"></i>Rezerve, yazan dakika içinde gelecek</li>
      <li><i class="is-occupied"></i>Müşteri oturuyor</li>
      <li><i class="is-picked"></i>Sizin seçiminiz</li>
    </ul>
  </div>

  <div class="seat__side">
    <?php foreach (TABLE_ZONES as $zone): if (empty($byZone[$zone])) { continue; } ?>
      <section class="zone-card">
        <h2><?= e($zone) ?></h2>
        <div class="zone-card__codes">
          <?php foreach ($byZone[$zone] as $t): ?>
            <button type="button" class="code-btn<?= ['occupied' => ' is-busy', 'reserved' => ' is-held'][$t['status']] ?? '' ?>" data-id="<?= (int) $t['id'] ?>" data-pop-open aria-pressed="false" aria-label="Masa <?= e($t['table_code']) ?>, <?= e($t['table_name']) ?>"><?= e($t['table_code']) ?></button>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</div>

<div class="seat-bar" id="seatBar" aria-live="polite">
  <div class="wrap seat-bar__in">
    <p id="seatText">Henüz bir masa seçmediniz.</p>
    <a class="btn btn--amber is-disabled" id="seatGo" href="menu.php" aria-disabled="true" tabindex="-1">Bu Masadan Sipariş Ver <?= icon('arrow') ?></a>
  </div>
</div>

<script>window.ATELIER_SEATS = <?= js_json(['tables' => array_map('table_js', $tables), 'selected' => $asked ?: ($active ? (int) $active['id'] : 0)]) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
