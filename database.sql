-- =====================================================================
--  FARE'NIN EVI  |  Veritabanı şeması ve örnek veriler
--  MySQL 5.7+ / MariaDB 10.3+   •   utf8mb4_turkish_ci
-- ---------------------------------------------------------------------
--  XAMPP        : phpMyAdmin > İçe Aktar > bu dosyayı seçin > Git
--  Canlı hosting: Veritabanını hosting panelinden oluşturun, phpMyAdmin'de
--                 o veritabanını seçin ve aşağıdaki CREATE DATABASE ile USE
--                 satırlarının başına "-- " koyup dosyayı içe aktarın.
--  UYARI        : Dosya tekrar içe aktarılırsa tablolar sıfırlanır.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';

CREATE DATABASE IF NOT EXISTS `atelier_cafe_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE `atelier_cafe_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `reservation_orders`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `table_order_items`;
DROP TABLE IF EXISTS `table_orders`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `cafe_tables`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1) Kullanıcılar ------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(120) NOT NULL UNIQUE,
  `phone`         VARCHAR(20)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('customer','admin') DEFAULT 'customer',
  `stamps`        INT DEFAULT 2,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 2) Masalar (pos_x / pos_y: 1200x750 düzlemi; yüzde = pos_x/12 ve pos_y/7.5, yenikroki görselinin üzerindeki left/top konumudur) --
--    status: available = müsait, reserved = rezerve (geliyor), occupied = oturuyor
CREATE TABLE `cafe_tables` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `table_code`      VARCHAR(10) NOT NULL UNIQUE,
  `table_name`      VARCHAR(80) NOT NULL,
  `zone`            ENUM('Pencere Kenarı','Orta Halka','Salon Köşesi') NOT NULL,
  `capacity`        INT NOT NULL,
  `has_outlet`      TINYINT(1) DEFAULT 0,
  `is_quiet`        TINYINT(1) DEFAULT 0,
  `status`          ENUM('available','reserved','occupied') NOT NULL DEFAULT 'available',
  `pos_x`           INT NOT NULL,
  `pos_y`           INT NOT NULL,
  `shape`           ENUM('round','square','booth','bar') DEFAULT 'round',
  `description`     TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 3) Menü --------------------------------------------------------------
CREATE TABLE `menu_items` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `category`        ENUM('İmza & Klasik Kahveler','Demleme & Soğuk Kahve','Sıcak & Bitkisel Seçkiler','Fırından Tatlılar & Eşlikçiler') NOT NULL,
  `name`            VARCHAR(100) NOT NULL,
  `origin_or_tag`   VARCHAR(100) NOT NULL,
  `tasting_notes`   VARCHAR(150) NOT NULL,
  `description`     TEXT NOT NULL,
  `pairing_tip`     VARCHAR(150) NOT NULL,
  `price`           DECIMAL(10,2) NOT NULL,
  `roast_intensity` ENUM('soft','balanced','strong','none') DEFAULT 'balanced',
  `temp_type`       ENUM('hot','cold','none') DEFAULT 'hot',
  `is_barista_pick` TINYINT(1) DEFAULT 0,
  `is_available`    TINYINT(1) DEFAULT 1,
  `options`         VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 4) Masadan verilen canlı siparişler ----------------------------------
CREATE TABLE `table_orders` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `table_id`      INT NOT NULL,
  `user_id`       INT DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `order_note`    VARCHAR(255) DEFAULT NULL,
  `total_amount`  DECIMAL(10,2) NOT NULL,
  `status`        ENUM('received','preparing','served','closed') DEFAULT 'received',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `reservation_id`    INT DEFAULT NULL,       -- ön siparişten açılan fiş (bir rezervasyona en fazla bir tane)
  `bill_requested_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `uq_to_reservation` (`reservation_id`),
  KEY `idx_to_table` (`table_id`,`status`),
  KEY `idx_to_user` (`user_id`),
  CONSTRAINT `fk_to_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_to_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `table_order_items` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `table_order_id` INT NOT NULL,
  `menu_item_id`   INT NOT NULL,
  `quantity`       INT NOT NULL DEFAULT 1,
  `unit_price`     DECIMAL(10,2) NOT NULL,
  `variant`        VARCHAR(60) DEFAULT NULL,
  CONSTRAINT `fk_toi_order` FOREIGN KEY (`table_order_id`) REFERENCES `table_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_toi_item`  FOREIGN KEY (`menu_item_id`)   REFERENCES `menu_items` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 5) Masa ayırtma (en fazla 30 dakika önceden) --------------------------
