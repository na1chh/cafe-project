# Fare'nin Evi: tasarım anayasası

Bu dosya projedeki tüm arayüz kodunun uyacağı kalıcı kuralları içerir. Yeni sayfa, bileşen ya da CSS yazarken önce burayı okuyun.

## Proje

Fare'nin Evi, "saklı kahve evi" tonunda bir kafe sitesidir. Saf PHP 8+, PDO (hazır sorgular), jQuery ve satır içi SVG kullanılır. Laravel, Symfony ve Composer kullanılmaz. Çıktılar `e()` (htmlspecialchars) ile kaçışlanır. İş mantığı (30 dk masa tutma, 2 saatte en fazla 2 gelmeme, üç durumlu canlı doluluk, QR ile masaya oturma (oturma yalnız QR ile başlar, `seated_here()`), masadan sipariş, mesajlaşma) tasarım değişikliklerinde değiştirilmez. Verilmiş sipariş `api/change_order.php` üzerinden değişir: açık sipariş müsait bir masaya taşınabilir (QR yeniden istenmez); kalemler ve iptal yalnız "Sipariş Alındı" aşamasında değişir.

## Yasaklar

- **Yapay zeka şablonu görünümü yasaktır:** parlak gradyan butonlar, soğuk gri gölgeli beyaz kartlar.
- **Arayüzde emoji yasaktır** (☕ ✨ 📍 🕒 gibi). Metin içinde de, düğmede de kullanılmaz. İkon gereken yerde `stroke-width="1.6"` ince çizgili satır içi SVG kullanılır (`icon()` yardımcısı).
- Gri düz ayırıcı çizgi yerine, bölüm geçişlerinde dalgalı orman yeşili SVG ayırıcı (`wave()` yardımcısı) kullanılır.

## Renk paleti (CSS değişkenleri)

| Değişken | Değer | Kullanım |
|---|---|---|
| `--cream` | `#F6F1E7` | Kâğıt zemini |
| `--espresso` | `#2B1D13` | Mürekkep: ana metin |
| `--terra` | `#B84A39` | Ana aksiyon, italik vurgu, fiyatlar, "Oturuyor" |
| `--sage` | `#234B3A` | Koyu orman yeşili: ikinci vurgu, "Müsait", dalgalı ayırıcılar |
| `--amber` | `#C98A3C` | Kehribar: "Rezerve" ve bekliyor durumu |
| `--paper` | `#FBF8F2` | Kart içi kâğıt tonu |

Canlı durum renkleri her yerde aynıdır: Müsait `#234B3A`, Rezerve `#C98A3C`, Oturuyor `#B84A39`.

## Tipografi

- Başlıklar, marka adı ve menü fiyatları: `'Fraunces', serif` (600, 700, 800) (Türkçe karakterler Google Fonts `latin-ext` ile doğru görünür).
- Gövde, menü yazıları, düğme ve etiketler: `'Lora', serif` (500, 600, 700; gövde 500, mürekkep `#2B1D13`). CSS değişkeni adı `--sans` olarak kaldı.

## Yumuşak kâğıt dili

- Köşeli kutu yoktur. Kart, panel ve modal `24px`; düğme, filtre sekmesi ve rozet hap biçimi (`999px`); form girdileri `14px`.
- Kalın siyah çerçeve ve sert ofset gölge kullanılmaz. Kenarlık `1px solid var(--warm)` (`rgba(112, 88, 66, .14)`), gölge `var(--paper-shadow)` (`0 10px 28px rgba(62, 46, 32, .08)`).
- Kroki çerçevesizdir: kutu, kenarlık ve gölge olmadan krem zeminin üstünde durur; yakınlaştırma düğmeleri ayrı yuvarlak düğmelerdir.
- Ana sayfa ve yönetim dışındaki tüm sayfalarda `#F6F1E7` zemin üzerinde ince ve sakin (`%15`, `#8C7355`, 120px) kahve çekirdeği ve dört köşeli yıldız duvar kâğıdı deseni bulunur.

İstisna: kroki üzerindeki masa rozetleri (`.tbl--badge`) altındaki masa görünsün diye yarı şeffaftır, 8px köşeli ve hafif yumuşak gölgelidir.

