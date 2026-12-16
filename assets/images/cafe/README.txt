FARENİN EVİ - KAFE GÖRSELLERİ
========================

Aşağıdaki dosyaları bu klasöre bırakmanız yeterli. Dosya yoksa site el çizimi
satır içi SVG yedeğini gösterir; hiçbir sayfada kırık görsel oluşmaz.

  floorplan-2d.jpg        Kroki sayfaları (kroki.php, masa_sec.php). Düz plan görseli.
                          .png / .webp da olur. Oran 1200x750 (8:5) olmalı; 18 masa rozeti
                          bu görselin üzerine yüzde konumuyla (pos_x/1200, pos_y/750) yerleşir.
                          Görsel yoksa SVG kroki çizilir.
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