--    expires_at geçince kayıt expired olur, masa yeniden açılır.
--    is_late_cancel = 1: ayırttıktan 10 dakikadan sonra yapılan müşteri iptali;
--    gelmeme sınırında expired ile birlikte sayılır.
--    Oturduktan sonra süre ya da çıkış saati tutulmaz.
CREATE TABLE `reservations` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`        INT NOT NULL,
  `table_id`       INT NOT NULL,
  `guest_count`    INT NOT NULL,
  `hold_minutes`   TINYINT UNSIGNED NOT NULL,
  `expires_at`     DATETIME NOT NULL,
  `seated_at`      DATETIME DEFAULT NULL,
  `status`         ENUM('reserved','seated','completed','cancelled','expired') NOT NULL DEFAULT 'reserved',
  `is_late_cancel` TINYINT(1) NOT NULL DEFAULT 0,
  `note`           VARCHAR(255) DEFAULT NULL,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_res_table` (`table_id`,`status`),
  KEY `idx_res_expiry` (`status`,`expires_at`),
  KEY `idx_res_user` (`user_id`,`status`,`created_at`),
  CONSTRAINT `fk_res_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_res_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 6) Ayırtılan masanın ön siparişleri -----------------------------------
CREATE TABLE `reservation_orders` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `reservation_id` INT NOT NULL,
  `menu_item_id`   INT NOT NULL,
  `quantity`       INT NOT NULL DEFAULT 1,
  `unit_price`     DECIMAL(10,2) NOT NULL,
  `variant`        VARCHAR(60) DEFAULT NULL,
  CONSTRAINT `fk_ro_res`  FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ro_item` FOREIGN KEY (`menu_item_id`)   REFERENCES `menu_items` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 7) Mesajlar (user_id: konuşmanın ait olduğu müşteri) ------------------
CREATE TABLE `messages` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT NOT NULL,
  `sender_role`  ENUM('customer','admin') NOT NULL,
  `subject`      VARCHAR(120) NOT NULL,
  `message_text` TEXT NOT NULL,
  `is_read`      TINYINT(1) DEFAULT 0,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_msg_user` (`user_id`,`id`),
  CONSTRAINT `fk_msg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- =====================================================================
--  ÖRNEK VERİLER
-- =====================================================================

-- Tüm demo hesapların şifresi: 123456
INSERT INTO `users` (`id`,`full_name`,`email`,`phone`,`password_hash`,`role`,`stamps`) VALUES
(1,'Fare''nin Evi Yönetim','admin@fareninevi.com','0500 000 00 01','$2y$10$DtcVq63IbcB2p5l0yoisGuPG8Pty5ICSe8QDfeIY9NKn.S5G/20xy','admin',0),
(2,'Zeynep Aksoy','zeynep@fareninevi.com','0500 000 00 02','$2y$10$trYG4FpSndVC17rgbFq//OAMwI3pdi1V3ExsSc7/BbtKXnmKjiTS6','customer',6),
(3,'Kaan Demir','kaan@fareninevi.com','0500 000 00 03','$2y$10$zvMYFK00Qrmy4a36zcxEOeQLv0VKfWIeqHkh6sdFydXG5DzDInySm','customer',2);

