<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title  = 'Atelier Roast & Lounge | Masadan sipariş ve masa ayırtma';
$active_page = 'home';

$picks = db()->query('SELECT * FROM menu_items WHERE is_barista_pick = 1 AND is_available = 1 ORDER BY id LIMIT 4')->fetchAll();

$beans = [
    ['name' => 'Yirgacheffe', 'place' => 'Etiyopya, Gedeo', 'alt' => '2.050 m', 'process' => 'Yıkanmış', 'notes' => 'Yasemin, bergamot, beyaz şeftali', 'roast' => 'Açık', 'color' => '#D89A4E',
     'story' => 'Küçük üreticilerin bahçelerinden toplanıp aynı istasyonda yıkanıyor. Bu haftaki partide çiçek kokusu geçen aydan daha belirgin.'],
    ['name' => 'Huila', 'place' => 'Kolombiya, Pitalito', 'alt' => '1.750 m', 'process' => 'Bal işlem', 'notes' => 'Karamel, kayısı, sütlü çikolata', 'roast' => 'Orta', 'color' => '#C66B49',
     'story' => 'Meyve etinin bir kısmı çekirdeğin üzerinde kurutuluyor; tatlılığı oradan geliyor. Chemex ile iki kişilik demleyin.'],
    ['name' => 'Mandheling', 'place' => 'Sumatra, Lintong', 'alt' => '1.400 m', 'process' => 'Islak soyma', 'notes' => 'Sedir, siyah çikolata, baharat', 'roast' => 'Koyu', 'color' => '#3E7B56',
     'story' => 'Yağmurlu adada çekirdek yarı nemliyken soyuluyor. Asit geri çekiliyor, gövde kalınlaşıyor. Yağmurlu günlerin kahvesi.'],
];

require __DIR__ . '/includes/header.php';
?>

