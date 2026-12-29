<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/menu_illustrations.php';
require_once __DIR__ . '/../includes/kazanc.php';

$period = is_string($_GET['period'] ?? null) && isset(LEDGER_PERIODS[$_GET['period']]) ? $_GET['period'] : 'daily';
$day    = ledger_date($_GET['date'] ?? null);

if (isset($_GET['ajax'])) {
    api_boot();
    require_api_admin();
    json_response(ledger_report($period, $day));
}

require_admin();

if (($_GET['export'] ?? '') === 'csv') {
    ledger_csv($period, $day);
}

$page_title   = 'Kazanç Defteri | Fare\'nin Evi';
$active_page  = 'admin';
$page_scripts = ['kazanc.js'];
$report       = ledger_report($period, $day);
$first_year   = (int) (db()->query('SELECT YEAR(MIN(created_at)) FROM table_orders')->fetchColumn() ?: date('Y'));
$tabs         = ['siparis' => 'Masa siparişleri', 'salon' => 'Canlı salon', 'rezerv' => 'Rezervasyonlar', 'menu' => 'Kahve menüsü', 'mesaj' => 'Müşteri mesajları'];
$cards        = ['today' => 'Bugün', 'week' => 'Bu hafta', 'month' => 'Bu ay', 'year' => 'Bu yıl'];

require __DIR__ . '/../includes/header.php';
?>
<div class="wrap admin ledger">
  <header class="admin__head">
    <h1>Kazanç Defteri</h1>
    <a class="btn btn--ghost btn--small" id="csvLink" href="kazanc.php?export=csv&amp;period=<?= e($period) ?>&amp;date=<?= e($report['date']) ?>">CSV / Excel Olarak İndir</a>
  </header>

  <nav class="admin-tabs" aria-label="Yönetim bölümleri">
    <?php foreach ($tabs as $key => $label): ?><a href="index.php#<?= $key ?>"><?= e($label) ?></a><?php endforeach; ?>
    <a href="kazanc.php" aria-current="page">Kazanç Defteri</a>
    <a href="fiyat_gecmisi.php">Fiyat Geçmişi</a>
  </nav>

  <p class="ledger__open">Masalarda bekleyen açık tutar <b id="openTotal"></b> <span id="openInfo"></span></p>

  <div class="ledger__cards">
    <?php foreach ($cards as $key => $label): ?>
      <section class="panel ledger__card" data-card="<?= $key ?>">
        <h2><?= e($label) ?></h2>
        <p class="ledger__sum" data-f="total"></p>
        <dl>
          <div><dt>Adisyon</dt><dd data-f="count"></dd></div>
          <div><dt>Ortalama</dt><dd data-f="average"></dd></div>
        </dl>
        <?php if ($key === 'today'): ?><p class="ledger__change" data-f="change"></p><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <section class="panel ledger__chart">
    <div class="ledger__bar">
      <div class="chips" role="group" aria-label="Dönem">
        <?php foreach (LEDGER_PERIODS as $key => $label): ?>
          <button type="button" class="chip" data-period="<?= $key ?>" aria-pressed="<?= $key === $period ? 'true' : 'false' ?>"><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <label class="field ledger__pick"><span id="pickLabel">Tarih</span>
        <input type="date" id="pickDay" max="<?= e(date('Y-m-d')) ?>">
        <input type="month" id="pickMonth" max="<?= e(date('Y-m')) ?>" hidden>
        <select id="pickYear" hidden><?php for ($y = (int) date('Y'); $y >= min($first_year, (int) date('Y')); $y--): ?><option><?= $y ?></option><?php endfor; ?></select>
      </label>
    </div>
    <h2 class="ledger__title" id="rangeTitle" aria-live="polite"></h2>
    <div class="ledger__canvas"><canvas id="ledgerChart" role="img" aria-label="Kazanç grafiği"></canvas></div>
    <p class="notice notice--error" id="ledgerError" role="alert" hidden></p>
  </section>

  <div class="ledger__split">
    <section class="panel">
      <h2>En çok kazandıran 5 ürün</h2>
      <ol class="ledger__top" id="topList"></ol>
    </section>
    <section class="panel">
      <h2>Kategori dağılımı</h2>
      <div class="ledger__cats">
        <div class="ledger__ring"><canvas id="catChart" aria-hidden="true"></canvas></div>
        <ul id="catList"></ul>
      </div>
      <h2>Son 10 adisyon</h2>
      <div class="table-scroll">
        <table class="data ledger__recent"><thead><tr><th>Tarih / saat</th><th>Masa</th><th>Ürünler</th><th>Tutar</th></tr></thead><tbody id="recentRows"></tbody></table>
      </div>
    </section>
  </div>
</div>

<script>window.ATELIER_LEDGER = <?= js_json($report) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js" integrity="sha256-dEAdc43T4D7l37O2hBIQ/ixOrYqWDEARykugt4qf2PM=" crossorigin="anonymous"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