INSERT INTO `cafe_tables`
(`id`,`table_code`,`table_name`,`zone`,`capacity`,`has_outlet`,`is_quiet`,`status`,`pos_x`,`pos_y`,`shape`,`description`) VALUES
(1,'P1','Sol Üst Pencere 1','Pencere Kenarı',2,1,1,'available',408,215,'square','Sol üstteki camın dibinde, saksıların arasında iki kişilik masa. Sabah ışığı ilk buraya uğrar.'),
(2,'P2','Sol Üst Pencere 2','Pencere Kenarı',2,1,0,'available',464,162,'square','Pencere pervazındaki fesleğenlerin yanı. Prize yakın, kısa bir çalışma molasına uygun.'),
(3,'P3','Pencere Barı Sol','Pencere Kenarı',2,0,0,'reserved',540,136,'square','Üst pencerenin önündeki uzun barda sol taraftaki tabureler. Sokağı karşıdan görür.'),
(4,'P4','Pencere Barı Sağ','Pencere Kenarı',2,0,0,'available',659,136,'square','Üst pencerenin önündeki uzun barda sağ taraftaki tabureler. Yan yana uzun uzun konuşmak için.'),
(5,'P5','Koltuk Köşesi Üst','Pencere Kenarı',2,1,0,'available',712,179,'square','Mavi kanepenin yanındaki sarı berjer; lambader ışığında rahat bir ikili köşe.'),
(6,'P6','Koltuk Köşesi Alt','Pencere Kenarı',2,0,0,'available',787,264,'square','Kilimin ucundaki sarı berjer. Bir fincan ve bir defter yeter.'),
(7,'P7','Sağ Pencere 1','Pencere Kenarı',2,1,1,'occupied',835,332,'square','Demlik kulpu tarafında, duvara yaslı sakin masa. Hemen yanında priz var.'),
(8,'P8','Sağ Pencere 2','Pencere Kenarı',2,1,0,'available',835,421,'square','Pencere pervazındaki küçük saksının yanında, priz yakınında ikili masa.'),
(9,'P9','Sağ Alt Pencere 1','Pencere Kenarı',2,1,1,'available',800,539,'square','Girişe yakın camın önünde, yaprakların arasında sessiz bir masa.'),
(10,'P10','Sağ Alt Pencere 2','Pencere Kenarı',2,0,1,'available',745,592,'square','Salonun en alt penceresi. Yağmurlu günlerde camı izlemek için.'),
(11,'O1','Bar Taburesi Alt','Orta Halka',2,1,0,'available',652,448,'square','Demleme barının altında iki tabure. Pasta vitrini hemen yanınızda.'),
(12,'O2','Orta Halka Sol','Orta Halka',2,0,0,'available',449,377,'round','Barın soluna bakan yuvarlak ikili masa. Espresso makinesinin sesi buradan duyulur.'),
(13,'O3','Orta Halka Sol Üst','Orta Halka',4,0,0,'available',486,266,'square','Kilimli, dört kişilik geniş masa. Arkadaş buluşmalarının yeri.'),
(14,'O4','Orta Halka Üst Sol','Orta Halka',2,0,0,'available',562,206,'round','Üst pencereyle bar arasında yuvarlak ikili masa.'),
(15,'O5','Orta Halka Üst Sağ','Orta Halka',2,0,0,'available',641,206,'round','Demleme tezgâhına bakan yuvarlak masa. Fare''yi izlemek serbest.'),
(16,'O6','Bar Taburesi Üst','Orta Halka',2,0,0,'occupied',666,323,'square','Demleme barının sağında iki tabure. Fare''yi izlemek serbest.'),
(17,'O7','Orta Halka Sağ','Orta Halka',2,0,0,'available',756,377,'round','Barın sağında, pencerelerle tezgâh arasında yuvarlak ikili masa.'),
(18,'O8','Orta Halka Sağ Alt','Orta Halka',4,1,0,'available',714,487,'square','Fırın kokusunun ilk ulaştığı dört kişilik masa. Altında priz bulunur.'),
(19,'K1','Kütüphane Köşesi','Salon Köşesi',4,1,1,'available',371,378,'booth','Kitap rafları ve iki lambanın arasında, kilim üstünde dört kişilik masa. Evdeki okuma köşeniz gibi.'),
(20,'K2','Kırmızı Koltuklar','Salon Köşesi',4,1,1,'available',450,551,'booth','Alt pencerenin yanında geniş kırmızı kanepe, iki berjer ve sehpa. Uzun oturmalar için.');

