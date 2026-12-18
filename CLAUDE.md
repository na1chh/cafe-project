# Fare'nin Evi: tasarım anayasası

Bu dosya projedeki tüm arayüz kodunun uyacağı kalıcı kuralları içerir. Yeni sayfa, bileşen ya da CSS yazarken önce burayı okuyun.

## Proje

Fare'nin Evi, "saklı kahve evi" tonunda bir kafe sitesidir. Saf PHP 8+, PDO (hazır sorgular), jQuery ve satır içi SVG kullanılır. Laravel, Symfony ve Composer kullanılmaz. Çıktılar `e()` (htmlspecialchars) ile kaçışlanır. İş mantığı (30 dk masa tutma, 2 saatte en fazla 2 gelmeme, üç durumlu canlı doluluk, QR check-in, masadan sipariş, mesajlaşma) tasarım değişikliklerinde değiştirilmez.

## Yasaklar

- **Yapay zeka şablonu görünümü yasaktır:** bulanık `box-shadow` gölgeleri, `16px-24px` aşırı yuvarlak yüzen beyaz kartlar, parlak gradyan butonlar.
- **Arayüzde emoji yasaktır** (☕ ✨ 📍 🕒 gibi). Metin içinde de, düğmede de kullanılmaz. İkon gereken yerde `stroke-width="1.6"` ince çizgili satır içi SVG kullanılır (`icon()` yardımcısı).
- Gri düz ayırıcı çizgi yerine, bölüm geçişlerinde dalgalı orman yeşili SVG ayırıcı (`wave()` yardımcısı) kullanılır.

## Renk paleti (CSS değişkenleri)

| Değişken | Değer | Kullanım |
|---|---|---|
| `--cream` | `#F6F1E7` | Kâğıt zemini |
| `--espresso` | `#1F1C18` | Mürekkep: ana metin ve çerçeveler |
| `--terra` | `#B84A39` | Ana aksiyon, italik vurgu, fiyatlar, "Oturuyor" |
| `--sage` | `#234B3A` | Koyu orman yeşili: ikinci vurgu, "Müsait", dalgalı ayırıcılar |
| `--amber` | `#C98A3C` | Kehribar: "Rezerve" ve bekliyor durumu |
| `--paper` | `#FBF8F2` | Kart içi kâğıt tonu |

Canlı durum renkleri her yerde aynıdır: Müsait `#234B3A`, Rezerve `#C98A3C`, Oturuyor `#B84A39`.

## Tipografi

- Başlıklar, marka adı ve menü fiyatları: `'Fraunces', serif` (Türkçe karakterler Google Fonts `latin-ext` ile doğru görünür).
- Gövde, düğme ve etiketler: `'DM Sans', sans-serif`.

## Matbaa ve mürekkep çizgi dili

- Tüm kart ve panellerde `1.5px solid var(--espresso)` çerçeve ve keskin köşe (`border-radius: 3px` ya da `4px`).
- Ana düğme ve hafif eğik (`rotate(-1.2deg)`) damga etiketlerinde sert baskı gölgesi: `box-shadow: 3px 3px 0 var(--espresso)`. `:hover` ve `:active` durumunda düğme gölgesinin içine gömülür: `transform: translate(2px, 2px); box-shadow: 1px 1px 0 var(--espresso)`.
- Müşteri sayfalarında (`body:not(.admin-body)`) `#F6F1E7` zemin üzerinde ince ve sakin (`%15`, `#8C7355`, 120px) kahve çekirdeği ve dört köşeli yıldız duvar kâğıdı deseni bulunur.

İstisna: kroki üzerindeki masa rozetleri (`.tbl--badge`) altındaki masa görünsün diye yarı şeffaftır, 8px köşeli ve hafif yumuşak gölgelidir.

## Hareket kontrolü

- Üst menüdeki "Animasyon: Açık / Kapalı" düğmesi `body` üzerinde `.motion-off` sınıfını açıp kapatır ve tercihi `localStorage` içinde (`pinhan.motion`) saklar.
- Her yeni animasyon `.motion-off` altında durmalıdır. CSS dosyasındaki genel kural `animation: none` uygular; yeni animasyonlar bunu aşmamalı (`!important` ile hareket başlatılmaz).
- Animasyonlar yalnızca `transform` ve `opacity` üzerinden yapılır. Tek istisna kapıdan krokiye geçiş ve kroki belirmesidir; bu kısa, bir kerelik animasyonlarda `filter` (blur, sepia, brightness) de kullanılabilir.

## Admin paneli

`admin/index.php` aynı palet ve mürekkep çerçeve dilini paylaşır. Operasyon hızı için `body.admin-body` üzerinde duvar kâğıdı deseni ve hareketli animasyonlar kapalıdır.

## Görseller

Kafe görselleri `assets/images/cafe/` klasörüne konur; dosya adları `README.txt` içinde listelidir. Dosya yoksa sayfalar el çizimi satır içi SVG yedeğini gösterir, kırık görsel oluşmaz. Dosya varlığı PHP'de `cafe_image()` ile denetlenir.

## Dil ve ton

Metinler Türkçe, samimi, editoryal ve sakin bir kitap-kahve evi tonundadır. Marka adı her yerde `Fare'nin Evi` yazılır. Alt slogan: `MOKAPOT KAFE · SAKLI KAHVE EVİ`.

Ana sayfa (`index.php`) tek ekranlık giriş sahnesidir (`entrance.js`, `fareninevi/*.mp4`; kapıdan sonraki krem ışık `fareDoorTransition` bayrağıyla hedef sayfada dağılır); yalnızca bu sayfada üst menü yarı saydam ve bulanıktır, alt bilgi yoktur.

Ürün görselleri `assets/images/cafe/fareninevi/` içindeki giflerdir (durağan ilk kareleri `stills/` altında). Gif yalnızca ekrandayken ve animasyon açıkken oynar; `.motion-off` ve azaltılmış hareket tercihinde durağan kare gösterilir.
