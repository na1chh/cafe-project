FARE'NİN EVİ - KAFE GÖRSELLERİ
========================

Aşağıdaki dosyaları bu klasöre bırakmanız yeterli. Dosya yoksa site el çizimi
satır içi SVG yedeğini gösterir; hiçbir sayfada kırık görsel oluşmaz.

  yenikroki.jpeg          Kroki sayfaları (kroki.php, masa_sec.php, yönetim paneli). Moka Pot planı.
                          .png / .jpg / .webp de olur. Masa rozetleri görselin üzerine yüzde
                          konumuyla (pos_x/1200, pos_y/750) yerleşir; görsel değişirse masa
                          konumları da güncellenmelidir. Görsel yoksa SVG kroki çizilir.
  floorplan-3d.jpg        Ana sayfadaki "Mekânımıza Yakından Bak" bölümü (.png / .webp da olur).
  hero-illustration.png   Ana sayfa hero sağ sütunu (.webp / .jpg / .gif de olur). Yoksa el çizimi
                          tezgâh sahnesi ve animasyonları gösterilir.
  logo-stamp.png          Üst menüdeki küçük kare posta pulu logosu (kare, en az 200x200).
                          Yoksa buharlı fincan çizimi kullanılır.
  spot-coffee.png         Menüde kahve kategorilerinin başlığındaki küçük çizim (kare, saydam zemin).
  spot-pastry.png         Menüde "Artizan Tatlılar" başlığındaki küçük çizim (kare, saydam zemin).

Boyut  : Geniş görseller 1600 px, küçük çizimler 400 px yeterli
Ağırlık: Dosya başına mümkünse 300 KB altı
Adlar  : Küçük harf, Türkçe karakter ve boşluk yok

PHP içinde kullanım:  <?= e(cafe_image('dosya-adi-uzantisiz') ?? '') ?>
(includes/auth.php içindeki cafe_image(), dosya varsa adresini, yoksa null döndürür.)

Animasyon yuvaları (gif, webp, mp4, webm, png; bu klasörde ya da fareninevi/ altında):
rezervasyon-hero, giris-animasyon, yer-animasyon, durum-1, durum-2, durum-3,
tavsiye-soru-1, tavsiye-soru-2, tavsiye-soru-3

rezervasyon-hero artık giriş/üye olma sayfasında görünür. Takip aşamaları: durum-1 (siparis-alindi), durum-2 (hazirlaniyor, siparisiniz-hazirlaniyor), durum-3 (hazir).
