<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title  = 'Pinhân | Saklı Kahve, Sakinlik & Sıcak Köşeler';
$active_page = 'home';
$page_scripts = ['hero.js'];

$picks = db()->query('SELECT * FROM menu_items WHERE is_barista_pick = 1 AND is_available = 1 ORDER BY id LIMIT 4')->fetchAll();

$beans = [
    ['name' => 'Yirgacheffe', 'place' => 'Etiyopya, Gedeo', 'alt' => '2.050 m', 'process' => 'Yıkanmış', 'notes' => 'Yasemin, bergamot, beyaz şeftali', 'roast' => 'Açık', 'color' => '#C98A3C',
     'story' => 'Küçük üreticilerin bahçelerinden toplanıp aynı istasyonda yıkanıyor. Bu haftaki partide çiçek kokusu geçen aydan daha belirgin.'],
    ['name' => 'Huila', 'place' => 'Kolombiya, Pitalito', 'alt' => '1.750 m', 'process' => 'Bal işlem', 'notes' => 'Karamel, kayısı, sütlü çikolata', 'roast' => 'Orta', 'color' => '#B84A39',
     'story' => 'Meyve etinin bir kısmı çekirdeğin üzerinde kurutuluyor; tatlılığı oradan geliyor. V60 ile ağır ağır demleyin.'],
    ['name' => 'Mandheling', 'place' => 'Sumatra, Lintong', 'alt' => '1.400 m', 'process' => 'Islak soyma', 'notes' => 'Sedir, siyah çikolata, baharat', 'roast' => 'Koyu', 'color' => '#234B3A',
     'story' => 'Yağmurlu adada çekirdek yarı nemliyken soyuluyor. Asit geri çekiliyor, gövde kalınlaşıyor. Yağmurlu günlerin kahvesi.'],
];


$heroImg = cafe_image('hero-illustration', ['png', 'webp', 'jpg', 'jpeg']);

require __DIR__ . '/includes/header.php';
?>

<?php
/* Sahne koordinatları hero-illustration görselinin yüzdesidir; efektler çizimle birlikte ölçeklenir. */
$spark = '<path d="M0-10Q1.600-1.600 10 0Q1.600 1.600 0 10Q-1.600 1.600-10 0Q-1.600-1.600 0-10Z"/>';
$puff  = static fn(string $cls, array $paths): string => '<svg class="fx-steam ' . $cls . '" viewBox="0 0 60 90">'
    . implode('', array_map(static fn(string $d): string => '<path d="' . $d . '"/>', $paths)) . '</svg>';
$wisps = ['M16 88C6 74 26 66 16 52S6 28 18 10', 'M31 88C21 72 41 62 31 46S21 22 33 4', 'M46 88C36 74 54 64 45 50S38 30 48 16'];
?>
<section class="hero" aria-labelledby="heroTitle">
  <div class="hero__stars" aria-hidden="true">
    <?php for ($n = 1; $n <= 6; $n++): ?><svg class="hero-star hero-star--<?= $n ?>" viewBox="-10 -10 20 20"><?= $spark ?></svg><?php endfor; ?>
  </div>

  <div class="hero__text">
    <span class="stamp-tag">SAKLI KAHVE EVİ · ARTİZAN KAHVE</span>
    <h1 class="hero__title" id="heroTitle"><span class="t-terra">Kahve,</span><span class="t-green">sakinlik &amp;</span><span class="t-green">sıcak köşeler.</span></h1>
    <p class="hero__lead">Nitelikli çekirdekler, el yapımı tatlılar ve dilediğin kadar oturabileceğin huzurlu masalar.</p>
    <div class="hero__cta">
      <a class="btn" href="masa_sec.php">Masadasın • Sipariş Ver</a>
      <a class="btn btn--ghost" href="kroki.php">Masa Ayırt</a>
    </div>
  </div>

  <?php if ($heroImg): ?>
  <div class="hero__media">
    <div class="hero-layer hero-layer--art">
      <div class="hero-stage">
        <img class="hero-art__img" src="<?= e($heroImg) ?>" alt="Pinhân tezgâhı: espresso makinesi, V60 demleme ve tatlı vitrini" width="2336" height="1752">
      </div>
    </div>
    <div class="hero-layer hero-layer--fx" aria-hidden="true">
      <div class="hero-stage">
        <?php foreach (['a', 'b', 'c'] as $l): ?>
          <span class="fx-beam fx-beam--<?= $l ?>"><i></i></span><span class="fx-bulb fx-bulb--<?= $l ?>"></span>
        <?php endforeach; ?>
        <?= $puff('fx-steam--espresso', $wisps) ?>
        <?= $puff('fx-steam--v60', $wisps) ?>
        <?= $puff('fx-steam--jet', ['M18 88C10 74 22 66 14 54', 'M30 88C30 72 36 64 30 50', 'M42 88C50 74 38 66 46 54']) ?>
        <span class="fx-led"></span>
        <span class="fx-drip"></span><span class="fx-ripple"></span>
        <span class="fx-glass"></span>
        <?php for ($n = 1; $n <= 3; $n++): ?><svg class="fx-twinkle fx-twinkle--<?= $n ?>" viewBox="-10 -10 20 20"><?= $spark ?></svg><?php endfor; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>

<?= wave('wave--green', 2) ?>