INSERT INTO `menu_items`
(`id`,`category`,`name`,`origin_or_tag`,`tasting_notes`,`description`,`pairing_tip`,`price`,`roast_intensity`,`temp_type`,`is_barista_pick`,`is_available`) VALUES
(1,'İmza & Klasik Kahveler','Fare''nin Evi Flat White','Brezilya Cerrado & Etiyopya Sidamo harmanı','Kavrulmuş fındık, sütlü çikolata, kırmızı elma','Kapıyı açtığımız ilk gün tahtaya yazdığımız kahve. Çift ristretto, ince dokulu süt ve ağızda yavaşça açılan fındık tadı. Sütü 58 derecede bırakıyoruz; şekeri kendiliğinden ortaya çıkıyor.','Antep Fıstıklı Kruvasan ile: tereyağı, fındık notasını uzatır.',155.00,'balanced','hot',1,1),
(2,'İmza & Klasik Kahveler','Tonka Latte','Brezilya Cerrado, tonka çekirdekli ev şurubu','Vanilya, badem, sıcak karamel','Tonka çekirdeğini rendeleyip şeker kamışıyla iki saat kısık ateşte demliyoruz. Ortaya vanilyayı andıran ama ondan daha derin bir koku çıkıyor. Yumuşak içimi sevenlerin kahvesi.','Deniz Tuzlu Kurabiye ile: tuz, şurubun tatlılığını dengeler.',170.00,'soft','hot',0,1),
(3,'İmza & Klasik Kahveler','Kakuleli Cortado','Guatemala Huehuetenango','Bitter kakao, kakule, yanık şeker','Eşit ölçüde espresso ve ılık süt, üzerine havanda o an dövülmüş kakule. Güneydoğu''nun mırra sofralarından aklımızda kalan bir koku, küçük bir bardağa sığdı.','Espresso Tiramisu ile: kakao kakaoyu tanır.',145.00,'strong','hot',1,1),
(4,'İmza & Klasik Kahveler','Pencere Önü Americano','Brezilya & Kolombiya harmanı · Sıcak veya Buzlu','Kavrulmuş badem, bitter çikolata, temiz bitiş','Çift shot taze espresso ve yumuşak içimli su. Acele etmeden pencere kenarında yudumlamak için dengeli, berrak ve her saate yakışan bir klasik.','Fare''nin Tarçınlı & Cevizli Kurabiyesi ile: tarçın, kavrum notasını tamamlar.',130.00,'balanced','hot',0,1),
(5,'Demleme & Soğuk Kahve','V60 Etiyopya Yirgacheffe','Etiyopya Yirgacheffe, 2.050 m, yıkanmış','Yasemin, bergamot, beyaz şeftali','Çiçek kokusunu fincana taşıyan bir çekirdek. 15 gram kahve, 250 gram su ve 2 dakika 45 saniye. Soğudukça şeftali öne çıkar; bu yüzden son yudumu saklayın.','San Sebastian Cheesecake ile: ferah asit, kremayı hafifletir.',175.00,'soft','hot',1,1),
(6,'Demleme & Soğuk Kahve','AeroPress Sumatra Mandheling','Endonezya Sumatra, ıslak soyma','Sedir, siyah çikolata, baharat','Toprağı, yağmuru ve ormanı andıran, düşük asitli bir kahve. Kısa sürede basınçla demliyoruz; gövdesi neredeyse espresso kadar yoğun, bitişi uzun ve sakin.','Deniz Tuzlu Kurabiye ile: bitter çikolata, sedir notasını çağırır.',180.00,'strong','hot',0,1),
(7,'Demleme & Soğuk Kahve','18 Saat Cold Brew','Brezilya & Sumatra harmanı, soğuk demleme','Kakao, pekmez, ceviz','Akşam kapanışta demlenmeye bırakıyor, ertesi öğlen süzüyoruz. Isı görmediği için acılaşmıyor; geriye koyu, yuvarlak ve neredeyse şeker eklenmiş gibi bir tat kalıyor.','Espresso Tiramisu ile: aynı kakaonun iki hâli.',165.00,'strong','cold',1,1),
(8,'Sıcak & Bitkisel Seçkiler','Seremoni Matcha Latte','Japonya Uji, seremoni sınıfı · Sıcak veya Buzlu','Taze yeşil yaprak, kremamsı süt, hafif tatlılık','Bambu çırpıcıyla sıcak suda açılan parlak yeşil matcha, ipeksi sütle buluşuyor. Kahveye sakin bir mola vermek isteyenlerin gözdesi.','Bahçe Çilekli Pasta ile: çilek ve matcha dengesi çok ferah.',175.00,'none','hot',1,1),
(9,'Sıcak & Bitkisel Seçkiler','Kadife Belçika Sıcak Çikolata','%70 Belçika bitter çikolata, sıcak süt','Yoğun kakao, sıcak vanilya, ince tarçın','Toz karışım değil, gerçek kuvertür çikolatayı sıcak sütle ağır ağır eritiyoruz. Yağmurlu günlerde elleri ısıtan yoğun ve kadifemsi bir kupa.','Bal & Meyveli Bulut Pankek ile: tatlı bir kış molası.',160.00,'none','hot',0,1),
(10,'Sıcak & Bitkisel Seçkiler','Bahçeden Bitki Çayı','Seçenekler: Papatya & Melisa · Ihlamur & Tarçın · Adaçayı & Kuru Limon · Hibiskus & Kuşburnu','Çiçeksi, dingindirici, doğal aroma','Mevsiminde kurutulmuş bütün yaprak ve çiçeklerden, cam demlikte taze demlenir. Sipariş verirken dilediğiniz karışımı seçebilirsiniz.','Fırından Mevsim Tartı ile: hafif ve huzurlu bir eşlikçi.',115.00,'none','hot',0,1),
(11,'Fırından Tatlılar & Eşlikçiler','San Sebastian Cheesecake','Her sabah fırından, günlük','Yanık karamel, krema, vanilya','Üstü bilerek yanık, ortası bilerek akışkan. 240 derecede 26 dakika, sonra dört saat sabır. Öğleden sonraya çoğu zaman kalmıyor.','V60 Etiyopya Yirgacheffe ile: çiçeksi asit, kremayı dengeler.',220.00,'none','none',1,1),
(12,'Fırından Tatlılar & Eşlikçiler','Antep Fıstıklı Kruvasan','72 saat dinlenen hamur','Antep fıstığı, tereyağı, deniz tuzu','Üç gün dinlenen hamur, yirmi yedi kat. İçine şekerini kısık tuttuğumuz fıstık kreması sıkıyoruz. Kırıntısı bol; çatal istemek ayıp değil.','Fare''nin Evi Flat White ile: fındık ve fıstık aynı dili konuşur.',205.00,'none','none',0,1),
(13,'Fırından Tatlılar & Eşlikçiler','Espresso Tiramisu','Doppio ile ıslatılmış kedidili','Mascarpone, ham kakao, espresso','Likör kullanmıyoruz; bütün işi taze çekilmiş doppio görüyor. Kakaoyu servisten hemen önce eliyoruz ki nemlenmesin.','Kakuleli Cortado ile: baharat, mascarponeyi uyandırır.',215.00,'none','none',1,1),
(14,'Fırından Tatlılar & Eşlikçiler','Bahçe Çilekli Pasta','Günlük pandispanya, taze mevsim çileği','Taze çilek, hafif vanilya kreması, yumuşak kek','Şekerini hafif tuttuğumuz bulut gibi pandispanya katları arasında taze çilek dilimleri ve ev yapımı pastacı kreması.','Seremoni Matcha Latte ile: taze meyve notalarını öne çıkarır.',210.00,'none','none',1,1),
(15,'Fırından Tatlılar & Eşlikçiler','Fırından Mevsim Tartı','Seçenekler: Ekşi Vişneli · Taze Çilekli · Tarçınlı Elmalı','Tereyağlı kıtır hamur, mevsim meyvesi','İncecik tereyağlı tart tabanı ve fırında karamelize olmuş meyve dolgusu. Sipariş verirken vişneli, çilekli veya tarçınlı elmalı seçeneklerinden birini seçebilirsiniz.','Bahçeden Bitki Çayı ile: meyve ve bitki uyumu.',195.00,'none','none',0,1),
(16,'Fırından Tatlılar & Eşlikçiler','Bal & Meyveli Bulut Pankek','Siparişe özel taze döküm · 3 katlı','Çiçek balı, tereyağı, taze çilek ve yaban mersini','Sipariş geldiği an tavada pişen üç katlı puf pankekler; üzerinde eriyen tereyağı, doğal çiçek balı ve taze meyvelerle gelir.','Fare''nin Evi Flat White ile: keyifli bir hafta sonu klasiği.',225.00,'none','none',0,1),
(17,'Fırından Tatlılar & Eşlikçiler','Deniz Tuzlu Kurabiye','%70 bitter çikolata, Ayvalık tuzu','Bitter çikolata, yanık tereyağı, deniz tuzu','Tereyağını fındık kokusu çıkana kadar yakıyor, hamuru bir gece dinlendiriyoruz. Kenarı çıtır, ortası yumuşak, üstü belli belirsiz tuzlu.','AeroPress Sumatra Mandheling ile: gövdeli kahve ister.',95.00,'none','none',0,1),
(18,'Fırından Tatlılar & Eşlikçiler','Fare''nin Tarçınlı & Cevizli Kurabiyesi','Kavrulmuş ceviz, Seylan tarçını','Esmer şeker, tarçın, çıtır ceviz','Fırından çıktığı an bütün kafeyi saran o sıcak tarçın kokusunun sebebi. İçi yumuşak, cevizleri iri doğranmış ev yapımı kurabiye.','Pencere Önü Americano ile: sade kahveye sıcak baharat eşliği.',90.00,'none','none',0,1);

