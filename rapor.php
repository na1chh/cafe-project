<?php
/**
 * Proje raporu (herkese açık, giriş gerektirmez). Metin doğrudan HTML olarak buradadır;
 * harici kütüphane ya da .md dosyası okunmaz. Parola ve sunucu bilgisi içermez.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title  = 'Proje raporu | Fare\'nin Evi';
$active_page = 'report';

$sections = [
    'amac'       => 'Projenin amacı ve kapsamı',
    'teknoloji'  => 'Kullanılan teknolojiler',
    'mimari'     => 'Sistem mimarisi ve dosya yapısı',
    'veritabani' => 'Veritabanı tasarımı',
    'kurallar'   => 'Özellikler ve iş kuralları',
    'api'        => 'AJAX ve API uç noktaları',
    'guvenlik'   => 'Güvenlik önlemleri',
    'test'       => 'Test süreci',
    'kurulum'    => 'Kurulum ve yayınlama',
    'sinirlar'   => 'Sınırlılıklar ve geliştirme önerileri',
];
$h2 = static function (string $id) use ($sections): string {
    return '<h2 id="' . $id . '">' . (array_search($id, array_keys($sections), true) + 1) . '. ' . e($sections[$id]) . '</h2>';
};

require __DIR__ . '/includes/header.php';
?>
<div class="wrap page-head rapor-head">
  <h1>Proje Raporu</h1>
  <p>Fare'nin Evi, “saklı kahve evi” temalı bir kafenin masa ayırtma ve masadan sipariş sistemidir. Bu sayfa projenin nasıl kurulduğunu anlatır.</p>
</div>

<div class="wrap rapor">
  <nav class="rapor-toc" aria-label="İçindekiler">
    <p class="rapor-toc__title">İçindekiler</p>
    <ol>
      <?php foreach ($sections as $id => $title): ?><li><a href="#<?= e($id) ?>"><?= e($title) ?></a></li><?php endforeach; ?>
    </ol>
  </nav>

  <article class="rapor-body">
    <section>
      <?= $h2('amac') ?>
      <p>Misafir oturduğu masadan sipariş verir ya da yola çıkmadan canlı krokiden masa ayırtır; işletme her şeyi tek panelden yönetir.</p>
      <div class="rapor-table"><table>
        <thead><tr><th>Müşteri</th><th>Yönetici</th></tr></thead>
        <tbody>
          <tr><td>Masadaki QR kodu okutup masaya oturur, üyeliksiz sipariş verir</td><td>Gelen siparişleri hazırlanıyor ve servis edildi aşamalarına ilerletir, hesabı kapatır</td></tr>
          <tr><td>Siparişinin durumunu canlı izler, sipariş sonrası masa ya da kalem değiştirir</td><td>Masaların durumunu krokiden değiştirir, masa ekler, QR kodlarını yazdırır</td></tr>
          <tr><td>Krokiden 15, 20 ya da 30 dakikalığına masa ayırtır</td><td>Rezervasyonları görür, geleni işaretler ya da iptal eder</td></tr>
          <tr><td>Üç soruda kendine uygun içeceği bulur</td><td>Menüye ürün ve çeşit ekler, fiyat ve stok günceller</td></tr>
          <tr><td>Damga toplar, 6 damgada ücretsiz içecek alır; işletmeye mesaj yazar</td><td>Müşteri mesajlarını yanıtlar; Kazanç Defteri'nden ciroyu grafikle izler</td></tr>
        </tbody>
      </table></div>
      <p>Menüde dört bölümde 18 ürün, krokide 17 masa vardır. Büyük oturma grupları (P5, O3, O8, K1, K2) altı kişiliktir; bar tabureleri kroki görselinde yalnızca süs olarak durur.</p>
    </section>

    <section>
      <?= $h2('teknoloji') ?>
      <p>Proje saf PHP 8 ile yazılmıştır; Laravel, Symfony ve Composer kullanılmamıştır. Arka plan işlemleri AJAX ile JSON olarak çalışır.</p>
      <div class="rapor-table"><table>
        <thead><tr><th>Teknoloji</th><th>Projedeki görevi</th></tr></thead>
        <tbody>
          <tr><td>PHP 8 (framework yok)</td><td>Sayfalar, iş kuralları ve 13 API uç noktası</td></tr>
          <tr><td>MySQL / MariaDB</td><td>8 tabloluk veritabanı (utf8mb4, Türkçe sıralama)</td></tr>
          <tr><td>PDO + hazır sorgular</td><td>Tüm sorgular <code>prepare</code> / <code>execute</code> ile; SQL enjeksiyonuna karşı</td></tr>
          <tr><td>jQuery 3.7.1</td><td>Projenin içinde, dış bağlantı yok; AJAX çağrıları ve arayüz etkileşimi</td></tr>
          <tr><td>HTML, CSS, SVG</td><td>Duyarlı arayüz; kroki, ikonlar ve dalgalı ayırıcılar satır içi SVG</td></tr>
          <tr><td>html5-qrcode</td><td>Kamerayla ve görselden QR okuma (CDN, yedek kaynaklarla)</td></tr>
          <tr><td>Chart.js</td><td>Kazanç Defteri grafikleri</td></tr>
          <tr><td>XAMPP</td><td>Yerel geliştirme: Apache, PHP, MySQL, phpMyAdmin</td></tr>
          <tr><td>FileZilla (FTP)</td><td>Üniversite sunucusuna dosya yükleme</td></tr>
          <tr><td>Git ve GitHub</td><td>Sürüm kontrolü</td></tr>
          <tr><td>FFmpeg</td><td>Animasyonların GIF'ten MP4'e çevrilmesi (52,5 MB → 3,7 MB)</td></tr>
        </tbody>
      </table></div>
      <p>Yazı tipleri Fraunces (başlıklar) ve Lora (gövde)'dır.</p>
    </section>

    <section>
      <?= $h2('mimari') ?>
      <p>Sistem üç katmanlıdır: tarayıcı, PHP (sayfalar, API ve ortak kurallar) ve MySQL. Sayfalar HTML üretir, sayfa içi işlemler <code>api/</code> altındaki JSON uç noktalarına AJAX ile gider. İş kuralları tek bir dosyada (<code>includes/auth.php</code>) toplanmıştır; böylece sayfa da API de aynı kuralı kullanır.</p>
      <figure class="rapor-flow">
        <ol>
          <li><b>Tarayıcı</b><span>HTML, CSS, SVG, jQuery</span></li>
          <li><b>PHP sayfaları ve <code>api/</code></b><span>HTML sayfaları, JSON yanıtları</span></li>
          <li><b>Kurallar katmanı</b><span><code>includes/auth.php</code></span></li>
          <li><b>MySQL</b><span>PDO hazır sorguları</span></li>
        </ol>
        <figcaption>Sayfa isteği PHP sayfalarına, sayfa içi işlemler <code>api/</code> uçlarına gider; ikisi de aynı kurallar katmanından geçer.</figcaption>
      </figure>
      <div class="rapor-table"><table>
        <thead><tr><th>Klasör / dosya</th><th>İçeriği</th></tr></thead>
        <tbody>
          <tr><td>Kök dizin</td><td>13 PHP sayfası: <code>index</code>, <code>kroki</code>, <code>menu</code>, <code>rezervasyon</code>, <code>qr_checkin</code>, <code>siparis_durum</code>, <code>musteri_paneli</code>, <code>login</code>, <code>register</code>, <code>rapor</code> ve diğerleri</td></tr>
          <tr><td><code>admin/</code></td><td>İşletme paneli, Kazanç Defteri, QR yazdırma sayfası</td></tr>
          <tr><td><code>api/</code></td><td>13 JSON uç noktası</td></tr>
          <tr><td><code>includes/</code></td><td>Ortak iş kuralları, üst ve alt bölüm, kroki ve menü çizimleri, Kazanç Defteri hesapları</td></tr>
          <tr><td><code>config/db.php</code></td><td>PDO bağlantısı; yerel XAMPP ve canlı sunucu ayarını adrese göre seçer</td></tr>
          <tr><td><code>assets/</code></td><td><code>css/</code> (1 stil dosyası), <code>js/</code> (9 betiğin yanında jQuery), <code>images/cafe/</code> (görseller ve MP4 animasyonlar)</td></tr>
          <tr><td><code>tests/</code></td><td>Uçtan uca ve eşzamanlılık testleri</td></tr>
        </tbody>
      </table></div>
      <p>Kod boyutu yaklaşık 4.700 satır PHP, 1.800 satır JavaScript ve 1.700 satır CSS'tir.</p>
    </section>

    <section>
      <?= $h2('veritabani') ?>
      <p>Veritabanı (<code>atelier_cafe_db</code>) sekiz tablodan oluşur; hepsi utf8mb4 ve Türkçe sıralama (<code>utf8mb4_turkish_ci</code>) kullanır. Sipariş ve rezervasyon tabloları masaya, kullanıcıya ve menü ürününe yabancı anahtarlarla bağlanır.</p>
      <div class="rapor-table"><table>
        <thead><tr><th>Tablo</th><th>Tuttuğu veri</th><th>Önemli sütunlar</th></tr></thead>
        <tbody>
          <tr><td><code>users</code></td><td>Müşteri ve yönetici hesapları</td><td><code>email</code>, <code>password_hash</code>, <code>role</code>, <code>stamps</code> (damga)</td></tr>
          <tr><td><code>cafe_tables</code></td><td>17 masa ve krokideki yerleri</td><td><code>table_code</code>, <code>zone</code>, <code>capacity</code>, <code>has_outlet</code>, <code>is_quiet</code>, <code>status</code>, <code>pos_x</code>, <code>pos_y</code></td></tr>
          <tr><td><code>menu_items</code></td><td>18 ürün, dört kategori</td><td><code>category</code>, <code>price</code>, <code>roast_intensity</code>, <code>temp_type</code>, <code>is_available</code>, <code>options</code> (çeşitler)</td></tr>
          <tr><td><code>table_orders</code></td><td>Masadan verilen siparişler</td><td><code>table_id</code>, <code>user_id</code>, <code>status</code>, <code>total_amount</code>, <code>reservation_id</code>, <code>bill_requested_at</code></td></tr>
          <tr><td><code>table_order_items</code></td><td>Siparişin kalemleri</td><td><code>table_order_id</code>, <code>menu_item_id</code>, <code>quantity</code>, <code>unit_price</code>, <code>variant</code></td></tr>
          <tr><td><code>reservations</code></td><td>Masa ayırtmaları</td><td><code>user_id</code>, <code>table_id</code>, <code>hold_minutes</code>, <code>expires_at</code>, <code>seated_at</code>, <code>status</code>, <code>is_late_cancel</code></td></tr>
          <tr><td><code>reservation_orders</code></td><td>Ayırtmaya eklenen ön sipariş</td><td><code>reservation_id</code>, <code>menu_item_id</code>, <code>quantity</code>, <code>variant</code></td></tr>
          <tr><td><code>messages</code></td><td>Müşteri ve işletme yazışması</td><td><code>user_id</code>, <code>sender_role</code>, <code>message_text</code>, <code>is_read</code></td></tr>
        </tbody>
      </table></div>
      <p>Verilen siparişin fiyatı <code>unit_price</code> sütununda saklanır; menü fiyatı sonradan değişse eski sipariş tutarı bozulmaz. Siparişi olan masa ya da ürün silinemez; ürün “stokta yok” yapılabilir.</p>
    </section>

    <section>
      <?= $h2('kurallar') ?>
      <p>Sistemin kuralları <code>includes/auth.php</code> başındaki sabitlerle belirlenir ve tasarım değişikliklerinde bozulmaz.</p>
      <h3>Masa ayırtma</h3>
      <ul>
        <li>Masa en fazla 30 dakika önceden ayırtılır; seçenekler 15, 20 ve 30 dakikadır. Süre dolunca masa kendiliğinden müsait olur.</li>
        <li>Bir kişinin aynı anda tek aktif rezervasyonu olabilir.</li>
        <li>Ayırttıktan 10 dakika sonra yapılan iptal, gelmeme sayılır. 2 saat içinde 2 kez gelmeyen kişi bir süre masa ayırtamaz.</li>
        <li>Kroki üç durumlu canlı doluluk gösterir (müsait, rezerve, oturuyor) ve 10 saniyede bir yenilenir.</li>
      </ul>
      <h3>QR ile masaya oturma ve sipariş</h3>
      <ul>
        <li>Oturma yalnız QR (ya da masa kodu) ile başlar. Ayırttığı masada ön sipariş yoksa menü açılır; doluysa arkadaşlara katılım onayı istenir.</li>
        <li>Üyeliksiz ad yazarak sipariş verilir. Sipariş üç aşamadan geçer: Sipariş Alındı, Hazırlanıyor, Servis Edildi; takip sayfası kendiliğinden güncellenir.</li>
        <li>Verilen sipariş değişebilir: açık sipariş müsait bir masaya taşınır; kalemler ve iptal yalnız Sipariş Alındı aşamasında yapılır.</li>
        <li>Hesap kapatılınca masa boşaltılır ve giriş yapmış üyeye bir damga işlenir; 6 damga bir içecek hediye eder.</li>
      </ul>
      <h3>Diğer</h3>
      <ul>
        <li>Kahve tavsiyesi: üç soruda öneri; çeşitli ürünlerde (bitki çayı, tart) çeşit seçimi.</li>
        <li>Müşteri paneli: rezervasyon takibi ve işletmeyle mesajlaşma.</li>
        <li>Yönetim paneli: sipariş, canlı salon, rezervasyon, menü, mesajlar ve Kazanç Defteri (günlük, haftalık, aylık, yıllık ciro; CSV dışa aktarma).</li>
        <li>Animasyon: üst menüdeki düğme tüm hareketi durdurur; bu tercih tarayıcıda saklanır.</li>
      </ul>
    </section>

    <section>
      <?= $h2('api') ?>
      <p>Sayfalar yenilenmeden <code>$.ajax</code> ile <code>api/</code> altındaki 13 dosyayı çağırır; yanıtlar JSON'dur. Adres ön eki <code>base_url()</code> ile bulunduğu için proje ister kök dizinde ister alt klasörde çalışır.</p>
      <div class="rapor-table"><table>
        <thead><tr><th>Uç nokta</th><th>Görevi</th></tr></thead>
        <tbody>
          <tr><td><code>check_in.php</code></td><td>QR ya da masa koduyla masaya oturma, onay gerektiren durumlar</td></tr>
          <tr><td><code>create_table_order.php</code></td><td>Masadan sipariş verme</td></tr>
          <tr><td><code>get_order_status.php</code></td><td>Takip sayfasının sipariş durumunu yenilemesi</td></tr>
          <tr><td><code>change_order.php</code></td><td>Masa değiştirme, kalem değiştirme, sipariş iptali</td></tr>
          <tr><td><code>request_bill.php</code></td><td>Hesap isteme</td></tr>
          <tr><td><code>get_availability.php</code></td><td>Krokideki masa durumlarının yenilenmesi</td></tr>
          <tr><td><code>create_reservation.php</code></td><td>Masa ayırtma ve ön sipariş</td></tr>
          <tr><td><code>cancel_reservation.php</code></td><td>Rezervasyon iptali (geç iptal kaydı dahil)</td></tr>
          <tr><td><code>send_message.php</code></td><td>Müşteri ve işletme mesajı</td></tr>
          <tr><td><code>menu_stats.php</code></td><td>Menüde günün çok tercih edilen ürünleri</td></tr>
          <tr><td><code>admin_order_action.php</code></td><td>Siparişi ilerletme ve hesabı kapatma (yönetici)</td></tr>
          <tr><td><code>admin_table_action.php</code></td><td>Masa durumu ve yeni masa (yönetici)</td></tr>
          <tr><td><code>admin_menu_action.php</code></td><td>Ürün ekleme, düzenleme, stok (yönetici)</td></tr>
        </tbody>
      </table></div>
      <p>Durum değiştiren işlemler POST ile gelir ve CSRF belirteciyle korunur; QR sayfasını açmak (GET) durumu değiştirmez.</p>
    </section>

    <section>
      <?= $h2('guvenlik') ?>
      <div class="rapor-table"><table>
        <thead><tr><th>Risk</th><th>Önlem</th></tr></thead>
        <tbody>
          <tr><td>SQL enjeksiyonu</td><td>Tüm sorgular PDO hazır ifadeleriyle (<code>prepare</code> / <code>execute</code>)</td></tr>
          <tr><td>XSS</td><td>Tüm çıktılar <code>e()</code> (htmlspecialchars) ile kaçışlanır</td></tr>
          <tr><td>Şifre saklama</td><td>Şifreler <code>password_hash</code> ile saklanır, <code>password_verify</code> ile denetlenir</td></tr>
          <tr><td>CSRF</td><td>Durum değiştiren işlemler oturuma bağlı CSRF belirteci ister</td></tr>
          <tr><td>Oturum</td><td>Çerez <code>httponly</code> ve <code>SameSite=Lax</code></td></tr>
          <tr><td>Açık yönlendirme</td><td>Giriş sonrası dönüş yalnız proje içindeki sayfalara izinlidir (<code>safe_redirect_target</code>)</td></tr>
          <tr><td>Eşzamanlı istekler</td><td>Masa, kullanıcı, rezervasyon sırasıyla kilit alınır; çift ayırtma ve çift oturma engellenir</td></tr>
          <tr><td>Yetki</td><td>Yönetim sayfaları ve <code>admin_*</code> uç noktaları yalnız yönetici rolüne açıktır</td></tr>
          <tr><td>Hata sızıntısı</td><td>Canlı sunucuda <code>display_errors</code> kapalıdır, hatalar günlüğe yazılır</td></tr>
          <tr><td>Sunucu bilgileri</td><td>Veritabanı şifresi GitHub deposunda tutulmaz; canlı ayar yer tutucuyla bırakılır</td></tr>
        </tbody>
      </table></div>
    </section>

    <section>
      <?= $h2('test') ?>
      <p>Son çalıştırmada 270 testin 270'i geçti, hata yok. Testler çalışan siteye karşı uçtan uca çalışır ve <code>tests/</code> klasöründedir.</p>
      <div class="rapor-table"><table>
        <thead><tr><th>Dosya</th><th>Ne denetler</th></tr></thead>
        <tbody>
          <tr><td><code>tests/test.php</code></td><td>Rezervasyon kuralları, QR ile oturma, sipariş akışı ve değiştirme, menü ve sayfa içerikleri, yetkiler</td></tr>
          <tr><td><code>tests/race.php</code></td><td>Eşzamanlı istekler: üç çalıştırmada 25.920 istek, 500 hatası yok</td></tr>
          <tr><td><code>tests/run.ps1</code></td><td>Veritabanını kurar, testi çalıştırır, demo veriyi geri yükler</td></tr>
        </tbody>
      </table></div>
      <p>Eşzamanlılık testi, kilit sırası düzeltilmeden önce iki istekte kilitlenme (deadlock) bulmuştu; düzeltmeden sonra yeni kilitlenme kaydedilmedi. Testler yerel veritabanını silip yeniden kurar, bu yüzden yalnız geliştirme bilgisayarında çalıştırılır. <code>tests/.htaccess</code> klasöre web erişimini kapatır ve klasör sunucuya yüklenmez.</p>
      <p>Tarayıcıda da elle denendi: 1280 ve 375 piksel genişlik, hareket açık ve kapalı, konsolda hata yok. Canlı kamera gerçek bir telefonda denenmedi.</p>
    </section>

    <section>
      <?= $h2('kurulum') ?>
      <h3>Yerel kurulum (XAMPP)</h3>
      <ol>
        <li>Proje klasörünü <code>C:\xampp\htdocs\cafe-projesi</code> konumuna koyun.</li>
        <li>XAMPP Control Panel'de Apache ve MySQL'i başlatın.</li>
        <li>phpMyAdmin'de <code>atelier_cafe_db</code> veritabanını oluşturup seçin, <code>database.sql</code> dosyasını içe aktarın.</li>
        <li><code>http://localhost/cafe-projesi/</code> adresini açın.</li>
      </ol>
      <h3>Üniversite sunucusuna yükleme (Linux, paylaşımlı hosting)</h3>
      <ol>
        <li><code>config/db.php</code> içinde <code>DB_CANLI</code> bloğuna panelden alınan veritabanı adı, kullanıcı ve şifre yazılır; adres <code>localhost</code> dışına çıkınca bu blok kendiliğinden seçilir.</li>
        <li>Yerel veritabanı <code>mysqldump</code> ile, <code>CREATE DATABASE</code> ve <code>USE</code> satırları olmadan dışa aktarılır ve sunucunun phpMyAdmin'inde içe aktarılır.</li>
        <li>Site dosyaları FileZilla ile FTP üzerinden <code>webler/&lt;öğrenci numarası&gt;</code> klasörüne yüklenir. <code>.git</code>, <code>tests</code>, belgeler ve <code>.sql</code> dosyaları yüklenmez.</li>
        <li>Sitenin açılıp açılmadığı <code>http://fef.ogu.edu.tr/webler/&lt;öğrenci numarası&gt;/</code> adresinden denenir.</li>
      </ol>
      <p>Yollar <code>base_url()</code> ile üretildiği için alt klasörde kırık bağlantı oluşmaz; dosya adlarında büyük/küçük harf uyumu da denetlendi (Linux dosya sistemi harfe duyarlıdır).</p>
    </section>

    <section>
      <?= $h2('sinirlar') ?>
      <div class="rapor-table"><table>
        <thead><tr><th>Sınırlılık</th><th>Öneri</th></tr></thead>
        <tbody>
          <tr><td>Canlı site <code>http://</code> olduğu için tarayıcı kamerayı açmaz; QR görseli yükleme ya da masa kodu seçme kullanılır</td><td>Sunucuya HTTPS sertifikası eklemek</td></tr>
          <tr><td>Deneme hesapları ve giriş sayfasındaki demo düğmeleri veritabanında ve kodda duruyor</td><td>Yayına almadan demo kullanıcıları silmek, yönetici şifresini değiştirmek, düğmeleri kaldırmak</td></tr>
          <tr><td>Sitede şifre değiştirme ekranı yok</td><td>Profil sayfasına şifre değiştirme eklemek</td></tr>
          <tr><td>Yönetim panelinde yeni sipariş için sesli ya da bildirimli uyarı yok</td><td>Yeni siparişte sesli uyarı</td></tr>
          <tr><td>QR ile oturma, masanın başında olmayan biri kodu paylaşırsa uzaktan yapılabilir</td><td>Masa kodunu dönemsel değişen belirteçle eşlemek</td></tr>
          <tr><td>Canlı kamera ve mobil görünüm gerçek telefonlarda sınanmadı</td><td>Birkaç farklı telefonda deneme</td></tr>
          <tr><td>Ödeme ve stok düşümü yok; hesap kasada kapatılır</td><td>Çevrimiçi ödeme ve gerçek stok sayımı</td></tr>
        </tbody>
      </table></div>
    </section>
  </article>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