<section class="essay">
  <div class="wrap essay__in">
    <div class="essay__text">
      <h2>Çekirdeğe kendi sesini <span class="accent">bırakmak</span></h2>
      <p class="essay__lead">Kavurmak, kahveye bir şey eklemek değildir. Toprağın, yağmurun ve toplayan ellerin zaten oraya koyduğu şeyi, yakmadan ortaya çıkarmaktır.</p>
      <p>Pinhân'ın tamburu küçük; tek seferde en fazla altı kilo alıyor. Salı ve cuma sabahları çalıştırıyoruz. Her parti için aynı deftere aynı üç şeyi yazıyoruz: giren ısı, ilk çatlağın dakikası, tamburu boşalttığımız an. Aradaki otuz saniye, çiçek kokusuyla kömür arasındaki farktır.</p>
      <p>Açık kavrumdan korkmuyoruz, koyu kavrumu da küçümsemiyoruz. Yirgacheffe'yi yasemini kaybolmadan indiriyor, Sumatra'yı sedir kokusu yerleşene kadar bekletiyoruz. Kavrulan çekirdek dört gün dinleniyor. Beşinci gün fincanınızda.</p>
    </div>
    <figure class="curve">
      <svg viewBox="0 0 560 360" role="img" aria-label="Kavurma eğrisi: çekirdek sıcaklığı 12 dakikada 95 dereceden 212 dereceye çıkıyor; ilk çatlak 9. dakikada, 196 derecede.">
        <g class="curve__grid"><path d="M56 40H540M56 110H540M56 180H540M56 250H540M56 310H540"/></g>
        <g class="curve__axis"><text x="46" y="44">220°</text><text x="46" y="114">180°</text><text x="46" y="184">140°</text><text x="46" y="254">100°</text></g>
        <g class="curve__axis curve__axis--x"><text x="56" y="334">0 dk</text><text x="177" y="334">3</text><text x="298" y="334">6</text><text x="419" y="334">9</text><text x="530" y="334">12</text></g>
        <path class="curve__area" d="M56 62C74 190 86 262 112 262C160 262 206 172 260 144S360 100 419 82S500 60 530 54V310H56Z"/>
        <path class="curve__line" d="M56 62C74 190 86 262 112 262C160 262 206 172 260 144S360 100 419 82S500 60 530 54"/>
        <g class="curve__marks"><circle cx="112" cy="262" r="6"/><circle cx="234" cy="160" r="6"/><circle cx="419" cy="82" r="6"/><circle cx="530" cy="54" r="6"/></g>
        <g class="curve__labels"><text x="112" y="290" text-anchor="middle">Dönüş noktası</text><text x="248" y="186">Sararma, ekmek kokusu</text><text x="419" y="118" text-anchor="middle">İlk çatlak</text><text x="536" y="28" text-anchor="end">Boşaltma</text></g>
      </svg>
      <figcaption>Yirgacheffe'nin bu haftaki kavurma eğrisi. İlk çatlaktan sonra yalnızca üç dakika.</figcaption>
    </figure>
  </div>
</section>

<?= wave('wave--green', 6) ?>

<section class="beans">
  <div class="wrap">
    <div class="section-head">
      <h2>Haftanın <span class="accent">çekirdekleri</span></h2>
      <p>Bu hafta değirmende üç köken var. Her biri, en iyi anlattığı demleme yöntemiyle menüde.</p>
    </div>
    <div class="beans__list">
      <?php foreach ($beans as $b): ?>
        <article class="bean">
          <svg class="bean__bag" viewBox="0 0 120 150" aria-hidden="true">
            <path d="M22 26h76l6 112a8 8 0 0 1-8 8H24a8 8 0 0 1-8-8z" fill="<?= e($b['color']) ?>" stroke="#1F1C18" stroke-width="2"/><path d="M22 26h76l1 14H21z" fill="#1F1C18" opacity=".22"/><path d="M26 10h68l4 16H22z" fill="<?= e($b['color']) ?>" stroke="#1F1C18" stroke-width="2"/>
            <rect x="30" y="58" width="60" height="62" rx="2" fill="#FBF8F2" stroke="#1F1C18" stroke-width="1.5"/><path d="M60 66c12 4 15 20 4 30-12-5-15-20-4-30z" fill="#1F1C18"/><path d="M60 67c-4 10 8 16 3 28" stroke="#FBF8F2" stroke-width="2" fill="none"/><path d="M40 106h40M48 112h24" stroke="#1F1C18" stroke-width="2" opacity=".6"/>
          </svg>
          <div class="bean__text">
            <h3><?= e($b['name']) ?></h3>
            <p class="bean__place"><?= e($b['place']) ?></p>
            <p><?= e($b['story']) ?></p>
            <dl><div><dt>Rakım</dt><dd><?= e($b['alt']) ?></dd></div><div><dt>İşlem</dt><dd><?= e($b['process']) ?></dd></div><div><dt>Kavrum</dt><dd><?= e($b['roast']) ?></dd></div></dl>
            <p class="bean__notes"><?= e($b['notes']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($picks): ?>
<?= wave('wave--green', 8) ?>
<section class="pairs">
  <div class="wrap">
    <div class="section-head section-head--row">
      <div><h2>Barista bugün ne <span class="accent">içerdi?</span></h2><p>Tezgâhın arkasındakilerin kendilerine hazırladığı eşleşmeler.</p></div>
      <a class="link-arrow" href="menu.php#sihirbaz">Bana özel tavsiye al <?= icon('arrow') ?></a>
    </div>
    <div class="pairs__grid">
      <?php foreach ($picks as $p): ?>
        <a class="pair-card" href="menu.php#urun-<?= (int) $p['id'] ?>">
          <?= menu_art($p) ?>
          <div><h3><?= e($p['name']) ?></h3><p><?= e($p['pairing_tip']) ?></p></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>