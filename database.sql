-- =====================================================================
--  ATELIER ROAST & LOUNGE  |  Veritabanı şeması ve örnek veriler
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

-- 2) Masalar (pos_x / pos_y: 1200x750 kroki düzlemi) -------------------
--    status: available = müsait, reserved = rezerve (geliyor), occupied = oturuyor
CREATE TABLE `cafe_tables` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `table_code`      VARCHAR(10) NOT NULL UNIQUE,
  `table_name`      VARCHAR(80) NOT NULL,
  `zone`            ENUM('Pencere Önü Bar','Ana Salon','Kadife Localar','Kış Bahçesi & Teras') NOT NULL,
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
  `category`        ENUM('İmza Kahveler','Demleme & Filtre','Soğuk Seçkiler','Artizan Tatlılar & Eşlikçiler') NOT NULL,
  `name`            VARCHAR(100) NOT NULL,
  `origin_or_tag`   VARCHAR(100) NOT NULL,
  `tasting_notes`   VARCHAR(150) NOT NULL,
  `description`     TEXT NOT NULL,
  `pairing_tip`     VARCHAR(150) NOT NULL,
  `price`           DECIMAL(10,2) NOT NULL,
  `roast_intensity` ENUM('soft','balanced','strong','none') DEFAULT 'balanced',
  `temp_type`       ENUM('hot','cold','none') DEFAULT 'hot',
  `is_barista_pick` TINYINT(1) DEFAULT 0,
  `is_available`    TINYINT(1) DEFAULT 1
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
(1,'Atelier Yönetim','admin@ateliercafe.com','0500 000 00 01','$2y$10$DtcVq63IbcB2p5l0yoisGuPG8Pty5ICSe8QDfeIY9NKn.S5G/20xy','admin',0),
(2,'Zeynep Aksoy','zeynep@ornek.com','0500 000 00 02','$2y$10$trYG4FpSndVC17rgbFq//OAMwI3pdi1V3ExsSc7/BbtKXnmKjiTS6','customer',6),
(3,'Kaan Demir','kaan@ornek.com','0500 000 00 03','$2y$10$zvMYFK00Qrmy4a36zcxEOeQLv0VKfWIeqHkh6sdFydXG5DzDInySm','customer',2);

