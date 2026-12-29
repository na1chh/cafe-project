<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/floorplan_svg.php';

$admin        = require_admin();
$page_title   = 'İşletme paneli | Fare\'nin Evi';
$active_page  = 'admin';
$page_scripts = ['floorplan.js', 'qr.js', 'admin.js'];
$tables       = all_tables();

$tabs = ['siparis' => 'Masa siparişleri', 'salon' => 'Canlı salon', 'rezerv' => 'Rezervasyonlar', 'menu' => 'Kahve menüsü', 'mesaj' => 'Müşteri mesajları'];

require __DIR__ . '/../includes/header.php';
?>
<div class="wrap admin">
  <header class="admin__head">
    <h1>İşletme paneli</h1>
    <ul class="counts" id="counts" aria-live="polite"></ul>
  </header>

  <div class="admin-tabs" role="tablist" aria-label="Yönetim bölümleri">
    <?php foreach ($tabs as $key => $label): ?>
      <button type="button" role="tab" id="tab-<?= $key ?>" data-tab="<?= $key ?>" aria-controls="pane-<?= $key ?>" aria-selected="<?= $key === 'siparis' ? 'true' : 'false' ?>" <?= $key === 'siparis' ? '' : 'tabindex="-1"' ?>><?= e($label) ?> <b class="dot" data-badge="<?= $key ?>" hidden></b></button>
    <?php endforeach; ?>
    <a href="kazanc.php">Kazanç Defteri</a>
    <a href="fiyat_gecmisi.php">Fiyat Geçmişi</a>
  </div>

  <!-- 1) Canlı siparişler -->
  <section id="pane-siparis" role="tabpanel" aria-labelledby="tab-siparis">
    <div class="board">
      <section class="lane"><h2>Yeni gelen <b data-lane-count="received"></b></h2><div data-lane="received"></div></section>
      <section class="lane"><h2>Hazırlanıyor <b data-lane-count="preparing"></b></h2><div data-lane="preparing"></div></section>
      <section class="lane"><h2>Servis edildi <b data-lane-count="served"></b></h2><div data-lane="served"></div></section>
    </div>
  </section>

  <!-- 2) Salon -->
  <section id="pane-salon" role="tabpanel" aria-labelledby="tab-salon" hidden>
    <div class="admin-grid">
      <div>
        <?= render_floorplan($tables, light_for(now_minutes()), 'Canlı salon krokisi') ?>
        <ul class="legend"><li><i class="is-available"></i>Müsait</li><li><i class="is-reserved"></i>Rezerve, yazan dakika içinde gelecek</li><li><i class="is-occupied"></i>Müşteri oturuyor</li></ul>
      </div>
      <div class="stack">
        <section class="panel" id="tablePanel" aria-live="polite"><h2>Masa durumu</h2><p class="empty">Durumunu değiştirmek için krokiden bir masa seçin.</p></section>
        <p><a class="link-arrow" href="qr.php">Tüm masaların QR kodlarını yazdır <?= icon('arrow') ?></a></p>
        <section class="panel">
          <h2>Yeni masa ekle</h2>
          <form id="tableForm" class="form-2">
            <label class="field"><span>Kod</span><input name="table_code" maxlength="6" placeholder="S7" required></label>
            <label class="field"><span>Kapasite</span><select name="capacity"><?php for ($i = 1; $i <= 6; $i++): ?><option <?= $i === 2 ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
            <label class="field full"><span>Ad</span><input name="table_name" maxlength="80" placeholder="Kitaplık Yanı" required></label>
            <label class="field"><span>Bölge</span><select name="zone"><?php foreach (TABLE_ZONES as $z): ?><option <?= $z === 'Orta Halka' ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Biçim</span><select name="shape"><?php foreach (TABLE_SHAPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
            <label class="field full"><span>Atmosfer açıklaması</span><textarea name="description" rows="2" maxlength="1000" required></textarea></label>
            <label class="check"><input type="checkbox" name="has_outlet" value="1">Priz var</label>
            <label class="check"><input type="checkbox" name="is_quiet" value="1">Sessiz köşe</label>
            <input type="hidden" name="pos_x"><input type="hidden" name="pos_y">
            <button type="button" class="btn btn--ghost full" id="placeBtn" aria-pressed="false">Yerini krokide göster</button>
            <button type="submit" class="btn full">Masayı ekle</button>
          </form>
        </section>
      </div>
    </div>
  </section>

  <!-- 3) Rezervasyonlar -->
  <section id="pane-rezerv" role="tabpanel" aria-labelledby="tab-rezerv" hidden>
    <div class="chips" role="group" aria-label="Rezervasyon filtresi">
      <button type="button" class="chip" data-res-filter="active" aria-pressed="true">Yolda ve masada</button>
      <button type="button" class="chip" data-res-filter="today" aria-pressed="false">Bugün</button>
      <button type="button" class="chip" data-res-filter="past" aria-pressed="false">Geçmiş</button>
    </div>
    <div class="panel table-scroll">
      <table class="data"><thead><tr><th>Ayırttığı saat</th><th>Masa</th><th>Misafir</th><th>Ön sipariş ve not</th><th>Durum</th><th></th></tr></thead><tbody id="resRows"></tbody></table>
    </div>
  </section>

  <!-- 4) Menü -->
  <section id="pane-menu" role="tabpanel" aria-labelledby="tab-menu" hidden>
    <div class="panel panel--menu">
      <div class="panel__bar"><h2>Menü</h2><div class="panel__acts"><button type="button" class="btn btn--small btn--ghost" id="bulkOpen">Toplu Fiyat Güncelleme</button><button type="button" class="btn btn--small" id="newItem">Yeni ürün ekle</button></div></div>
      <div class="notice bulk-undo" id="bulkUndo" hidden><p id="bulkUndoText"></p><button type="button" class="btn btn--small btn--ghost" id="bulkUndoBtn">Son Toplu İşlemi Geri Al</button></div>
      <div class="table-scroll"><table class="data"><thead><tr><th>Ürün</th><th>Kategori</th><th>Fiyat</th><th>Fare'nin Tavsiyesi</th><th>Stok</th><th></th></tr></thead><tbody id="menuRows"></tbody></table></div>
    </div>
  </section>

  <!-- 5) Mesajlar -->
  <section id="pane-mesaj" role="tabpanel" aria-labelledby="tab-mesaj" hidden>
    <div class="inbox">
      <div class="inbox__list" id="threadList"></div>
      <section class="panel inbox__thread" id="threadPane"><p class="empty">Okumak için soldan bir konuşma seçin.</p></section>
    </div>
  </section>