İstisna: animasyon yuvaları (`.organic`, `.auth__frame`) organik kıvrımlı çerçeve kullanır. Menü kartı görselleri (`.menu-card .mini__frame`) 4:3 dikdörtgen, `14px` köşeli ve `object-fit: contain` ile kesilmeden gösterilir. Tavsiye sorularındaki animasyon (`.wizard__art`) çerçevesizdir. Dantel ya da bulut maskesi eklenmez.

## Kâğıda eriyen animasyonlar

Ayırtma ekranındaki yer animasyonu, tavsiye soruları, takip aşamaları ve giriş animasyonu kutusuzdur: zemin, kenarlık ve gölge yok; `mix-blend-mode: multiply`, hafif `brightness/contrast` ve dört kenarda `mask-image` geçişi. Boş yan şeritler dosya adına göre `object-fit: cover` ile kırpılır; çizim boyutu farklı yeni bir dosya konursa bu oranlar yeniden ayarlanmalıdır.

## Masal kitabı süsleri

`style.css` içinde `STORYBOOK:` başlıklı bloklardır (parşömen ve köşe, dipnot, sayfa süzülmesi). Büyük ilk harf (drop-cap) kullanılmaz; her biri ayrı ayrı silinebilir.

## Hareket kontrolü

- Üst menüdeki "Animasyon: Açık / Kapalı" düğmesi `body` üzerinde `.motion-off` sınıfını açıp kapatır ve tercihi `localStorage` içinde (`pinhan.motion`) saklar.
- Her yeni animasyon `.motion-off` altında durmalıdır. CSS dosyasındaki genel kural `animation: none` uygular; yeni animasyonlar bunu aşmamalı (`!important` ile hareket başlatılmaz).
- Animasyonlar yalnızca `transform` ve `opacity` üzerinden yapılır. Tek istisna kapıdan krokiye geçiş ve kroki belirmesidir; bu kısa, bir kerelik animasyonlarda `filter` (blur, sepia, brightness) de kullanılabilir. İki istisna daha: tavsiye sonucu çerçevesinin `border-radius` nefesi ve iç sayfalardaki duvar kâğıdı deseninin `background-position` ile soldan sağa kayması.

## Admin paneli

`admin/index.php` aynı palet ve yumuşak kâğıt dilini paylaşır. Operasyon hızı için `body.admin-body` üzerinde duvar kâğıdı deseni ve hareketli animasyonlar kapalıdır.

## Görseller

Kafe görselleri `assets/images/cafe/` klasörüne konur; dosya adları `README.txt` içinde listelidir. Dosya yoksa sayfalar el çizimi satır içi SVG yedeğini gösterir, kırık görsel oluşmaz. Dosya varlığı PHP'de `cafe_image()` ile denetlenir. Animasyon yuvaları `cafe_media()` ile doldurulur: `cafe/` ya da `cafe/fareninevi/` altında aynı adlı gif, webp, mp4, webm; `.png` animasyon kapalıyken durağan karedir.

## Dil ve ton

Metinler Türkçe, samimi, editoryal ve sakin bir kitap-kahve evi tonundadır. Marka adı her yerde `Fare'nin Evi` yazılır. Alt slogan: `MOKAPOT KAFE · SAKLI KAHVE EVİ`.

Ana sayfa (`index.php`) tek ekranlık giriş sahnesidir (`entrance.js`, `fareninevi/*.mp4`; kapıdan sonraki krem ışık `fareDoorTransition` bayrağıyla hedef sayfada dağılır); yalnızca bu sayfada üst menü yarı saydamdır (görseli bulandırmasın diye `backdrop-filter` yok), alt bilgi yoktur.

Ürün görselleri `assets/images/cafe/fareninevi/` içindeki sessiz mp4 videolarıdır (durağan ilk kareleri `stills/` altında). Video yalnızca ekrandayken ve animasyon açıkken oynar; `.motion-off` ve azaltılmış hareket tercihinde durağan kare gösterilir.

Giriş videolarının `-hd` kopyaları (1080p, Lanczos + keskinleştirme) `index.php` tarafından öncelikle kullanılır; asıl video değişirse kopyası da yeniden üretilmeli ya da silinmelidir. Kapı ışığı ve tıklama alanı `style.css` içindeki `--door-*` yüzdeleriyle videodaki kapıya hizalıdır.