INSERT INTO `cafe_tables`
(`id`,`table_code`,`table_name`,`zone`,`capacity`,`has_outlet`,`is_quiet`,`status`,`pos_x`,`pos_y`,`shape`,`description`) VALUES
(1,'P1','Sabah Işığı','Pencere Önü Bar',1,1,1,'available',64,118,'bar','Barın en başındaki tek tabure. Güneş sokağın karşı çatısını aştığında ilk buraya düşer. Bir filtre kahve ve yarım kalmış bir kitap için ölçülü.'),
(2,'P2','Köşe Defteri','Pencere Önü Bar',1,1,1,'available',64,206,'bar','Dizüstü bilgisayarınızı açıp dünyayı camın arkasında bırakabileceğiniz tek kişilik yer. Priz tezgâhın hemen altında.'),
(3,'P3','Sokak Manzarası','Pencere Önü Bar',2,1,0,'reserved',64,312,'bar','Yan yana oturup konuşmadan da anlaşabilenler için. Önünüzde ıhlamur ağacı, arkanızda değirmenin sesi.'),
(4,'P4','Ihlamur Altı','Pencere Önü Bar',2,0,0,'available',64,438,'bar','Barın sakin ucu. İkindiden sonra ışık yumuşar, kaldırımdan geçenler yavaşlar.'),
(5,'S1','Meşe Yuvarlak','Ana Salon',4,1,0,'available',238,296,'round','Tek parça meşeden, kenarı elde yuvarlatılmış masa. Kavurma kokusunun en güzel ulaştığı nokta burası.'),
(6,'S2','Barista Karşısı','Ana Salon',2,0,0,'available',414,290,'round','Tezgâha üç adım. Suyun çekirdekle buluştuğu o ilk otuz saniyeyi buradan izleyebilirsiniz.'),
(7,'S3','Çalışma Masası','Ana Salon',4,1,1,'occupied',590,296,'square','Geniş kare yüzey, altında iki priz. Küçük ekiplerin ve uzun metinlerin masası.'),
(8,'S4','Kavurma Köşesi','Ana Salon',2,0,0,'available',778,300,'round','Tamburlu kavurma makinesinin yanı başında ikili masa. Salı ve cuma sabahları çekirdeğin çatlama sesi eşlik eder.'),
(9,'S5','Plak Rafı','Ana Salon',4,0,0,'available',316,470,'round','Pikabın ve kırk yıllık caz plaklarının yanındaki yuvarlak masa. Sıradaki plağı seçmek isterseniz söylemeniz yeter.'),
(10,'S6','Uzun Sofra','Ana Salon',6,1,0,'available',598,474,'square','Altı kişilik ortak sofra. Kalabalık gelinir, tabaklar ortaya söylenir, kahveler tazelenir.'),
(11,'L1','Zümrüt Loca','Kadife Localar',4,1,0,'available',150,650,'booth','Zümrüt yeşili kadife, yüksek sırt ve alçak bir lamba. Akşam sohbetlerinin çoğu burada uzar.'),
(12,'L2','Fısıltı Locası','Kadife Localar',4,0,1,'available',346,650,'booth','İki yanındaki kadife paneller sesi yutar. Önemli bir konuşma ya da sessiz bir okuma için.'),
(13,'L3','Lamba Altı','Kadife Localar',4,1,0,'available',542,650,'booth','Pirinç sarkıt lambanın tam altında. Işık masada kalır, salon arkada yavaşça erir.'),
(14,'L4','Büyük Loca','Kadife Localar',6,1,0,'available',752,650,'booth','Altı kişilik en geniş loca. Doğum günleri ve uzun zamandır ertelenen buluşmalar için.'),
(15,'B1','Zeytin Gölgesi','Kış Bahçesi & Teras',2,0,1,'available',968,312,'round','Saksıdaki yaşlı zeytinin altında ikili masa. Cam tavan sayesinde kışın da bahçede sayılırsınız.'),
(16,'B2','Taş Avlu','Kış Bahçesi & Teras',4,0,0,'occupied',1076,420,'square','Eski Marmara taşı zeminin ortasında dört kişilik masa. Gün batımı tam karşınıza düşer.'),
(17,'B3','Limonluk','Kış Bahçesi & Teras',4,1,0,'available',964,528,'round','Limon fidanlarının arasında, hafif narenciye kokulu köşe. Geç kahvaltılar buraya yakışır.'),
(18,'B4','Sarmaşık Duvarı','Kış Bahçesi & Teras',4,0,1,'available',1082,628,'round','Sarmaşığın kapladığı duvarın dibinde, terasın en kuytu masası. Yağmurlu günlerde cam tavanın sesi için gelinir.');