<section class="choice" aria-labelledby="choiceTitle">
  <h1 class="choice__title" id="choiceTitle">Hoş geldiniz. Bugün nasıl başlayalım?</h1>
  <div class="choice__split">

    <article class="path path--dine">
      <div class="path__text">
        <h2>Masadasın <span>Masadan Sipariş Ver</span></h2>
        <p>Şu an kafemizde misiniz? Oturduğunuz masayı seçin, özel kahvelerimizi ve tatlılarımızı doğrudan masanıza söyleyin.</p>
        <a class="btn btn--amber path__go" href="masa_sec.php">Oturduğum masayı seç <?= icon('arrow') ?></a>
      </div>
      <svg class="path__art" viewBox="0 0 720 400" preserveAspectRatio="xMidYMin slice" aria-hidden="true">
        <defs>
          <radialGradient id="dTable" cx=".42" cy=".2" r=".9"><stop offset="0" stop-color="#B98253"/><stop offset=".6" stop-color="#94623A"/><stop offset="1" stop-color="#6B4327"/></radialGradient>
          <radialGradient id="dGlow"><stop offset="0" stop-color="#FFD591" stop-opacity=".55"/><stop offset="1" stop-color="#FFD591" stop-opacity="0"/></radialGradient>
          <radialGradient id="dCoffee" cx=".4" cy=".35"><stop offset="0" stop-color="#B8763F"/><stop offset="1" stop-color="#7A4726"/></radialGradient>
        </defs>
        <!-- Üstten görünen yuvarlak masa -->
        <circle cx="372" cy="438" r="412" fill="#000" opacity=".25"/>
        <circle cx="360" cy="430" r="408" fill="#4F311C"/><circle cx="360" cy="426" r="400" fill="url(#dTable)"/>
        <g fill="none" stroke="#5E3A20" stroke-width="1.500" opacity=".4"><path d="M20 250q170-46 340-30t350 10M-10 320q190-40 370-22t370 8M0 372q180-30 370-14t350 6M110 160q130-40 260-30t240 34M190 96q90-26 180-20t160 24"/></g>
        <circle cx="330" cy="190" r="210" fill="url(#dGlow)"/>
        <!-- Fincan -->
        <g transform="translate(286 226)">
          <ellipse cx="10" cy="14" rx="112" ry="110" fill="#2A170C" opacity=".35"/>
          <circle r="108" fill="#F4ECDF"/><circle r="94" fill="none" stroke="#DCCFBB" stroke-width="2"/>
          <path d="M60-22c52-18 66 46 4 50" fill="none" stroke="#FFFDF8" stroke-width="15" stroke-linecap="round"/>
          <circle r="70" fill="#FFFDF8"/><circle r="61" fill="url(#dCoffee)"/>
          <g fill="#F8E9D2"><path d="M0 46C-40 24-50-4-30-18-16-27-4-18 0-8 4-18 16-27 30-18 50-4 40 24 0 46z"/><path d="M0 30C-26 14-32-2-20-11-11-16-3-11 0-4 3-11 11-16 20-11 32-2 26 14 0 30z" fill="#B8763F"/><path d="M0 20C-16 9-20 0-12-6-7-9-2-6 0-1 2-6 7-9 12-6 20 0 16 9 0 20z"/><path d="M0-24c-10-6-14-16-8-20 4-3 7 0 8 3 1-3 4-6 8-3 6 4 2 14-8 20z"/></g>
          <g transform="translate(-84 62) rotate(38)"><rect x="-4" y="-6" width="78" height="7" rx="3.500" fill="#D7D2CA"/><ellipse cx="-12" cy="-2" rx="16" ry="10" fill="#EDEAE5"/></g>
        </g>
        <!-- Kruvasan tabağı -->
        <g transform="translate(548 290)">
          <circle cx="8" cy="10" r="92" fill="#2A170C" opacity=".32"/><circle r="90" fill="#EADFCD"/><circle r="72" fill="#F6EFE3"/>
          <g transform="rotate(-18)"><path d="M-62 26C-70-14-34-46 4-46 44-46 70-16 62 24 58 34 42 32 40 20 34-2 20-12 2-12-18-12-32 0-40 20-44 34-58 36-62 26z" fill="#C9833C"/><path d="M-40-26q14 8 14 22M-16-42q8 14 6 30M14-44q-4 14-4 31M42-30q-12 10-16 24" fill="none" stroke="#8F5420" stroke-width="5" stroke-linecap="round"/><path d="M-50 8C-50-16-26-34 0-36" fill="none" stroke="#E9B26C" stroke-width="5" stroke-linecap="round" opacity=".8"/></g>
          <g fill="#8FAE5D"><circle cx="-18" cy="34" r="3.500"/><circle cx="4" cy="44" r="3"/><circle cx="30" cy="40" r="3.500"/><circle cx="16" cy="26" r="2.500"/><circle cx="-38" cy="46" r="2.500"/></g>
        </g>
        <!-- Telefonda sipariş tepsisi -->
        <g transform="translate(96 290) rotate(-14)">
          <rect x="-50" y="-84" width="108" height="196" rx="15" fill="#2A170C" opacity=".35"/><rect x="-56" y="-92" width="108" height="196" rx="15" fill="#17100D"/><rect x="-49" y="-84" width="94" height="180" rx="9" fill="#F7F3EC"/>
          <rect x="-49" y="-84" width="94" height="34" rx="9" fill="#3E7B56"/><path d="M-49-60h94v10h-94z" fill="#3E7B56"/><text x="-2" y="-61" font-family="Georgia,serif" font-style="italic" font-size="16" fill="#fff" text-anchor="middle">Masa S3</text>
          <g fill="#E4D9C8"><rect x="-41" y="-40" width="24" height="24" rx="5"/><rect x="-41" y="-8" width="24" height="24" rx="5"/><rect x="-41" y="24" width="24" height="24" rx="5"/></g><g fill="#8C7B6E"><rect x="-11" y="-37" width="46" height="5" rx="2"/><rect x="-11" y="-5" width="38" height="5" rx="2"/><rect x="-11" y="27" width="42" height="5" rx="2"/></g><g fill="#D6C9B7"><rect x="-11" y="-27" width="28" height="4" rx="2"/><rect x="-11" y="5" width="24" height="4" rx="2"/><rect x="-11" y="37" width="30" height="4" rx="2"/></g>
          <rect x="-41" y="62" width="78" height="22" rx="6" fill="#A4502F"/><rect x="-22" y="71" width="40" height="4" rx="2" fill="#fff"/>
        </g>
        <g fill="#4A2C1A"><ellipse cx="420" cy="90" rx="9" ry="6" transform="rotate(30 420 90)"/><ellipse cx="446" cy="106" rx="9" ry="6" transform="rotate(-24 446 106)"/><ellipse cx="428" cy="118" rx="9" ry="6" transform="rotate(70 428 118)"/></g><g stroke="#2A170C" stroke-width="1.500" fill="none"><path d="M413 86q8 1 14 8M438 110q8-5 15-5M425 110q4 7 5 15"/></g>
      </svg>
    </article>

    <article class="path path--book">
      <div class="path__text">
        <h2>Yola Çıkarken <span>Masa Ayırt</span></h2>
        <p>Salonun canlı krokisine bakın, müsait bir köşeyi en fazla 30 dakika önceden ayırtın. Siz gelene kadar masa bekler.</p>
        <a class="btn path__go" href="kroki.php">Canlı krokiyi aç <?= icon('arrow') ?></a>
      </div>
      <svg class="path__art" viewBox="0 0 720 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
        <defs>
          <linearGradient id="bSky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FBE6BB"/><stop offset="1" stop-color="#F1BF92"/></linearGradient>
          <linearGradient id="bBeam" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFF3CF" stop-opacity=".9"/><stop offset="1" stop-color="#FFF3CF" stop-opacity="0"/></linearGradient>
          <linearGradient id="bLeg" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#3A2A22"/><stop offset="1" stop-color="#5C463A"/></linearGradient>
        </defs>
        <rect y="318" width="720" height="82" fill="#C9A277"/><path d="M0 340h720M0 366h720M90 318v22M260 318v22M440 318v22M620 318v22M170 340v26M360 340v26M540 340v26" stroke="#A67C50" stroke-width="1.500"/><rect y="310" width="720" height="10" fill="#F7F3EC"/>
        <!-- Kemerli pencere -->
        <path d="M196 290V148a124 124 0 0 1 248 0v142z" fill="#FFFDF8"/><path d="M208 280V148a112 112 0 0 1 224 0v132z" fill="url(#bSky)"/>
        <circle cx="366" cy="120" r="26" fill="#FFF8E2"/><path d="M208 220l34-20 30 14 36-28 40 26 30-14 54 24v58H208z" fill="#8FB39A"/><path d="M208 244q50-22 112-6t112-4v46H208z" fill="#5E8E6E"/>
        <path d="M320 36v244M208 150h224M208 216h224" stroke="#FFFDF8" stroke-width="7"/><rect x="184" y="284" width="272" height="12" rx="3" fill="#E9DFCF"/>
        <path d="M208 150L208 280 330 400H690L432 160z" fill="url(#bBeam)" opacity=".55"/>
        <!-- Sarkıt lamba -->
        <path d="M520 0v86" stroke="#3A2A22" stroke-width="3"/><path d="M478 124q4-40 42-40t42 40z" fill="#C66B49"/><ellipse cx="520" cy="124" rx="42" ry="6" fill="#FFE7B0"/>
        <!-- Sandalyeler -->
        <g fill="none" stroke="#3A2A22" stroke-linecap="round"><path d="M386 230q-14 2-12 18l12 56" stroke-width="8"/><path d="M384 302h52" stroke-width="10"/><path d="M390 306l-8 72M432 306l6 72" stroke-width="6"/><path d="M654 230q14 2 12 18l-12 56" stroke-width="8"/><path d="M656 302h-52" stroke-width="10"/><path d="M650 306l8 72M608 306l-6 72" stroke-width="6"/></g>
        <!-- Masa -->
        <ellipse cx="520" cy="384" rx="90" ry="9" fill="#7A5735" opacity=".35"/><rect x="513" y="270" width="14" height="104" fill="url(#bLeg)"/><path d="M474 380q6-12 46-12t46 12z" fill="#3A2A22"/>
        <ellipse cx="520" cy="268" rx="104" ry="17" fill="#7A5133"/><ellipse cx="520" cy="262" rx="104" ry="17" fill="#B98253"/>
        <!-- Ayrıldı kartı -->
        <path d="M478 256l14-46h66l14 46z" fill="#FFFDF8" stroke="#DCCFBB" stroke-width="1.500"/><text x="525" y="234" font-family="Georgia,serif" font-style="italic" font-size="16" fill="#241B18" text-anchor="middle">Ayrıldı</text><path d="M504 244h42" stroke="#C66B49" stroke-width="2"/>
        <!-- Vazo -->
        <path d="M592 258c-8-10-6-22 0-28h10c6 6 8 18 0 28z" fill="#3E7B56"/><path d="M597 230c-2-18-12-28-20-32M597 230c0-22 6-32 14-38M597 228v-40" stroke="#5E8E6E" stroke-width="2.500" fill="none"/><g fill="#D89A4E"><circle cx="576" cy="196" r="6"/><circle cx="612" cy="190" r="6"/><circle cx="597" cy="184" r="7"/></g>
        <!-- Bitki -->
        <path d="M66 330h76l-9 56H75z" fill="#C66B49"/><path d="M62 326h84v12H62z" fill="#A4502F"/><path d="M104 328c-70-12-84-80-70-118 46 14 72 58 70 118zM104 328c4-84 40-116 84-126 8 60-24 108-84 126zM104 328c-22-58-12-118 8-150 34 36 32 102-8 150z" fill="#3E7B56"/><path d="M104 326C88 280 62 240 38 214M105 326c14-54 44-96 80-120M104 324c0-60 2-106 8-142" stroke="#2C5B3F" stroke-width="2.500" fill="none"/>
      </svg>
    </article>
  </div>