UPDATE `menu_items` SET `options` = 'Papatya & Melisa|Ihlamur & Tarçın|Adaçayı & Kuru Limon|Hibiskus & Kuşburnu' WHERE id = 10;
UPDATE `menu_items` SET `options` = 'Ekşi Vişneli|Taze Çilekli|Tarçınlı Elmalı' WHERE id = 15;

-- Canlı siparişler: biri yeni gelmiş, biri hazırlanıyor. Üçüncüsü Zeynep'in geçmiş ziyareti.
INSERT INTO `table_orders` (`id`,`table_id`,`user_id`,`customer_name`,`order_note`,`total_amount`,`status`,`created_at`) VALUES
(1,6,2,'Zeynep Aksoy',NULL,395.00,'closed',DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2,16,NULL,'Elif',"Cortado'lardan biri yulaf sütü ile olsun.",505.00,'preparing',DATE_SUB(NOW(), INTERVAL 9 MINUTE)),
(3,7,2,'Zeynep Aksoy','Flat white şekersiz, kruvasan hafif ısıtılmış.',360.00,'received',DATE_SUB(NOW(), INTERVAL 2 MINUTE));

INSERT INTO `table_order_items` (`table_order_id`,`menu_item_id`,`quantity`,`unit_price`) VALUES
(1,5,1,175.00),
(1,11,1,220.00),
(2,3,2,145.00),
(2,13,1,215.00),
(3,1,1,155.00),
(3,12,1,205.00);