INSERT INTO `menu_items`
(`id`,`category`,`name`,`origin_or_tag`,`tasting_notes`,`description`,`pairing_tip`,`price`,`roast_intensity`,`temp_type`,`is_barista_pick`,`is_available`) VALUES
(1,'İmza Kahveler','Atelier Flat White','Brezilya Cerrado & Etiyopya Sidamo harmanı','Kavrulmuş fındık, sütlü çikolata, kırmızı elma','Kapıyı açtığımız ilk gün tahtaya yazdığımız kahve. Çift ristretto, ince dokulu süt ve ağızda yavaşça açılan fındık tadı. Sütü 58 derecede bırakıyoruz; şekeri kendiliğinden ortaya çıkıyor.','Antep Fıstıklı Kruvasan ile: tereyağı, fındık notasını uzatır.',155.00,'balanced','hot',1,1),
(2,'İmza Kahveler','Tonka Latte','Brezilya Cerrado, tonka çekirdekli ev şurubu','Vanilya, badem, sıcak karamel','Tonka çekirdeğini rendeleyip şeker kamışıyla iki saat kısık ateşte demliyoruz. Ortaya vanilyayı andıran ama ondan daha derin bir koku çıkıyor. Yumuşak içimi sevenlerin kahvesi.','Deniz Tuzlu Kurabiye ile: tuz, şurubun tatlılığını dengeler.',170.00,'soft','hot',0,1),
(3,'İmza Kahveler','Kakuleli Cortado','Guatemala Huehuetenango','Bitter kakao, kakule, yanık şeker','Eşit ölçüde espresso ve ılık süt, üzerine havanda o an dövülmüş kakule. Güneydoğu''nun mırra sofralarından aklımızda kalan bir koku, küçük bir bardağa sığdı.','Espresso Tiramisu ile: kakao kakaoyu tanır.',145.00,'strong','hot',1,1),
(4,'İmza Kahveler','Kumda Türk Kahvesi','Minas Gerais, taş değirmende çekim','Kakao, kavrulmuş badem, tarçın','Bakır cezvede, sıcak kumun üzerinde, acele etmeden. Köpüğü iki kez alıp fincana paylaştırıyoruz. Yanında bir bardak su ve mevsimine göre küçük bir lokum gelir.','Sade için; yanına lokum yeter.',120.00,'strong','hot',0,1),
(5,'Demleme & Filtre','V60 Etiyopya Yirgacheffe','Etiyopya Yirgacheffe, 2.050 m, yıkanmış','Yasemin, bergamot, beyaz şeftali','Çiçek kokusunu fincana taşıyan bir çekirdek. 15 gram kahve, 250 gram su ve 2 dakika 45 saniye. Soğudukça şeftali öne çıkar; bu yüzden son yudumu saklayın.','San Sebastian Cheesecake ile: ferah asit, kremayı hafifletir.',175.00,'soft','hot',1,1),
(6,'Demleme & Filtre','Chemex Kolombiya Huila','Kolombiya Huila, 1.750 m, bal işlem','Karamel, kayısı, sütlü çikolata','Kalın filtresi sayesinde berrak, gövdesi sayesinde doyurucu. İki kişilik geliyor: demlik masada kalıyor, konuşma uzadıkça fincan tazeleniyor.','Antep Fıstıklı Kruvasan ile: paylaşmalık bir kahvaltı.',240.00,'balanced','hot',0,1),
(7,'Demleme & Filtre','AeroPress Sumatra Mandheling','Endonezya Sumatra, ıslak soyma','Sedir, siyah çikolata, baharat','Toprağı, yağmuru ve ormanı andıran, düşük asitli bir kahve. Kısa sürede basınçla demliyoruz; gövdesi neredeyse espresso kadar yoğun, bitişi uzun ve sakin.','Deniz Tuzlu Kurabiye ile: bitter çikolata, sedir notasını çağırır.',180.00,'strong','hot',0,1),
(8,'Soğuk Seçkiler','18 Saat Cold Brew','Brezilya & Sumatra harmanı, soğuk demleme','Kakao, pekmez, ceviz','Akşam kapanışta demlenmeye bırakıyor, ertesi öğlen süzüyoruz. Isı görmediği için acılaşmıyor; geriye koyu, yuvarlak ve neredeyse şeker eklenmiş gibi bir tat kalıyor.','Espresso Tiramisu ile: aynı kakaonun iki hâli.',165.00,'strong','cold',1,1),
(9,'Soğuk Seçkiler','Portakallı Espresso Tonik','Etiyopya Sidamo, doğal işlem','Portakal kabuğu, greyfurt, bal','Tonik bardağa önce girer, espresso üzerine yavaşça iner. İlk yudum keskin ve kabarcıklı, sonu bal gibi. Kahvenin serinletici olabileceğine inanmayanlara ikram ediyoruz.','San Sebastian Cheesecake ile: kabarcıklar damağı tazeler.',180.00,'balanced','cold',0,1),
(10,'Soğuk Seçkiler','Buzda Kenya Filtre','Kenya Nyeri, 1.800 m, çift yıkanmış','Frenk üzümü, limon, kızılcık','Japon usulü: sıcak su, doğrudan buzun üzerine demlenir. Aroma uçmaya vakit bulamadan bardakta kilitlenir. Buzlu çay gibi hafif, meyve suyu gibi canlı.','Deniz Tuzlu Kurabiye ile: tereyağı, meyvenin asidini yumuşatır.',170.00,'soft','cold',0,1),
(11,'Artizan Tatlılar & Eşlikçiler','San Sebastian Cheesecake','Her sabah fırından, günlük','Yanık karamel, krema, vanilya','Üstü bilerek yanık, ortası bilerek akışkan. 240 derecede 26 dakika, sonra dört saat sabır. Öğleden sonraya çoğu zaman kalmıyor.','V60 Etiyopya Yirgacheffe ile: çiçeksi asit, kremayı dengeler.',220.00,'none','none',1,1),
(12,'Artizan Tatlılar & Eşlikçiler','Antep Fıstıklı Kruvasan','72 saat dinlenen hamur','Antep fıstığı, tereyağı, deniz tuzu','Üç gün dinlenen hamur, yirmi yedi kat. İçine şekerini kısık tuttuğumuz fıstık kreması sıkıyoruz. Kırıntısı bol; çatal istemek ayıp değil.','Atelier Flat White ile: fındık ve fıstık aynı dili konuşur.',205.00,'none','none',0,1),
(13,'Artizan Tatlılar & Eşlikçiler','Espresso Tiramisu','Doppio ile ıslatılmış kedidili','Mascarpone, ham kakao, espresso','Likör kullanmıyoruz; bütün işi taze çekilmiş doppio görüyor. Kakaoyu servisten hemen önce eliyoruz ki nemlenmesin.','Kakuleli Cortado ile: baharat, mascarponeyi uyandırır.',215.00,'none','none',1,1),
(14,'Artizan Tatlılar & Eşlikçiler','Deniz Tuzlu Kurabiye','%70 bitter çikolata, Ayvalık tuzu','Bitter çikolata, yanık tereyağı, deniz tuzu','Tereyağını fındık kokusu çıkana kadar yakıyor, hamuru bir gece dinlendiriyoruz. Kenarı çıtır, ortası yumuşak, üstü belli belirsiz tuzlu.','AeroPress Sumatra Mandheling ile: gövdeli kahve ister.',95.00,'none','none',0,1);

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

