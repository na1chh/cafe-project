<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login('musteri_paneli.php');
if ($user['role'] === 'admin') {
    redirect_to('admin/index.php');
}

expire_reservations();

$mine = active_reservation((int) $user['id']);
$late = $mine && (int) $mine['age_seconds'] >= LATE_CANCEL_MINUTES * 60;
$wait = no_show_block((int) $user['id']);

$st = db()->prepare(
    'SELECT r.*, t.table_code, t.table_name
       FROM reservations r JOIN cafe_tables t ON t.id = r.table_id
      WHERE r.user_id = :u ORDER BY r.id DESC LIMIT 30'
);
$st->execute(['u' => $user['id']]);
$past = array_filter($st->fetchAll(), static fn($r) => $r['status'] !== 'reserved');
$pre  = $mine ? (preorders_for([(int) $mine['id']])[(int) $mine['id']] ?? []) : [];

$st = db()->prepare('SELECT id FROM table_orders WHERE user_id = :u ORDER BY id DESC LIMIT 30');
$st->execute(['u' => $user['id']]);
$orders = orders_payload(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)));

$messages = message_thread((int) $user['id']);
$unread   = unread_count($user);
$stamps   = (int) $user['stamps'];
$onCard   = min($stamps, STAMPS_FOR_FREE);
$first    = explode(' ', $user['full_name'])[0];

