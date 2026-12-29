-- =====================================================================
--  FARE'NIN EVI  |  Yerel atelier_cafe_db veritabanının birebir dökümü (2026-12-28 21:18)
--  MySQL 5.7+ / MariaDB 10.3+   •   utf8mb4_turkish_ci
-- ---------------------------------------------------------------------
--  İçe aktarma: önce veritabanını oluşturun (yerelde adı atelier_cafe_db,
--  hostingde panelin verdiği ad), phpMyAdmin'de o veritabanını seçin,
--  sonra İçe Aktar > bu dosya.
--  UYARI: tekrar içe aktarılırsa tablolar silinip bu döküme döner.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `cafe_tables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cafe_tables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_code` varchar(10) NOT NULL,
  `table_name` varchar(80) NOT NULL,
  `zone` enum('Pencere Kenarı','Orta Halka','Salon Köşesi') NOT NULL,
  `capacity` int(11) NOT NULL,
  `has_outlet` tinyint(1) DEFAULT 0,
  `is_quiet` tinyint(1) DEFAULT 0,
  `status` enum('available','reserved','occupied') NOT NULL DEFAULT 'available',
  `pos_x` int(11) NOT NULL,
  `pos_y` int(11) NOT NULL,
  `shape` enum('round','square','booth','bar') DEFAULT 'round',
  `description` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `table_code` (`table_code`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cafe_tables` DISABLE KEYS */;
INSERT INTO `cafe_tables` (`id`, `table_code`, `table_name`, `zone`, `capacity`, `has_outlet`, `is_quiet`, `status`, `pos_x`, `pos_y`, `shape`, `description`) VALUES (1,'P1','Sol Üst Pencere 1','Pencere Kenarı',2,1,1,'available',408,215,'square','Sol üstteki camın dibinde, saksıların arasında iki kişilik masa. Sabah ışığı ilk buraya uğrar.'),(2,'P2','Sol Üst Pencere 2','Pencere Kenarı',2,1,0,'available',464,162,'square','Pencere pervazındaki fesleğenlerin yanı. Prize yakın, kısa bir çalışma molasına uygun.'),(3,'P3','Pencere Barı Sol','Pencere Kenarı',2,0,0,'available',540,136,'square','Üst pencerenin önündeki uzun barda sol taraftaki tabureler. Sokağı karşıdan görür.'),(4,'P4','Pencere Barı Sağ','Pencere Kenarı',2,0,0,'available',659,136,'square','Üst pencerenin önündeki uzun barda sağ taraftaki tabureler. Yan yana uzun uzun konuşmak için.'),(5,'P5','Koltuk Köşesi','Pencere Kenarı',6,1,0,'available',750,222,'square','Mavi kanepe ve iki sarı berjer bir arada; lambader ışığında altı kişiye kadar rahat bir oturma köşesi.'),(7,'P7','Sağ Pencere 1','Pencere Kenarı',2,1,1,'occupied',835,332,'square','Demlik kulpu tarafında, duvara yaslı sakin masa. Hemen yanında priz var.'),(8,'P8','Sağ Pencere 2','Pencere Kenarı',2,1,0,'available',835,421,'square','Pencere pervazındaki küçük saksının yanında, priz yakınında ikili masa.'),(9,'P9','Sağ Alt Pencere 1','Pencere Kenarı',2,1,1,'available',800,539,'square','Girişe yakın camın önünde, yaprakların arasında sessiz bir masa.'),(10,'P10','Sağ Alt Pencere 2','Pencere Kenarı',2,0,1,'available',745,592,'square','Salonun en alt penceresi. Yağmurlu günlerde camı izlemek için.'),(12,'O2','Orta Halka Sol','Orta Halka',2,0,0,'available',449,377,'round','Barın soluna bakan yuvarlak ikili masa. Espresso makinesinin sesi buradan duyulur.'),(13,'O3','Orta Halka Sol Üst','Orta Halka',6,0,0,'available',486,266,'square','Kilimli, altı kişilik geniş masa. Arkadaş buluşmalarının yeri.'),(14,'O4','Orta Halka Üst Sol','Orta Halka',2,0,0,'available',562,206,'round','Üst pencereyle bar arasında yuvarlak ikili masa.'),(15,'O5','Orta Halka Üst Sağ','Orta Halka',2,0,0,'available',641,206,'round','Demleme tezgâhına bakan yuvarlak masa. Fare\'yi izlemek serbest.'),(17,'O7','Orta Halka Sağ','Orta Halka',2,0,0,'occupied',756,377,'round','Barın sağında, pencerelerle tezgâh arasında yuvarlak ikili masa.'),(18,'O8','Orta Halka Sağ Alt','Orta Halka',6,1,0,'available',714,487,'square','Fırın kokusunun ilk ulaştığı altı kişilik masa. Altında priz bulunur.'),(19,'K1','Kütüphane Köşesi','Salon Köşesi',6,1,1,'available',371,378,'booth','Kitap rafları ve iki lambanın arasında, kilim üstünde altı kişilik masa. Evdeki okuma köşeniz gibi.'),(20,'K2','Kırmızı Koltuklar','Salon Köşesi',6,1,1,'reserved',450,551,'booth','Alt pencerenin yanında geniş kırmızı kanepe, iki berjer ve sehpa. Altı kişiye kadar rahat sığar, uzun oturmalar için.');
/*!40000 ALTER TABLE `cafe_tables` ENABLE KEYS */;
DROP TABLE IF EXISTS `menu_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` enum('İmza & Klasik Kahveler','Demleme & Soğuk Kahve','Sıcak & Bitkisel Seçkiler','Fırından Tatlılar & Eşlikçiler') NOT NULL,
  `name` varchar(100) NOT NULL,
  `origin_or_tag` varchar(100) NOT NULL,
  `tasting_notes` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `pairing_tip` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `roast_intensity` enum('soft','balanced','strong','none') DEFAULT 'balanced',
  `temp_type` enum('hot','cold','none') DEFAULT 'hot',
  `is_barista_pick` tinyint(1) DEFAULT 0,
  `is_available` tinyint(1) DEFAULT 1,
  `options` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `menu_items` DISABLE KEYS */;
INSERT INTO `menu_items` (`id`, `category`, `name`, `origin_or_tag`, `tasting_notes`, `description`, `pairing_tip`, `price`, `roast_intensity`, `temp_type`, `is_barista_pick`, `is_available`, `options`) VALUES (1,'İmza & Klasik Kahveler','Fare\'nin Evi Flat White','Brezilya Cerrado & Etiyopya Sidamo harmanı','Kavrulmuş fındık, sütlü çikolata, kırmızı elma','Kapıyı açtığımız ilk gün tahtaya yazdığımız kahve. Çift ristretto, ince dokulu süt ve ağızda yavaşça açılan fındık tadı. Sütü 58 derecede bırakıyoruz; şekeri kendiliğinden ortaya çıkıyor.','Antep Fıstıklı Kruvasan ile: tereyağı, fındık notasını uzatır.',155.00,'balanced','hot',1,1,NULL),(2,'İmza & Klasik Kahveler','Tonka Latte','Brezilya Cerrado, tonka çekirdekli ev şurubu','Vanilya, badem, sıcak karamel','Tonka çekirdeğini rendeleyip şeker kamışıyla iki saat kısık ateşte demliyoruz. Ortaya vanilyayı andıran ama ondan daha derin bir koku çıkıyor. Yumuşak içimi sevenlerin kahvesi.','Deniz Tuzlu Kurabiye ile: tuz, şurubun tatlılığını dengeler.',170.00,'soft','hot',0,1,NULL),(3,'İmza & Klasik Kahveler','Kakuleli Cortado','Guatemala Huehuetenango','Bitter kakao, kakule, yanık şeker','Eşit ölçüde espresso ve ılık süt, üzerine havanda o an dövülmüş kakule. Güneydoğu\'nun mırra sofralarından aklımızda kalan bir koku, küçük bir bardağa sığdı.','Espresso Tiramisu ile: kakao kakaoyu tanır.',145.00,'strong','hot',1,1,NULL),(4,'İmza & Klasik Kahveler','Pencere Önü Americano','Brezilya & Kolombiya harmanı · Sıcak veya Buzlu','Kavrulmuş badem, bitter çikolata, temiz bitiş','Çift shot taze espresso ve yumuşak içimli su. Acele etmeden pencere kenarında yudumlamak için dengeli, berrak ve her saate yakışan bir klasik.','Fare\'nin Tarçınlı & Cevizli Kurabiyesi ile: tarçın, kavrum notasını tamamlar.',130.00,'balanced','hot',0,1,NULL),(5,'Demleme & Soğuk Kahve','V60 Etiyopya Yirgacheffe','Etiyopya Yirgacheffe, 2.050 m, yıkanmış','Yasemin, bergamot, beyaz şeftali','Çiçek kokusunu fincana taşıyan bir çekirdek. 15 gram kahve, 250 gram su ve 2 dakika 45 saniye. Soğudukça şeftali öne çıkar; bu yüzden son yudumu saklayın.','San Sebastian Cheesecake ile: ferah asit, kremayı hafifletir.',175.00,'soft','hot',1,1,NULL),(6,'Demleme & Soğuk Kahve','AeroPress Sumatra Mandheling','Endonezya Sumatra, ıslak soyma','Sedir, siyah çikolata, baharat','Toprağı, yağmuru ve ormanı andıran, düşük asitli bir kahve. Kısa sürede basınçla demliyoruz; gövdesi neredeyse espresso kadar yoğun, bitişi uzun ve sakin.','Deniz Tuzlu Kurabiye ile: bitter çikolata, sedir notasını çağırır.',180.00,'strong','hot',0,1,NULL),(7,'Demleme & Soğuk Kahve','18 Saat Cold Brew','Brezilya & Sumatra harmanı, soğuk demleme','Kakao, pekmez, ceviz','Akşam kapanışta demlenmeye bırakıyor, ertesi öğlen süzüyoruz. Isı görmediği için acılaşmıyor; geriye koyu, yuvarlak ve neredeyse şeker eklenmiş gibi bir tat kalıyor.','Espresso Tiramisu ile: aynı kakaonun iki hâli.',165.00,'strong','cold',1,1,NULL),(8,'Sıcak & Bitkisel Seçkiler','Seremoni Matcha Latte','Japonya Uji, seremoni sınıfı · Sıcak veya Buzlu','Taze yeşil yaprak, kremamsı süt, hafif tatlılık','Bambu çırpıcıyla sıcak suda açılan parlak yeşil matcha, ipeksi sütle buluşuyor. Kahveye sakin bir mola vermek isteyenlerin gözdesi.','Bahçe Çilekli Pasta ile: çilek ve matcha dengesi çok ferah.',175.00,'none','hot',1,1,NULL),(9,'Sıcak & Bitkisel Seçkiler','Kadife Belçika Sıcak Çikolata','%70 Belçika bitter çikolata, sıcak süt','Yoğun kakao, sıcak vanilya, ince tarçın','Toz karışım değil, gerçek kuvertür çikolatayı sıcak sütle ağır ağır eritiyoruz. Yağmurlu günlerde elleri ısıtan yoğun ve kadifemsi bir kupa.','Bal & Meyveli Bulut Pankek ile: tatlı bir kış molası.',160.00,'none','hot',0,1,NULL),(10,'Sıcak & Bitkisel Seçkiler','Bahçeden Bitki Çayı','Seçenekler: Papatya & Melisa · Ihlamur & Tarçın · Adaçayı & Kuru Limon · Hibiskus & Kuşburnu','Çiçeksi, dingindirici, doğal aroma','Mevsiminde kurutulmuş bütün yaprak ve çiçeklerden, cam demlikte taze demlenir. Sipariş verirken dilediğiniz karışımı seçebilirsiniz.','Fırından Mevsim Tartı ile: hafif ve huzurlu bir eşlikçi.',115.00,'none','hot',0,1,'Papatya & Melisa|Ihlamur & Tarçın|Adaçayı & Kuru Limon|Hibiskus & Kuşburnu'),(11,'Fırından Tatlılar & Eşlikçiler','San Sebastian Cheesecake','Her sabah fırından, günlük','Yanık karamel, krema, vanilya','Üstü bilerek yanık, ortası bilerek akışkan. 240 derecede 26 dakika, sonra dört saat sabır. Öğleden sonraya çoğu zaman kalmıyor.','V60 Etiyopya Yirgacheffe ile: çiçeksi asit, kremayı dengeler.',220.00,'none','none',1,1,NULL),(12,'Fırından Tatlılar & Eşlikçiler','Antep Fıstıklı Kruvasan','72 saat dinlenen hamur','Antep fıstığı, tereyağı, deniz tuzu','Üç gün dinlenen hamur, yirmi yedi kat. İçine şekerini kısık tuttuğumuz fıstık kreması sıkıyoruz. Kırıntısı bol; çatal istemek ayıp değil.','Fare\'nin Evi Flat White ile: fındık ve fıstık aynı dili konuşur.',205.00,'none','none',0,1,NULL),(13,'Fırından Tatlılar & Eşlikçiler','Espresso Tiramisu','Doppio ile ıslatılmış kedidili','Mascarpone, ham kakao, espresso','Likör kullanmıyoruz; bütün işi taze çekilmiş doppio görüyor. Kakaoyu servisten hemen önce eliyoruz ki nemlenmesin.','Kakuleli Cortado ile: baharat, mascarponeyi uyandırır.',215.00,'none','none',1,1,NULL),(14,'Fırından Tatlılar & Eşlikçiler','Bahçe Çilekli Pasta','Günlük pandispanya, taze mevsim çileği','Taze çilek, hafif vanilya kreması, yumuşak kek','Şekerini hafif tuttuğumuz bulut gibi pandispanya katları arasında taze çilek dilimleri ve ev yapımı pastacı kreması.','Seremoni Matcha Latte ile: taze meyve notalarını öne çıkarır.',210.00,'none','none',1,1,NULL),(15,'Fırından Tatlılar & Eşlikçiler','Fırından Mevsim Tartı','Seçenekler: Ekşi Vişneli · Taze Çilekli · Tarçınlı Elmalı','Tereyağlı kıtır hamur, mevsim meyvesi','İncecik tereyağlı tart tabanı ve fırında karamelize olmuş meyve dolgusu. Sipariş verirken vişneli, çilekli veya tarçınlı elmalı seçeneklerinden birini seçebilirsiniz.','Bahçeden Bitki Çayı ile: meyve ve bitki uyumu.',195.00,'none','none',0,1,'Ekşi Vişneli|Taze Çilekli|Tarçınlı Elmalı'),(16,'Fırından Tatlılar & Eşlikçiler','Bal & Meyveli Bulut Pankek','Siparişe özel taze döküm · 3 katlı','Çiçek balı, tereyağı, taze çilek ve yaban mersini','Sipariş geldiği an tavada pişen üç katlı puf pankekler; üzerinde eriyen tereyağı, doğal çiçek balı ve taze meyvelerle gelir.','Fare\'nin Evi Flat White ile: keyifli bir hafta sonu klasiği.',225.00,'none','none',0,1,NULL),(17,'Fırından Tatlılar & Eşlikçiler','Deniz Tuzlu Kurabiye','%70 bitter çikolata, Ayvalık tuzu','Bitter çikolata, yanık tereyağı, deniz tuzu','Tereyağını fındık kokusu çıkana kadar yakıyor, hamuru bir gece dinlendiriyoruz. Kenarı çıtır, ortası yumuşak, üstü belli belirsiz tuzlu.','AeroPress Sumatra Mandheling ile: gövdeli kahve ister.',95.00,'none','none',0,1,NULL),(18,'Fırından Tatlılar & Eşlikçiler','Fare\'nin Tarçınlı & Cevizli Kurabiyesi','Kavrulmuş ceviz, Seylan tarçını','Esmer şeker, tarçın, çıtır ceviz','Fırından çıktığı an bütün kafeyi saran o sıcak tarçın kokusunun sebebi. İçi yumuşak, cevizleri iri doğranmış ev yapımı kurabiye.','Pencere Önü Americano ile: sade kahveye sıcak baharat eşliği.',90.00,'none','none',0,1,NULL);
/*!40000 ALTER TABLE `menu_items` ENABLE KEYS */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `sender_role` enum('customer','admin') NOT NULL,
  `subject` varchar(120) NOT NULL,
  `message_text` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_msg_user` (`user_id`,`id`),
  CONSTRAINT `fk_msg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` (`id`, `user_id`, `sender_role`, `subject`, `message_text`, `is_read`, `created_at`) VALUES (1,2,'customer','Yulaf sütü','Merhaba, flat white\'ı yulaf sütüyle hazırlıyor musunuz? Bir de evde demlemek için çekirdek satın alabiliyor muyum?',1,'2026-12-27 16:04:00'),(2,2,'admin','Yulaf sütü','Merhaba Zeynep, elbette; sipariş notuna yazmanız yeterli, fark almıyoruz. Çekirdekler 250 gramlık paketlerde tezgâhta. Salı ve cuma kavuruyoruz, o günler en tazesi.',1,'2026-12-27 17:04:00'),(3,2,'customer','Yulaf sütü','Çok teşekkürler! Cuma uğradığımda Yirgacheffe ayırabilir misiniz?',0,'2026-12-28 17:24:00');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
DROP TABLE IF EXISTS `reservation_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `variant` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_ro_res` (`reservation_id`),
  KEY `fk_ro_item` (`menu_item_id`),
  CONSTRAINT `fk_ro_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ro_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `reservation_orders` DISABLE KEYS */;
INSERT INTO `reservation_orders` (`id`, `reservation_id`, `menu_item_id`, `quantity`, `unit_price`, `variant`) VALUES (1,1,5,1,175.00,NULL),(2,4,7,1,165.00,NULL),(3,4,17,2,95.00,NULL),(4,5,2,1,170.00,NULL),(5,5,16,1,225.00,NULL);
/*!40000 ALTER TABLE `reservation_orders` ENABLE KEYS */;
DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `table_id` int(11) NOT NULL,
  `guest_count` int(11) NOT NULL,
  `hold_minutes` tinyint(3) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `seated_at` datetime DEFAULT NULL,
  `status` enum('reserved','seated','completed','cancelled','expired') NOT NULL DEFAULT 'reserved',
  `is_late_cancel` tinyint(1) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_res_table` (`table_id`,`status`),
  KEY `idx_res_expiry` (`status`,`expires_at`),
  KEY `idx_res_user` (`user_id`,`status`,`created_at`),
  CONSTRAINT `fk_res_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `reservations` DISABLE KEYS */;
INSERT INTO `reservations` (`id`, `user_id`, `table_id`, `guest_count`, `hold_minutes`, `expires_at`, `seated_at`, `status`, `is_late_cancel`, `note`, `created_at`) VALUES (1,2,5,2,20,'2026-12-22 21:24:00','2026-12-22 21:16:00','completed',0,NULL,'2026-12-22 18:04:00'),(2,3,13,3,30,'2026-12-25 21:34:00',NULL,'expired',0,NULL,'2026-12-25 18:04:00'),(3,2,7,2,15,'2026-12-28 21:01:00','2026-12-28 20:57:00','seated',0,'Bilgisayarla çalışacağız, prize yakın olalım.','2026-12-28 17:46:00'),(4,3,3,2,30,'2026-12-28 21:29:00',NULL,'cancelled',0,'Yanımda bir arkadaşım olacak.','2026-12-28 17:59:00'),(5,3,20,2,20,'2026-12-28 21:28:12',NULL,'reserved',0,NULL,'2026-12-28 18:08:12');
/*!40000 ALTER TABLE `reservations` ENABLE KEYS */;
DROP TABLE IF EXISTS `table_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `table_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `variant` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_toi_order` (`table_order_id`),
  KEY `fk_toi_item` (`menu_item_id`),
  CONSTRAINT `fk_toi_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_toi_order` FOREIGN KEY (`table_order_id`) REFERENCES `table_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=275 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `table_order_items` DISABLE KEYS */;
INSERT INTO `table_order_items` (`id`, `table_order_id`, `menu_item_id`, `quantity`, `unit_price`, `variant`) VALUES (1,1,5,1,175.00,NULL),(2,1,11,1,220.00,NULL),(3,2,3,2,145.00,NULL),(4,2,13,1,215.00,NULL),(5,3,1,1,155.00,NULL),(6,3,12,1,205.00,NULL),(7,4,1,2,155.00,NULL),(8,4,11,1,220.00,NULL),(9,5,5,1,175.00,NULL),(10,5,11,1,220.00,NULL),(11,6,1,1,155.00,NULL),(12,6,7,1,165.00,NULL),(13,6,17,1,95.00,NULL),(14,7,3,2,145.00,NULL),(15,7,13,1,215.00,NULL),(16,8,1,3,155.00,NULL),(17,8,11,2,220.00,NULL),(18,9,7,2,165.00,NULL),(19,9,12,1,205.00,NULL),(20,10,18,1,90.00,NULL),(21,10,2,1,170.00,NULL),(22,10,16,1,225.00,NULL),(23,11,8,1,175.00,NULL),(24,12,3,1,145.00,NULL),(25,12,15,2,195.00,NULL),(26,13,5,1,175.00,NULL),(27,13,15,2,195.00,NULL),(28,13,3,1,145.00,NULL),(29,14,15,2,195.00,NULL),(30,15,6,1,180.00,NULL),(31,16,10,2,115.00,NULL),(32,17,2,1,170.00,NULL),(33,18,5,1,175.00,NULL),(34,19,14,1,210.00,NULL),(35,20,4,1,130.00,NULL),(36,20,12,1,205.00,NULL),(37,20,11,2,220.00,NULL),(38,21,8,1,175.00,NULL),(39,21,16,1,225.00,NULL),(40,21,6,1,180.00,NULL),(41,22,6,2,180.00,NULL),(42,22,14,1,210.00,NULL),(43,22,15,1,195.00,NULL),(44,23,4,1,130.00,NULL),(45,24,18,1,90.00,NULL),(46,24,10,1,115.00,NULL),(47,24,7,2,165.00,NULL),(48,25,1,1,155.00,NULL),(49,25,9,1,160.00,NULL),(50,26,17,1,95.00,NULL),(51,26,8,1,175.00,NULL),(52,26,11,1,220.00,NULL),(53,27,14,1,210.00,NULL),(54,28,18,1,90.00,NULL),(55,28,8,2,175.00,NULL),(56,29,9,2,160.00,NULL),(57,29,12,1,205.00,NULL),(58,30,7,1,165.00,NULL),(59,30,8,1,175.00,NULL),(60,31,2,1,170.00,NULL),(61,31,4,1,130.00,NULL),(62,32,18,1,90.00,NULL),(63,32,6,1,180.00,NULL),(64,33,9,1,160.00,NULL),(65,33,4,1,130.00,NULL),(66,34,13,2,215.00,NULL),(67,35,4,1,130.00,NULL),(68,35,13,1,215.00,NULL),(69,35,3,2,145.00,NULL),(70,36,14,2,210.00,NULL),(71,36,15,1,195.00,NULL),(72,37,2,1,170.00,NULL),(73,38,8,1,175.00,NULL),(74,38,4,2,130.00,NULL),(75,38,1,1,155.00,NULL),(76,39,14,1,210.00,NULL),(77,40,11,1,220.00,NULL),(78,41,6,2,180.00,NULL),(79,42,12,1,205.00,NULL),(80,43,8,2,175.00,NULL),(81,43,1,1,155.00,NULL),(82,43,10,1,115.00,NULL),(83,44,4,1,130.00,NULL),(84,44,11,1,220.00,NULL),(85,44,15,1,195.00,NULL),(86,45,1,1,155.00,NULL),(87,45,12,2,205.00,NULL),(88,46,1,2,155.00,NULL),(89,46,8,1,175.00,NULL),(90,47,2,1,170.00,NULL),(91,48,7,1,165.00,NULL),(92,48,17,2,95.00,NULL),(93,49,3,1,145.00,NULL),(94,49,10,2,115.00,NULL),(95,49,18,2,90.00,NULL),(96,50,6,1,180.00,NULL),(97,50,1,1,155.00,NULL),(98,51,11,1,220.00,NULL),(99,51,17,1,95.00,NULL),(100,52,18,1,90.00,NULL),(101,52,3,1,145.00,NULL),(102,53,16,1,225.00,NULL),(103,53,9,1,160.00,NULL),(104,54,17,1,95.00,NULL),(105,55,8,1,175.00,NULL),(106,55,6,2,180.00,NULL),(107,56,13,1,215.00,NULL),(108,56,9,1,160.00,NULL),(109,57,2,1,170.00,NULL),(110,57,5,1,175.00,NULL),(111,58,6,1,180.00,NULL),(112,58,7,1,165.00,NULL),(113,58,14,1,210.00,NULL),(114,59,11,1,220.00,NULL),(115,59,1,1,155.00,NULL),(116,60,5,1,175.00,NULL),(117,61,4,1,130.00,NULL),(118,61,14,1,210.00,NULL),(119,61,3,1,145.00,NULL),(120,62,14,2,210.00,NULL),(121,62,4,1,130.00,NULL),(122,63,16,1,225.00,NULL),(123,64,5,1,175.00,NULL),(124,64,2,1,170.00,NULL),(125,65,13,1,215.00,NULL),(126,65,12,2,205.00,NULL),(127,65,5,1,175.00,NULL),(128,66,10,1,115.00,NULL),(129,66,13,1,215.00,NULL),(130,67,8,2,175.00,NULL),(131,67,13,2,215.00,NULL),(132,68,11,1,220.00,NULL),(133,69,15,2,195.00,NULL),(134,69,10,1,115.00,NULL),(135,69,6,1,180.00,NULL),(136,70,2,1,170.00,NULL),(137,71,6,1,180.00,NULL),(138,71,2,1,170.00,NULL),(139,72,14,1,210.00,NULL),(140,72,2,2,170.00,NULL),(141,73,10,1,115.00,NULL),(142,73,16,1,225.00,NULL),(143,74,3,1,145.00,NULL),(144,74,7,1,165.00,NULL),(145,74,2,1,170.00,NULL),(146,75,3,1,145.00,NULL),(147,76,1,1,155.00,NULL),(148,76,16,1,225.00,NULL),(149,77,6,1,180.00,NULL),(150,78,18,1,90.00,NULL),(151,79,18,1,90.00,NULL),(152,79,10,1,115.00,NULL),(153,79,12,1,205.00,NULL),(154,80,2,1,170.00,NULL),(155,80,7,1,165.00,NULL),(156,81,16,1,225.00,NULL),(157,81,5,1,175.00,NULL),(158,82,16,2,225.00,NULL),(159,82,11,1,220.00,NULL),(160,83,11,1,220.00,NULL),(161,83,8,1,175.00,NULL),(162,84,18,1,90.00,NULL),(163,84,16,1,225.00,NULL),(164,85,5,1,175.00,NULL),(165,85,10,1,115.00,NULL),(166,85,13,2,215.00,NULL);
/*!40000 ALTER TABLE `table_order_items` ENABLE KEYS */;
DROP TABLE IF EXISTS `table_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `table_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `order_note` varchar(255) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('received','preparing','served','closed') DEFAULT 'received',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reservation_id` int(11) DEFAULT NULL,
  `bill_requested_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_to_reservation` (`reservation_id`),
  KEY `idx_to_table` (`table_id`,`status`),
  KEY `idx_to_user` (`user_id`),
  CONSTRAINT `fk_to_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_to_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `table_orders` DISABLE KEYS */;
INSERT INTO `table_orders` (`id`, `table_id`, `user_id`, `customer_name`, `order_note`, `total_amount`, `status`, `created_at`, `reservation_id`, `bill_requested_at`) VALUES (1,5,2,'Zeynep Aksoy',NULL,395.00,'closed','2026-12-22 18:04:00',NULL,NULL),(2,17,NULL,'Elif','Cortado\'lardan biri yulaf sütü ile olsun.',505.00,'preparing','2026-12-28 17:55:00',NULL,NULL),(3,7,2,'Zeynep Aksoy','Flat white şekersiz, kruvasan hafif ısıtılmış.',360.00,'received','2026-12-28 18:02:00',NULL,NULL),(4,5,NULL,'Mert',NULL,530.00,'closed','2026-12-28 17:36:00',NULL,NULL),(5,12,NULL,'Selin',NULL,395.00,'closed','2026-12-28 17:43:00',NULL,NULL),(6,9,2,'Zeynep Aksoy',NULL,415.00,'closed','2026-12-28 17:50:00',NULL,NULL),(7,1,NULL,'Can',NULL,505.00,'closed','2026-12-27 18:04:00',NULL,NULL),(8,15,NULL,'Deniz',NULL,905.00,'closed','2026-12-26 18:04:00',NULL,NULL),(9,10,NULL,'Ayşe',NULL,535.00,'closed','2026-12-25 18:04:00',NULL,NULL),(10,5,NULL,'Demo Misafir','[DEMO-KAZANC #1]',485.00,'closed','2026-12-28 06:09:00',NULL,NULL),(11,19,NULL,'Demo Misafir','[DEMO-KAZANC #2]',175.00,'closed','2026-12-28 07:21:00',NULL,NULL),(12,7,NULL,'Demo Misafir','[DEMO-KAZANC #3]',535.00,'closed','2026-12-28 08:07:00',NULL,NULL),(13,8,NULL,'Demo Misafir','[DEMO-KAZANC #4]',710.00,'closed','2026-12-28 09:54:00',NULL,NULL),(14,3,NULL,'Demo Misafir','[DEMO-KAZANC #5]',390.00,'closed','2026-12-28 10:08:00',NULL,NULL),(15,5,NULL,'Demo Misafir','[DEMO-KAZANC #6]',180.00,'closed','2026-12-28 11:33:00',NULL,NULL),(16,12,NULL,'Demo Misafir','[DEMO-KAZANC #7]',230.00,'closed','2026-12-28 12:51:00',NULL,NULL),(17,13,NULL,'Demo Misafir','[DEMO-KAZANC #8]',170.00,'closed','2026-12-28 13:58:00',NULL,NULL),(18,17,NULL,'Demo Misafir','[DEMO-KAZANC #9]',175.00,'closed','2026-12-28 14:47:00',NULL,NULL),(19,18,NULL,'Demo Misafir','[DEMO-KAZANC #10]',210.00,'closed','2026-12-28 15:15:00',NULL,NULL),(20,15,NULL,'Demo Misafir','[DEMO-KAZANC #11]',775.00,'closed','2026-12-27 09:39:00',NULL,NULL),(21,4,NULL,'Demo Misafir','[DEMO-KAZANC #12]',580.00,'closed','2026-12-27 11:48:00',NULL,NULL),(22,4,NULL,'Demo Misafir','[DEMO-KAZANC #13]',765.00,'closed','2026-12-27 14:56:00',NULL,NULL),(23,20,NULL,'Demo Misafir','[DEMO-KAZANC #14]',130.00,'closed','2026-12-26 08:21:00',NULL,NULL),(24,5,NULL,'Demo Misafir','[DEMO-KAZANC #15]',535.00,'closed','2026-12-26 11:19:00',NULL,NULL),(25,9,NULL,'Demo Misafir','[DEMO-KAZANC #16]',315.00,'closed','2026-12-26 17:18:00',NULL,NULL),(26,13,NULL,'Demo Misafir','[DEMO-KAZANC #17]',490.00,'closed','2026-12-25 14:42:00',NULL,NULL),(27,17,NULL,'Demo Misafir','[DEMO-KAZANC #18]',210.00,'closed','2026-12-25 18:02:00',NULL,NULL),(28,9,NULL,'Demo Misafir','[DEMO-KAZANC #19]',440.00,'closed','2026-12-24 08:31:00',NULL,NULL),(29,5,NULL,'Demo Misafir','[DEMO-KAZANC #20]',525.00,'closed','2026-12-24 14:16:00',NULL,NULL),(30,9,NULL,'Demo Misafir','[DEMO-KAZANC #21]',340.00,'closed','2026-12-24 18:41:00',NULL,NULL),(31,4,NULL,'Demo Misafir','[DEMO-KAZANC #22]',300.00,'closed','2026-12-23 10:17:00',NULL,NULL),(32,9,NULL,'Demo Misafir','[DEMO-KAZANC #23]',270.00,'closed','2026-12-23 13:53:00',NULL,NULL),(33,8,NULL,'Demo Misafir','[DEMO-KAZANC #24]',290.00,'closed','2026-12-23 10:20:00',NULL,NULL),(34,3,NULL,'Demo Misafir','[DEMO-KAZANC #25]',430.00,'closed','2026-12-22 09:07:00',NULL,NULL),(35,3,NULL,'Demo Misafir','[DEMO-KAZANC #26]',635.00,'closed','2026-12-22 08:44:00',NULL,NULL),(36,18,NULL,'Demo Misafir','[DEMO-KAZANC #27]',615.00,'closed','2026-12-22 07:32:00',NULL,NULL),(37,4,NULL,'Demo Misafir','[DEMO-KAZANC #28]',170.00,'closed','2026-12-22 11:38:00',NULL,NULL),(38,2,NULL,'Demo Misafir','[DEMO-KAZANC #29]',590.00,'closed','2026-12-21 07:22:00',NULL,NULL),(39,8,NULL,'Demo Misafir','[DEMO-KAZANC #30]',210.00,'closed','2026-12-20 15:41:00',NULL,NULL),(40,4,NULL,'Demo Misafir','[DEMO-KAZANC #31]',220.00,'closed','2026-12-19 07:30:00',NULL,NULL),(41,15,NULL,'Demo Misafir','[DEMO-KAZANC #32]',360.00,'closed','2026-12-18 07:37:00',NULL,NULL),(42,2,NULL,'Demo Misafir','[DEMO-KAZANC #33]',205.00,'closed','2026-12-17 16:02:00',NULL,NULL),(43,13,NULL,'Demo Misafir','[DEMO-KAZANC #34]',620.00,'closed','2026-12-16 15:47:00',NULL,NULL),(44,17,NULL,'Demo Misafir','[DEMO-KAZANC #35]',545.00,'closed','2026-12-15 18:02:00',NULL,NULL),(45,5,NULL,'Demo Misafir','[DEMO-KAZANC #36]',565.00,'closed','2026-12-14 08:12:00',NULL,NULL),(46,5,NULL,'Demo Misafir','[DEMO-KAZANC #37]',485.00,'closed','2026-12-13 10:58:00',NULL,NULL),(47,3,NULL,'Demo Misafir','[DEMO-KAZANC #38]',170.00,'closed','2026-12-12 06:06:00',NULL,NULL),(48,15,NULL,'Demo Misafir','[DEMO-KAZANC #39]',355.00,'closed','2026-12-11 11:31:00',NULL,NULL),(49,8,NULL,'Demo Misafir','[DEMO-KAZANC #40]',555.00,'closed','2026-12-10 12:21:00',NULL,NULL),(50,14,NULL,'Demo Misafir','[DEMO-KAZANC #41]',335.00,'closed','2026-12-09 14:59:00',NULL,NULL),(51,15,NULL,'Demo Misafir','[DEMO-KAZANC #42]',315.00,'closed','2026-12-08 09:14:00',NULL,NULL),(52,15,NULL,'Demo Misafir','[DEMO-KAZANC #43]',235.00,'closed','2026-12-07 17:45:00',NULL,NULL),(53,3,NULL,'Demo Misafir','[DEMO-KAZANC #44]',385.00,'closed','2026-12-06 12:54:00',NULL,NULL),(54,9,NULL,'Demo Misafir','[DEMO-KAZANC #45]',95.00,'closed','2026-12-05 08:00:00',NULL,NULL),(55,13,NULL,'Demo Misafir','[DEMO-KAZANC #46]',535.00,'closed','2026-12-04 09:21:00',NULL,NULL),(56,17,NULL,'Demo Misafir','[DEMO-KAZANC #47]',375.00,'closed','2026-12-03 16:34:00',NULL,NULL),(57,18,NULL,'Demo Misafir','[DEMO-KAZANC #48]',345.00,'closed','2026-12-02 07:36:00',NULL,NULL),(58,17,NULL,'Demo Misafir','[DEMO-KAZANC #49]',555.00,'closed','2026-12-01 18:20:00',NULL,NULL),(59,15,NULL,'Demo Misafir','[DEMO-KAZANC #50]',375.00,'closed','2026-11-30 13:20:00',NULL,NULL),(60,12,NULL,'Demo Misafir','[DEMO-KAZANC #51]',175.00,'closed','2026-11-29 07:33:00',NULL,NULL),(61,18,NULL,'Demo Misafir','[DEMO-KAZANC #52]',485.00,'closed','2026-11-29 11:34:00',NULL,NULL),(62,18,NULL,'Demo Misafir','[DEMO-KAZANC #53]',550.00,'closed','2026-11-23 15:03:00',NULL,NULL),(63,5,NULL,'Demo Misafir','[DEMO-KAZANC #54]',225.00,'closed','2026-11-10 17:40:00',NULL,NULL),(64,8,NULL,'Demo Misafir','[DEMO-KAZANC #55]',345.00,'closed','2026-10-27 06:26:00',NULL,NULL),(65,12,NULL,'Demo Misafir','[DEMO-KAZANC #56]',800.00,'closed','2026-10-14 07:06:00',NULL,NULL),(66,14,NULL,'Demo Misafir','[DEMO-KAZANC #57]',330.00,'closed','2026-09-29 09:44:00',NULL,NULL),(67,10,NULL,'Demo Misafir','[DEMO-KAZANC #58]',780.00,'closed','2026-09-15 11:38:00',NULL,NULL),(68,3,NULL,'Demo Misafir','[DEMO-KAZANC #59]',220.00,'closed','2026-09-01 17:45:00',NULL,NULL),(69,20,NULL,'Demo Misafir','[DEMO-KAZANC #60]',685.00,'closed','2026-08-17 18:04:00',NULL,NULL),(70,18,NULL,'Demo Misafir','[DEMO-KAZANC #61]',170.00,'closed','2026-08-03 12:33:00',NULL,NULL),(71,20,NULL,'Demo Misafir','[DEMO-KAZANC #62]',350.00,'closed','2026-07-21 18:42:00',NULL,NULL),(72,1,NULL,'Demo Misafir','[DEMO-KAZANC #63]',550.00,'closed','2026-07-05 15:19:00',NULL,NULL),(73,17,NULL,'Demo Misafir','[DEMO-KAZANC #64]',340.00,'closed','2026-06-21 07:47:00',NULL,NULL),(74,7,NULL,'Demo Misafir','[DEMO-KAZANC #65]',480.00,'closed','2026-06-06 11:45:00',NULL,NULL),(75,4,NULL,'Demo Misafir','[DEMO-KAZANC #66]',145.00,'closed','2026-05-23 18:25:00',NULL,NULL),(76,2,NULL,'Demo Misafir','[DEMO-KAZANC #67]',380.00,'closed','2026-05-09 19:28:00',NULL,NULL),(77,9,NULL,'Demo Misafir','[DEMO-KAZANC #68]',180.00,'closed','2026-04-24 12:18:00',NULL,NULL),(78,18,NULL,'Demo Misafir','[DEMO-KAZANC #69]',90.00,'closed','2026-04-10 19:06:00',NULL,NULL),(79,8,NULL,'Demo Misafir','[DEMO-KAZANC #70]',410.00,'closed','2026-03-27 07:10:00',NULL,NULL),(80,7,NULL,'Demo Misafir','[DEMO-KAZANC #71]',335.00,'closed','2026-03-13 18:39:00',NULL,NULL),(81,18,NULL,'Demo Misafir','[DEMO-KAZANC #72]',400.00,'closed','2026-02-27 12:52:00',NULL,NULL),(82,17,NULL,'Demo Misafir','[DEMO-KAZANC #73]',670.00,'closed','2026-02-13 14:22:00',NULL,NULL),(83,7,NULL,'Demo Misafir','[DEMO-KAZANC #74]',395.00,'closed','2026-01-30 17:05:00',NULL,NULL),(84,13,NULL,'Demo Misafir','[DEMO-KAZANC #75]',315.00,'closed','2026-01-22 17:20:00',NULL,NULL),(85,13,NULL,'Demo Misafir','[DEMO-KAZANC #76]',720.00,'closed','2026-01-12 12:41:00',NULL,NULL);
/*!40000 ALTER TABLE `table_orders` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `stamps` int(11) DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `stamps`, `created_at`) VALUES (1,'Fare\'nin Evi Yönetim','admin@fareninevi.com','0500 000 00 01','$2y$10$DtcVq63IbcB2p5l0yoisGuPG8Pty5ICSe8QDfeIY9NKn.S5G/20xy','admin',0,'2026-12-28 18:04:00'),(2,'Zeynep Aksoy','zeynep@fareninevi.com','0500 000 00 02','$2y$10$trYG4FpSndVC17rgbFq//OAMwI3pdi1V3ExsSc7/BbtKXnmKjiTS6','customer',6,'2026-12-28 18:04:00'),(3,'Kaan Demir','kaan@fareninevi.com','0500 000 00 03','$2y$10$zvMYFK00Qrmy4a36zcxEOeQLv0VKfWIeqHkh6sdFydXG5DzDInySm','customer',2,'2026-12-28 18:04:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

SET FOREIGN_KEY_CHECKS = 1;