-- Kaan 5 dakika önce P3'ü ayırttı (25 dakikası var). Zeynep S3'te oturuyor. Diğerleri geçmiş kayıtlar.
INSERT INTO `reservations`
(`id`,`user_id`,`table_id`,`guest_count`,`hold_minutes`,`expires_at`,`seated_at`,`status`,`note`,`created_at`) VALUES
(1,2,6,2,20,DATE_SUB(NOW(), INTERVAL 8620 MINUTE),DATE_SUB(NOW(), INTERVAL 8628 MINUTE),'completed',NULL,DATE_SUB(NOW(), INTERVAL 8640 MINUTE)),
(2,3,11,3,30,DATE_SUB(NOW(), INTERVAL 4290 MINUTE),NULL,'expired',NULL,DATE_SUB(NOW(), INTERVAL 4320 MINUTE)),
(3,2,7,2,15,DATE_SUB(NOW(), INTERVAL 3 MINUTE),DATE_SUB(NOW(), INTERVAL 7 MINUTE),'seated','Bilgisayarla çalışacağız, prize yakın olalım.',DATE_SUB(NOW(), INTERVAL 18 MINUTE)),
(4,3,3,2,30,DATE_ADD(NOW(), INTERVAL 25 MINUTE),NULL,'reserved','Yanımda bir arkadaşım olacak.',DATE_SUB(NOW(), INTERVAL 5 MINUTE));

INSERT INTO `reservation_orders` (`reservation_id`,`menu_item_id`,`quantity`,`unit_price`) VALUES
(1,5,1,175.00),
(4,8,1,165.00),
(4,14,2,95.00);

INSERT INTO `messages` (`user_id`,`sender_role`,`subject`,`message_text`,`is_read`,`created_at`) VALUES
(2,'customer','Yulaf sütü','Merhaba, flat white''ı yulaf sütüyle hazırlıyor musunuz? Bir de evde demlemek için çekirdek satın alabiliyor muyum?',1,DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(2,'admin','Yulaf sütü','Merhaba Zeynep, elbette; sipariş notuna yazmanız yeterli, fark almıyoruz. Çekirdekler 250 gramlık paketlerde tezgâhta. Salı ve cuma kavuruyoruz, o günler en tazesi.',1,DATE_SUB(NOW(), INTERVAL 25 HOUR)),
(2,'customer','Yulaf sütü','Çok teşekkürler! Cuma uğradığımda Yirgacheffe ayırabilir misiniz?',0,DATE_SUB(NOW(), INTERVAL 40 MINUTE));