$page_title   = 'Panelim | Fare\'nin Evi';
$active_page  = 'panel';
$page_scripts = ['panel.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head">
  <h1>Merhaba <?= e($first) ?></h1>
  <p>Ayırttığınız masa, siparişleriniz ve bizimle yazışmalarınız burada.</p>
</div>

<div class="wrap panel-grid">
  <div class="panel-grid__main">

    <section aria-labelledby="upTitle">
      <div class="section-head section-head--row"><h2 id="upTitle">Ayırttığım masa</h2><a class="link-arrow" href="kroki.php">Canlı krokiyi aç <?= icon('arrow') ?></a></div>
      <?php if ($mine): ?>
        <article class="res-card" id="holdCard" data-seconds="<?= (int) $mine['seconds_left'] ?>">
          <div class="res-card__code"><?= e($mine['table_code']) ?></div>
          <div class="res-card__main">
            <div class="res-card__head">
              <h3><span id="holdLeft"><?= minutes_left($mine['seconds_left']) ?> dakika</span> sizi bekliyor</h3>
              <span class="status status--reserved">En geç <?= e(date('H:i', strtotime($mine['expires_at']))) ?></span>
            </div>
            <p class="res-card__meta"><?= e($mine['table_name']) ?>, <?= e($mine['zone']) ?>, <?= (int) $mine['guest_count'] ?> kişi</p>
            <?php if ($mine['note']): ?><p class="ticket__note"><?= e($mine['note']) ?></p><?php endif; ?>
            <?php if ($pre): $sum = 0; ?>
              <ul class="lines">
                <?php foreach ($pre as $i): $sum += $i['quantity'] * $i['unit_price']; ?>
                  <li><span><?= $i['quantity'] ?> × <?= e($i['name']) ?></span><span><?= e(tr_money($i['quantity'] * $i['unit_price'])) ?></span></li>
                <?php endforeach; ?>
              </ul>
              <p class="ticket__total"><span>Ön sipariş</span><b><?= e(tr_money($sum)) ?></b></p>
            <?php endif; ?>
            <div class="res-card__actions hold-actions">
              <p class="res-card__hint">Geldiğinizde masadaki QR kodu okutun.</p>
              <button type="button" class="btn btn--small btn--danger" data-cancel="<?= (int) $mine['id'] ?>">İptal et</button>
            </div>
          </div>
        </article>
      <?php elseif ($wait > 0): ?>
        <p class="notice notice--amber"><?= e(no_show_message($wait)) ?></p>
      <?php else: ?>
        <div class="blank"><p>Şu an adınıza ayrılmış bir masa yok.</p><a class="btn" href="kroki.php">Krokiden masa ayırt</a></div>
      <?php endif; ?>
    </section>

    <section aria-labelledby="ordTitle">
      <h2 id="ordTitle">Masa siparişlerim</h2>
      <?php if (!$orders): ?>
        <div class="blank"><p>Masadan verdiğiniz siparişler burada birikecek.</p><a class="btn btn--ghost" href="qr_checkin.php" data-qr-open>Masadan sipariş ver</a></div>
      <?php else: ?>
        <ul class="history">
          <?php foreach ($orders as $o): ?>
            <li>
              <div>
                <b><?= e($o['date_label']) ?>, masa <?= e($o['table_code']) ?></b>
                <small><?= e(implode(', ', array_map(static fn($i) => $i['quantity'] . ' × ' . $i['name'], $o['items']))) ?></small>
              </div>
              <div class="history__end">
                <span class="price"><?= e(tr_money($o['total'])) ?></span>
                <?php if ($o['status'] === 'closed'): ?><span class="status status--closed">Tamamlandı</span>
                <?php else: ?><a class="status status--<?= e($o['status']) ?>" href="siparis_durum.php?order=<?= $o['id'] ?>"><?= e($o['status_label']) ?>, takip et</a><?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <?php if ($past): ?>
    <section aria-labelledby="pastTitle">
      <h2 id="pastTitle">Önceki rezervasyonlar</h2>
      <ul class="history">
        <?php foreach ($past as $r): ?>
          <li>
            <div><b><?= e(tr_date($r['created_at'])) ?>, <?= e(date('H:i', strtotime($r['created_at']))) ?></b><small><?= e($r['table_code']) ?>, <?= e($r['table_name']) ?>, <?= (int) $r['guest_count'] ?> kişi</small></div>
            <span class="status status--<?= e($r['status']) ?>"><?= e(RES_STATUS[$r['status']]) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </div>

  <aside class="panel-grid__side">
    <section class="loyalty" id="damga" aria-label="Damga kartı">
      <p class="loyalty__brand">Fare'nin Evi damga kartı</p>
      <p class="loyalty__name"><?= e($user['full_name']) ?></p>
      <div class="stamps" role="img" aria-label="<?= STAMPS_FOR_FREE ?> damgadan <?= $onCard ?> tanesi dolu">
        <?php for ($i = 1; $i <= STAMPS_FOR_FREE; $i++): ?><span class="stamp<?= $i <= $onCard ? ' is-on' : '' ?>"><?= icon('cup') ?></span><?php endfor; ?>
      </div>
      <?php if ($stamps >= STAMPS_FOR_FREE): ?>
        <p class="loyalty__text"><b>Bir içeceğiniz bizden.</b> Masadan sipariş verirken siparişinizde "Hediye içeceğimi kullan" seçeneğini işaretleyin.<?= $stamps > STAMPS_FOR_FREE ? ' Kartınızda toplam ' . $stamps . ' damga var.' : '' ?></p>
        <a class="btn btn--amber" href="qr_checkin.php" data-qr-open>Masadan sipariş ver</a>
      <?php else: ?>
        <p class="loyalty__text">Hediye içeceğe <b><?= STAMPS_FOR_FREE - $stamps ?> damga</b> kaldı. Masadan sipariş verdiğiniz her ziyaret, hesabınız kapandığında bir damga kazandırır.</p>
      <?php endif; ?>
    </section>

    <section class="chat" id="mesajlar" aria-labelledby="msgTitle">
      <h2 id="msgTitle">İşletme Sahibine Soru Sor<?php if ($unread): ?> <b class="dot" id="msgUnread"><?= $unread ?> yeni</b><?php endif; ?></h2>
      <div class="chat__log" id="chatLog" tabindex="0" aria-label="Mesajlarım" aria-live="polite"></div>
      <form id="chatForm">
        <div class="quick" role="group" aria-label="Hızlı sorular">
          <span class="quick__label">Hızlı sorular</span>
          <?php foreach ([
              'Şu an prizli boş masa var mı?'                     => 'Prizli masa',
              'Kafe şu an çalışmak için sakin mi?'                => 'Çalışma ortamı',
              'Yulaf/badem sütü var mı?'                          => 'Bitkisel süt',
              'Kalabalık grup için masa birleştirilebilir mi?'    => 'Grup masası',
          ] as $question => $subject): ?><button type="button" data-quick="<?= e($subject) ?>"><?= e($question) ?></button><?php endforeach; ?>
        </div>
        <label class="field"><span>Konu</span><input id="chatSubject" maxlength="120" value="<?= e($messages ? end($messages)['subject'] : '') ?>" placeholder="Grup masası, çekirdek, alerji…" required></label>
        <label class="field"><span>Mesajınız</span><textarea id="chatText" rows="3" maxlength="2000" required></textarea></label>
        <button type="submit" class="btn">Mesajı gönder</button>
      </form>
    </section>
  </aside>
</div>

<dialog class="dialog" id="cancelDialog" aria-labelledby="cancelTitle">
  <div class="dialog__body">
    <h2 id="cancelTitle">Rezervasyonu iptal edelim mi?</h2>
    <p>Ayırttığınız masa hemen başka misafirlere açılacak.</p>
    <p class="notice notice--amber" id="lateNote" <?= $late ? '' : 'hidden' ?>>Ayırtmanızın üzerinden <?= LATE_CANCEL_MINUTES ?> dakikadan fazla geçti; bu iptal gelmeme olarak sayılır. 2 saat içinde <?= NO_SHOW_LIMIT ?> kez olursa bir süre yeni masa ayırtamazsınız.</p>
    <div class="dialog__foot"><button type="button" class="btn btn--ghost" data-dismiss>Vazgeç</button><button type="button" class="btn" id="cancelGo">Evet, iptal et</button></div>
  </div>
</dialog>

<script>window.ATELIER_CHAT = <?= js_json(['messages' => $messages, 'unread' => $unread, 'lateIn' => $mine ? max(0, LATE_CANCEL_MINUTES * 60 - (int) $mine['age_seconds']) : 0]) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