</section>

<section class="essay">
  <div class="wrap essay__in">
    <div class="essay__text">
      <h2>Çekirdeğe kendi sesini bırakmak</h2>
      <p class="essay__lead">Kavurmak, kahveye bir şey eklemek değildir. Toprağın, yağmurun ve toplayan ellerin zaten oraya koyduğu şeyi, yakmadan ortaya çıkarmaktır.</p>
      <p>Tamburumuz küçük; tek seferde en fazla altı kilo alıyor. Salı ve cuma sabahları çalıştırıyoruz. Her parti için aynı deftere aynı üç şeyi yazıyoruz: giren ısı, ilk çatlağın dakikası, tamburu boşalttığımız an. Aradaki otuz saniye, çiçek kokusuyla kömür arasındaki farktır.</p>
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

<section class="beans">
  <div class="wrap">
    <div class="section-head">
      <h2>Haftanın çekirdekleri</h2>
      <p>Bu hafta değirmende üç köken var. Her biri, en iyi anlattığı demleme yöntemiyle menüde.</p>
    </div>
    <div class="beans__list">
      <?php foreach ($beans as $b): ?>
        <article class="bean">
          <svg class="bean__bag" viewBox="0 0 120 150" aria-hidden="true">
            <path d="M22 26h76l6 112a8 8 0 0 1-8 8H24a8 8 0 0 1-8-8z" fill="<?= e($b['color']) ?>"/><path d="M22 26h76l1 14H21z" fill="#241B18" opacity=".22"/><path d="M26 10h68l4 16H22z" fill="<?= e($b['color']) ?>"/><path d="M26 10h68l1 5H25z" fill="#fff" opacity=".35"/>
            <rect x="30" y="58" width="60" height="62" rx="3" fill="#F7F3EC"/><path d="M60 66c12 4 15 20 4 30-12-5-15-20-4-30z" fill="#4A2C1A"/><path d="M60 67c-4 10 8 16 3 28" stroke="#F7F3EC" stroke-width="2" fill="none"/><path d="M40 106h40M48 112h24" stroke="#8C7B6E" stroke-width="2"/>
            <path d="M92 40l8 98" stroke="#241B18" stroke-width="6" opacity=".1"/>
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
<section class="pairs">
  <div class="wrap">
    <div class="section-head section-head--row">
      <div><h2>Barista bugün ne içerdi?</h2><p>Tezgâhın arkasındakilerin kendilerine hazırladığı eşleşmeler.</p></div>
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