-- Canlı sayaçlar ve "Haftanın Gözdesi" ilk açılışta dolu görünsün diye bugüne ve son 3 güne ait kapanmış siparişler
INSERT INTO `table_orders` (`id`,`table_id`,`user_id`,`customer_name`,`order_note`,`total_amount`,`status`,`created_at`) VALUES
(4,5,NULL,'Mert',NULL,530.00,'closed',DATE_SUB(NOW(), INTERVAL 28 MINUTE)),
(5,12,NULL,'Selin',NULL,395.00,'closed',DATE_SUB(NOW(), INTERVAL 21 MINUTE)),
(6,9,2,'Zeynep Aksoy',NULL,415.00,'closed',DATE_SUB(NOW(), INTERVAL 14 MINUTE)),
(7,1,NULL,'Can',NULL,505.00,'closed',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8,15,NULL,'Deniz',NULL,905.00,'closed',DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9,10,NULL,'Ayşe',NULL,535.00,'closed',DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO `table_order_items` (`table_order_id`,`menu_item_id`,`quantity`,`unit_price`) VALUES
(4,1,2,155.00),(4,11,1,220.00),
(5,5,1,175.00),(5,11,1,220.00),
(6,1,1,155.00),(6,7,1,165.00),(6,17,1,95.00),
(7,3,2,145.00),(7,13,1,215.00),
(8,1,3,155.00),(8,11,2,220.00),
(9,7,2,165.00),(9,12,1,205.00);

-- Kaan 5 dakika önce P3'ü ayırttı (25 dakikası var). Zeynep S3'te oturuyor. Diğerleri geçmiş kayıtlar.
INSERT INTO `reservations`
(`id`,`user_id`,`table_id`,`guest_count`,`hold_minutes`,`expires_at`,`seated_at`,`status`,`note`,`created_at`) VALUES
(1,2,6,2,20,DATE_SUB(NOW(), INTERVAL 8620 MINUTE),DATE_SUB(NOW(), INTERVAL 8628 MINUTE),'completed',NULL,DATE_SUB(NOW(), INTERVAL 8640 MINUTE)),
(2,3,11,3,30,DATE_SUB(NOW(), INTERVAL 4290 MINUTE),NULL,'expired',NULL,DATE_SUB(NOW(), INTERVAL 4320 MINUTE)),
(3,2,7,2,15,DATE_SUB(NOW(), INTERVAL 3 MINUTE),DATE_SUB(NOW(), INTERVAL 7 MINUTE),'seated','Bilgisayarla çalışacağız, prize yakın olalım.',DATE_SUB(NOW(), INTERVAL 18 MINUTE)),
(4,3,3,2,30,DATE_ADD(NOW(), INTERVAL 25 MINUTE),NULL,'reserved','Yanımda bir arkadaşım olacak.',DATE_SUB(NOW(), INTERVAL 5 MINUTE));

INSERT INTO `reservation_orders` (`reservation_id`,`menu_item_id`,`quantity`,`unit_price`) VALUES
(1,5,1,175.00),
(4,7,1,165.00),
(4,17,2,95.00);

INSERT INTO `messages` (`user_id`,`sender_role`,`subject`,`message_text`,`is_read`,`created_at`) VALUES
(2,'customer','Yulaf sütü','Merhaba, flat white''ı yulaf sütüyle hazırlıyor musunuz? Bir de evde demlemek için çekirdek satın alabiliyor muyum?',1,DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(2,'admin','Yulaf sütü','Merhaba Zeynep, elbette; sipariş notuna yazmanız yeterli, fark almıyoruz. Çekirdekler 250 gramlık paketlerde tezgâhta. Salı ve cuma kavuruyoruz, o günler en tazesi.',1,DATE_SUB(NOW(), INTERVAL 25 HOUR)),
(2,'customer','Yulaf sütü','Çok teşekkürler! Cuma uğradığımda Yirgacheffe ayırabilir misiniz?',0,DATE_SUB(NOW(), INTERVAL 40 MINUTE));