</div>

<dialog class="dialog dialog--wide" id="itemDialog" aria-labelledby="itemTitle">
  <form id="itemForm">
    <header class="dialog__head"><h2 id="itemTitle">Yeni ürün</h2><button type="button" class="icon-btn" data-dismiss aria-label="Kapat">×</button></header>
    <div class="dialog__body form-2">
      <input type="hidden" name="id">
      <label class="field"><span>Ürün adı</span><input name="name" maxlength="100" required></label>
      <label class="field"><span>Kategori</span><select name="category"><?php foreach (MENU_CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Çekirdek kökeni ya da etiket</span><input name="origin_or_tag" maxlength="100" placeholder="Kenya Nyeri, 1.800 m" required></label>
      <label class="field"><span>Fiyat (TL)</span><input name="price" inputmode="decimal" placeholder="145,50" required></label>
      <label class="field full"><span>Tadım notları (virgülle ayırın)</span><input name="tasting_notes" maxlength="150" placeholder="Frenk üzümü, limon, kızılcık" required></label>
      <label class="field full"><span>Hikâyesi</span><textarea name="description" rows="4" maxlength="1500" required></textarea></label>
      <label class="field full"><span>Eşlikçi tavsiyesi</span><input name="pairing_tip" maxlength="150" required></label>
      <label class="field full"><span>Çeşitler (isteğe bağlı, virgülle ayırın)</span><input name="options" maxlength="255" placeholder="Ekşi Vişneli, Taze Çilekli"></label>
      <label class="field"><span>Kavrum</span><select name="roast_intensity"><option value="soft">Açık</option><option value="balanced">Orta</option><option value="strong">Koyu</option><option value="none">Yok (tatlı, eşlikçi)</option></select></label>
      <label class="field"><span>Servis</span><select name="temp_type"><option value="hot">Sıcak</option><option value="cold">Soğuk</option><option value="none">Yok (tatlı, eşlikçi)</option></select></label>
      <label class="check"><input type="checkbox" name="is_barista_pick" value="1">Fare'nin Tavsiyesi</label>
      <label class="check"><input type="checkbox" name="is_available" value="1">Stokta var</label>
      <p class="notice notice--error full" id="itemError" role="alert" hidden></p>
    </div>
    <footer class="dialog__foot"><button type="button" class="btn btn--ghost" data-dismiss>Vazgeç</button><button type="submit" class="btn">Kaydet</button></footer>
  </form>
</dialog>

<dialog class="dialog dialog--wide" id="bulkDialog" aria-labelledby="bulkTitle">
  <form id="bulkForm" novalidate>
    <header class="dialog__head"><h2 id="bulkTitle">Toplu Fiyat Güncelleme</h2><button type="button" class="icon-btn" data-dismiss aria-label="Kapat">×</button></header>
    <div class="dialog__body form-2">
      <fieldset class="bulk-set"><legend>İşlem türü</legend>
        <div class="hold__opts bulk-mode">
          <label><input type="radio" name="mode" value="increase" checked><span>Zam (+)</span></label>
          <label><input type="radio" name="mode" value="decrease"><span>İndirim (−)</span></label>
        </div>
      </fieldset>
      <div class="bulk-set">
        <label class="field"><span>Yüzde (%)</span><input name="percent" inputmode="decimal" maxlength="6" placeholder="12,5" autocomplete="off" aria-describedby="bulkError"></label>
        <div class="chips" role="group" aria-label="Hızlı yüzde seçimi"><?php foreach ([10, 20, 30] as $p): ?><button type="button" class="chip" data-percent="<?= $p ?>" aria-pressed="false">%<?= $p ?></button><?php endforeach; ?></div>
      </div>
      <label class="field"><span>Kapsam</span><select name="category"><option value="all">Tüm Ürünler</option><?php foreach (MENU_CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Yuvarlama</span><select name="rounding"><option value="integer">Tam TL'ye yuvarla (önerilen)</option><option value="none">Kuruşlu (2 ondalık)</option><option value="five">5 TL katına yuvarla</option></select></label>
      <p class="notice notice--error full" id="bulkError" role="alert" hidden></p>
      <section class="bulk-preview full" aria-labelledby="bulkCount">
        <h3 id="bulkCount" aria-live="polite"></h3>
        <label class="check bulk-all"><input type="checkbox" id="bulkAll" checked><span>Tümünü seç</span><small id="bulkPicked"></small></label>
        <ul id="bulkRows"></ul>
        <p class="empty" id="bulkNote" hidden></p>
      </section>
      <p class="empty full">Yalnızca menüdeki satış fiyatı değişir. Verilmiş siparişler ve Kazanç Defteri olduğu gibi kalır.</p>
    </div>
    <footer class="dialog__foot"><button type="button" class="btn btn--ghost" data-dismiss>Vazgeç</button><button type="submit" class="btn" id="bulkApply" disabled>Uygula</button></footer>
  </form>
</dialog>

<dialog class="dialog" id="askDialog" aria-labelledby="askTitle">
  <div class="dialog__body"><h2 id="askTitle"></h2><p id="askText"></p>
    <div class="dialog__foot"><button type="button" class="btn btn--ghost" data-dismiss>Vazgeç</button><button type="button" class="btn" id="askGo"></button></div></div>
</dialog>

<script>window.ATELIER_ADMIN = <?= js_json(['tables' => array_map('table_js', $tables)]) ?>;</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
