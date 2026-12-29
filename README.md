# Fare'nin Evi

Saklı bir kahve evi için hazırlanmış web sitesi. Misafirler oturdukları masadan sipariş verir ya da yola çıkmadan canlı krokiden masa ayırtır. İşletme ise siparişleri, masaları, menüyü ve müşteri mesajlarını tek panelden yönetir.

**Kullanılan teknolojiler:** PHP 8 (framework yok), MySQL / MariaDB, PDO, jQuery 3.7.1, HTML, CSS ve SVG. Composer ya da npm kurulumu gerekmez.

## İçindekiler

- [Neler yapılabilir?](#neler-yapılabilir)
- [Menü](#menü)
- [Kurulum](#kurulum)
- [Eski kurulumu güncelleme](#eski-kurulumu-güncelleme)
- [Demo hesaplar](#demo-hesaplar)
- [Müşteri olarak kullanım](#müşteri-olarak-kullanım)
- [Yönetici olarak kullanım](#yönetici-olarak-kullanım)
- [Masa ayırtma kuralları](#masa-ayırtma-kuralları)
- [Görseller ve animasyonlar](#görseller-ve-animasyonlar)
- [Klasör yapısı](#klasör-yapısı)
- [Ayarları değiştirme](#ayarları-değiştirme)
- [Siteyi yayına alma](#siteyi-yayına-alma)
- [Sık karşılaşılan sorunlar](#sık-karşılaşılan-sorunlar)

## Neler yapılabilir?

| Müşteri | Yönetici |
|---|---|
| Oturduğu masayı seçip sipariş verir | Gelen siparişleri sırayla hazırlar ve kapatır |
| Siparişinin durumunu canlı izler | Masaların durumunu krokiden değiştirir |
| Krokiden 15, 20 ya da 30 dakikalığına masa ayırtır | Rezervasyonları görür ve yönetir |
| Masadaki QR kodu okutup geldiğini bildirir | Masa ekler, QR kodlarını yazdırır |
| Üç soruda kendine uygun içeceği bulur | Menüye ürün ve çeşit ekler, fiyat ve stok günceller |
| Damga toplar, 6 damgada ücretsiz içecek alır | Müşteri mesajlarını yanıtlar |

## Menü

Menüde dört bölümde 18 ürün bulunur:

- İmza & Klasik Kahveler
- Demleme & Soğuk Kahve
- Sıcak & Bitkisel Seçkiler
- Fırından Tatlılar & Eşlikçiler

Ürünler üçlü galeride, yavaşça kıvrılan çerçeveler içindeki giflerle gösterilir. Bitki çayı ve mevsim tartında çeşit düğmelerle seçilir; seçilen çeşit siparişinizde, sipariş takibinde ve yönetim panelinde de görünür.

## Kurulum

Windows ve [XAMPP](https://www.apachefriends.org/tr/index.html) (PHP 8 ya da üstü) için anlatılmıştır.

1. **Projeyi indirin.** GitHub'da **Code > Download ZIP** deyin, zip'i açın ve klasörün adını `cafe-projesi` yapın. Git kullanıyorsanız bu komut 2. adımı da yapar:

   ```bash
   git clone https://github.com/na1chh/cafe-project.git C:/xampp/htdocs/cafe-projesi
   ```

2. **Klasörü yerine koyun.** Klasör `C:\xampp\htdocs\cafe-projesi` konumunda olmalı. `index.php` doğrudan bu klasörün içinde durmalı.
3. **Sunucuyu başlatın.** XAMPP Control Panel'de **Apache** ve **MySQL** için **Start** düğmesine basın.
4. **Veritabanını yükleyin.** http://localhost/phpmyadmin adresini açın, `atelier_cafe_db` adında (`utf8mb4_turkish_ci`) boş bir veritabanı oluşturup seçin, **İçe Aktar** sekmesinden `database.sql` dosyasını yükleyin.
5. **Siteyi açın:** http://localhost/cafe-projesi/

XAMPP'ın varsayılan MySQL ayarlarında (kullanıcı `root`, şifre boş) başka bir ayar gerekmez. Gif dosyaları yüzünden proje yaklaşık 75 MB'tır; indirme biraz sürebilir.

> **Dikkat:** `database.sql` yeniden içe aktarılırsa tüm tablolar silinir ve dosyadaki döküme döner. Döküm ciro demo verisini de içerir; üstüne `seed_kazanc_demo.sql` çalıştırmayın. Testlerin göreli tarihli örnek verisi `tests/ornek_veri.sql` dosyasıdır.

## Eski kurulumu güncelleme

Veritabanınızdaki kayıtları silmeden yeni sürüme geçmek için önce bir yedek alın (phpMyAdmin > **Dışa Aktar**). Ardından şu dosyaları sırayla, veritabanınızı seçip **İçe Aktar** sekmesinden çalıştırın:

1. `update_menu.sql`: yeni menüyü ve çeşit alanlarını ekler.
2. `update_v5.sql`: masaların krokideki konumlarını ve bazı metinleri günceller.
3. `update_v6.sql`: marka adını ve demo e-postalarını Fare'nin Evi olarak günceller.
4. `update_v7.sql`: 20 masalık Moka Pot krokisini, ön siparişli check-in ve hesap isteme sütunlarını ekler (mevcut kurulumda güncel kod için zorunludur; basılı QR kodlarını yeniden yazdırın).
5. `update_v8.sql`: yenilenen krokiye göre 8 masanın yerini, adını ve açıklamasını, ürün adlarında da marka yazımını günceller.
6. `update_v10.sql`: bar taburesi masalarını (O1, O6) kaldırır, geçmiş sipariş ve rezervasyonlarını O3 ve O7'ye taşır (Kazanç Defteri bozulmaz); O3, O8, K1 ve K2'yi 6 kişilik yapar. Kroki artık 18 masadır.
7. `update_v11.sql`: P5 ve P6'yı tek 6 kişilik "Koltuk Köşesi" masasında (P5) birleştirir; P6 kayıtları P5'e taşınır. Kroki 17 masa olur.

Menüden kaldırılan ürünlere ait eski sipariş satırları silinir. Sıfırdan kurulumda bu dosyalara gerek yoktur.

## Demo hesaplar

Giriş sayfasındaki demo düğmeleri bilgileri sizin yerinize doldurur. Hepsinin şifresi `123456`.

| Hesap | E-posta | Denemek için |
|---|---|---|
| Yönetici | `admin@fareninevi.com` | İşletme paneli |
| Zeynep (müşteri) | `zeynep@fareninevi.com` | 6 damgası var, ücretsiz içecek kullanabilir |
| Kaan (müşteri) | `kaan@fareninevi.com` | Ayırtılmış bir masası var; veritabanı yüklendikten 25 dakika sonra süresi dolar |

## Müşteri olarak kullanım

### Masadan sipariş verme

Üyelik gerekmez.

1. Üst ortadaki **QR Okut** düğmesine basın ya da masadaki QR kodu telefonunuzun kamerasıyla okutun.
2. Kamera yoksa aynı pencerede masa kodunu (P1, O3, K1…) seçin ya da yazın. Menü o masaya bağlı açılır.
3. Menüde **+ Ekle** ile ürünleri seçin. Çeşidi olan üründe önce çeşidi işaretleyin.
4. Adınızı yazıp **Siparişi Fare'ye İlet** düğmesine basın.
5. Açılan sayfada siparişin durumunu izleyin: alındı, hazırlanıyor, servis edildi.

Ne içeceğinize karar veremediyseniz menünün üstündeki **Sana Özel Kahve Tavsiyesi** bölümünde üç soruyu yanıtlayın.

### Masa ayırtma

Müşteri hesabı gerekir. Giriş sayfasındaki üye olma bağlantısından hesap açabilirsiniz.

1. **Masa Ayırt** düğmesiyle krokiyi açın. İsterseniz bölge (Pencere Kenarı, Orta Halka, Salon Köşesi), priz ya da sessiz köşe süzgeçlerini kullanın.
2. Fareyi bir masanın üzerine getirin. Masanın bilgileri ve durumu görünür. Telefonda masaya dokunun.
3. Müsait bir masada ayırtma düğmesine basın.
4. Kaç dakika içinde geleceğinizi seçin. İsterseniz not ve ön sipariş ekleyin.
5. Onayladıktan sonra kalan süreyi **Panelim** sayfasından izleyin. İptal de buradan yapılır.

| Krokideki renk | Anlamı |
|---|---|
| Orman yeşili | Müsait |
| Kehribar | Rezerve, misafir yolda |
| Kiremit kırmızısı | Müşteri oturuyor |

Krokideki durumlar 10 saniyede bir yenilenir.

### Masaya gelince

Masadaki QR kodu okutun; oturum kendiliğinden başlar, ayrıca bir düğmeye basmanız gerekmez.

- **Ayırttığınız masa:** ön siparişiniz Fare'ye iletilir ve takip ekranı açılır; ön siparişiniz yoksa menü açılır. Giriş yapmadıysanız önce giriş yapmanız istenir.
- **Boş masa:** hemen oturursunuz ve menü açılır.
- **Dolu masa:** arkadaşlarınızın yanına katıldığınızı onaylamanız istenir.
- **Başka masada rezervasyonunuz varsa:** onaylarsanız o rezervasyon iptal edilir.

Oturduktan sonra süre sınırı yoktur. Sayfa içindeki kamera yalnız `https` ya da `localhost` adresinde açılır; diğer durumlarda telefonun kendi kamerasını ya da kod alanını kullanın.
### Damga kartı ve mesajlar

- Giriş yapıp masadan sipariş verirseniz hesabınız kapatıldığında bir damga kazanırsınız. 6 damga ile siparişinizdeki bir içecek ücretsiz olur.
- **Panelim** sayfasındaki **İşletme Sahibine Soru Sor** bölümünden mesaj yazabilir ya da hazır sorulardan birini seçebilirsiniz.

## Yönetici olarak kullanım

Yönetici hesabıyla giriş yapınca **İşletme paneli** açılır.

| Sekme | Yapılabilecekler |
|---|---|
| **Masa siparişleri** | Siparişi hazırlanıyor ve servis edildi aşamalarına ilerletin. Hesap kapatılınca masa yeniden müsait olur ve üyelere damga işlenir. |
| **Canlı salon** | Krokiden bir masa seçip durumunu değiştirin. Masanın QR kodu da burada görünür. Yeni masa ekleyebilirsiniz. |
| **Rezervasyonlar** | Yoldaki, bugünkü ve geçmiş kayıtları görün, geleni işaretleyin ya da iptal edin. |
| **Kahve menüsü** | Ürün ekleyin, düzenleyin, silin. **Çeşitler** alanına seçenekleri virgülle yazın. Stok durumunu ve Fare'nin Tavsiyesi işaretini açıp kapatın. **Toplu Fiyat Güncelleme** ile tüm ürünlere, bir kategoriye ya da yalnız işaretlediğiniz ürünlere yüzdelik zam veya indirim yapın; son işlem, çıkış yapana kadar geri alınabilir. Eski siparişler ve Kazanç Defteri değişmez. |
| **Müşteri mesajları** | Mesajları okuyun, kendiniz yazarak ya da hazır yanıtlarla cevaplayın. |
| **Kazanç Defteri** | Ayrı sayfada günlük, haftalık, aylık ve yıllık ciroyu grafikle izleyin, en çok kazandıran ürünleri görün, dökümü CSV (Excel) olarak indirin. |
| **Fiyat Geçmişi** | Ayrı sayfada her fiyat değişikliğini eski ve yeni fiyatı, tarihi ve yapan yöneticiyle görün; ürüne ya da işlem türüne göre süzün. Kayıtlar `fiyat_gecmisi` tablosunda durur; tablo ilk kullanımda kendiliğinden oluşur. |

**Kazanç nasıl sayılır:** yalnızca hesabı kapatılmış adisyonlar cirodur; açık olanlar "Masalarda bekleyen açık tutar" olarak ayrı gösterilir. Tarih olarak hesabın kapandığı an kullanılır: dün verilip bugün kapatılan adisyon bugünün kazancına yazılır. Grafikler Chart.js'i internetten yükler. `database.sql` dökümü geçmiş satışları zaten içerir; boş bir defterde örnek satış görmek için `seed_kazanc_demo.sql` dosyasını phpMyAdmin'de `atelier_cafe_db` seçiliyken çalıştırın; silme komutu dosyanın başındadır.

**QR kodlarını yazdırmak için:** **Canlı salon** sekmesinde tüm masaların QR kodlarını yazdırma bağlantısını açın ve **Yazdır** düğmesine basın. Kodlar, sayfayı hangi adresten açtıysanız o adrese yönlendirir. `localhost` ile üretilen kodlar telefonda açılmaz.

## Masa ayırtma kuralları

- Masa en fazla **30 dakika** önceden ayırtılır. Seçenekler 15, 20 ve 30 dakikadır.
- Süre dolunca masa kendiliğinden yeniden müsait olur.
- Bir kişinin aynı anda yalnızca **bir** aktif rezervasyonu olabilir.
- Ayırttıktan **10 dakika** geçtikten sonra yapılan iptal, gelmeme sayılır.
- **2 saat** içinde **2 kez** gelmeyen kişi bir süre masa ayırtamaz. Ne kadar beklemesi gerektiği ekranda yazar.

## Görseller ve animasyonlar

- Ana sayfa tek ekranlık giriş sahnesidir. `giriskismi` (mp4 ya da gif) döngüde oynar; kapıya ya da düğmelere tıklanınca `kapiaciliyor` (mp4, webm ya da gif) 1,3 saniyede (gif için 1,25 saniye) sizi içeri alır. Video 11,8. saniyeden 1,65 hızla oynar. Son 280 ms'de ekran krem-altın ışıkla dolar; ışık hedef sayfada dağılır, krokide görsel ve masa rozetleri sırayla belirir. Süreler `assets/js/entrance.js` başındaki sabitlerdedir. Dosyalar `assets/images/cafe/` ya da `fareninevi/` altında aranır.

- Animasyon yuvaları (`assets/images/cafe/` ya da `fareninevi/`; `gif`, `webp`, `mp4`, `webm`, `png`):

  | Dosya adı | Göründüğü yer |
  |---|---|
  | `rezervasyon-hero` | Giriş ve üye olma sayfaları |
  | `giris-animasyon` | Giriş sayfalarında, `rezervasyon-hero` yoksa |
  | `yer-animasyon` (ya da `yer_animasyon`) | Yer adının solunda (ayırtma sayfası ve masa şeridi) |
  | `durum-1` (ya da `siparis-alindi`) | Takip: Sipariş Alındı |
  | `durum-2` (ya da `hazirlaniyor`, `siparisiniz-hazirlaniyor`) | Takip: Siparişiniz Hazırlanıyor |
  | `durum-3` (ya da `hazir`) | Takip: Servis Edildi |
  | `tavsiye-soru-1`, `-2`, `-3` | Kahve tavsiyesinde her sorunun yanı |

- Kategori başlığı ikonları: `assets/images/cafe/` içine `ikon-kahve`, `ikon-demleme`, `ikon-bitki-cayi`, `ikon-tatli` adıyla `gif`, `webp`, `mp4`, `webm` ya da `png` dosyası koyun; aynı adlı `png` animasyon kapalıyken gösterilir.
- Ürün gifleri `assets/images/cafe/fareninevi/`, durağan ilk kareleri `stills/` klasöründedir.
- Gif yalnızca ekrandayken oynar. Üst menüdeki **Animasyon: Açık / Kapalı** düğmesi kapalıyken ya da cihazda hareket azaltma açıkken durağan kare gösterilir.
- Gif ürün adındaki anahtar sözcüğe göre seçilir (`includes/menu_illustrations.php`, `product_gif()`). Eşleşmesi olmayan ürün el çizimi görselle gösterilir.
- Diğer kafe görselleri `assets/images/cafe/` klasöründedir; dosya adları oradaki `README.txt` içinde yazar.
- Tasarım kuralları (renkler, yazı tipleri, çizgi dili) `CLAUDE.md` dosyasındadır.

## Klasör yapısı

```text
cafe-projesi/
├── index.php              Ana sayfa
├── qr_checkin.php         QR ile masaya oturma
├── menu.php               Menü, tavsiye sihirbazı ve siparişiniz paneli
├── siparis_durum.php      Canlı sipariş takibi
├── kroki.php              Canlı kroki
├── rezervasyon.php        Masa ayırtma onayı ve ön sipariş
├── checkin.php, masa_sec.php   Eski adresler, qr_checkin.php'ye yönlenir
├── musteri_paneli.php     Müşteri paneli
├── login.php, register.php, logout.php
├── database.sql           Yerel veritabanının birebir dökümü (hosting'e içe aktarılır)
├── update_menu.sql        Eski veritabanını yeni menüye taşır
├── update_v5.sql          Masa konumları ve metin güncellemesi
├── update_v7.sql          Moka Pot krokisi ve check-in güncellemesi
├── update_v8.sql          Yenilenen krokiye göre masa yerleri
├── update_v9.sql          Masa açıklamalarında "Barista" yerine "Fare"
├── update_v10.sql         Bar taburelerini kaldırır, büyük masaları 6 kişilik yapar
├── update_v11.sql         P5 ve P6'yı tek 6 kişilik masada birleştirir
├── seed_kazanc_demo.sql   Kazanç Defteri için örnek geçmiş satışlar (isteğe bağlı)
├── CLAUDE.md              Tasarım kuralları
├── admin/                 İşletme paneli, Kazanç Defteri, Fiyat Geçmişi ve QR yazdırma sayfası
├── api/                   Sayfaların arka planda çağırdığı işlemler (JSON)
├── assets/
│   ├── css/               Stil dosyası
│   ├── js/                jQuery ve sayfa betikleri
│   └── images/cafe/       Kafe görselleri ve ürün gifleri
├── config/db.php          Veritabanı bağlantısı
└── includes/              Ortak fonksiyonlar, üst ve alt bölüm, kroki ve menü çizimleri
```

## Ayarları değiştirme

| Değiştirmek istediğiniz | Nereden? |
|---|---|
| Ürünler, çeşitler, fiyatlar, stok | İşletme paneli > **Kahve menüsü** |
| Yeni masa | İşletme paneli > **Canlı salon** |
| Rezervasyon süreleri, gelmeme sınırı, damga sayısı | `includes/auth.php` dosyasının başındaki sabitler |
| Renkler ve görünüm | `assets/css/style.css` |
| Hazır yönetici yanıtları | `assets/js/admin.js` içindeki `QUICK` listesi |
| Veritabanı bilgileri | `config/db.php` |

Rezervasyon sürelerini değiştirirseniz sayfalardaki "30 dakika" yazan metinleri de elle güncelleyin.

## Siteyi yayına alma

1. Hosting panelinizden boş bir veritabanı ve kullanıcı oluşturun.
2. phpMyAdmin'de bu veritabanını seçip `database.sql` dosyasını içe aktarın (dosyada `CREATE DATABASE` / `USE` satırı yoktur).
3. Dosyaları hosting'in web klasörüne (genellikle `public_html`) yükleyin. `.git` klasörünü ve `.sql` dosyalarını yüklemeyin.
4. Sunucudaki `config/db.php` dosyasında `DB_CANLI` bölümünü kendi bilgilerinizle doldurun.
5. Demo hesapları güvene alın:
   - Yönetici şifresini değiştirin. Sitede şifre değiştirme ekranı yoktur. Aşağıdaki komutun verdiği metni phpMyAdmin'de `users` tablosundaki yönetici satırının `password_hash` alanına yapıştırın:

     ```bash
     C:/xampp/php/php.exe -n -r "echo password_hash('yeni-sifreniz', PASSWORD_DEFAULT);"
     ```

   - Demo müşterileri (Zeynep ve Kaan) `users` tablosundan silin.
   - `login.php` içindeki demo düğmelerini kaldırın.
6. QR kodlarını kendi alan adınızdan yeniden yazdırın.

> **Güvenlik:** Gerçek veritabanı şifresini GitHub'a göndermeyin. Depo herkese açıktır.

## Sık karşılaşılan sorunlar

| Sorun | Çözüm |
|---|---|
| "Kahve hazır, veritabanı değil." yazıyor | MySQL'in çalıştığını ve `database.sql` dosyasının yüklendiğini kontrol edin. MySQL şifreniz varsa `config/db.php` içindeki `DB_YEREL` bölümüne yazın. |
| Sayfa bulunamadı (404) | Klasörün `C:\xampp\htdocs\cafe-projesi` konumunda olduğunu kontrol edin. |
| Sayfada PHP kodları görünüyor | Dosyayı çift tıklayarak açmayın, `http://localhost/cafe-projesi/` adresini kullanın. |
| Apache başlamıyor | 80 numaralı bağlantı noktasını başka bir program kullanıyor olabilir. O programı kapatıp yeniden deneyin. |
| QR kod telefonda açılmıyor | Bilgisayar ve telefon aynı ağdayken QR sayfasını bilgisayarın yerel IP adresiyle açın (ör. `http://192.168.1.20/cafe-projesi/admin/qr.php`) ve o sayfadaki kodu okutun. |
| Bir masa ya da ürün silinmiyor | Sipariş veya rezervasyon kaydı olan masa ile siparişlerde yer alan ürün silinemez. Ürünü "stokta yok" yapabilirsiniz. |

## Sipariş sonrası değişiklik

Takip ekranındaki **Masa Değiştir** ile açık sipariş (ve varsa rezervasyonu) müsait bir masaya taşınır. **Siparişi Değiştir** ile "Sipariş Alındı" aşamasında adet değiştirilir, ürün eklenir veya çıkarılır ve sipariş iptal edilebilir; hazırlık başladıktan sonra yalnız ek sipariş verilir.

## Testler

`tests/test.php` çalışan siteye karşı uçtan uca denetim yapar, `tests/race.php` eşzamanlı istekleri dener. **Testler yerel veritabanını silip yeniden kurar**; yalnız geliştirme bilgisayarında çalıştırın. Projenin güncel kopyası web klasöründeyken:

```powershell
powershell -ExecutionPolicy Bypass -File tests\run.ps1
```

Web klasörü ya da adres farklıysa `CAFE_WEB_DIR`, `CAFE_URL` ortam değişkenlerini verin.
