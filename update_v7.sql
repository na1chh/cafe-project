-- =====================================================================
--  FARENIN EVI  |  v7: Moka Pot krokisi (20 masa), ön siparişli check-in, hesap isteme
--  phpMyAdmin'de atelier_cafe_db seçiliyken SQL sekmesine yapıştırıp çalıştırın (MariaDB / XAMPP).
--  Silmez: kullanıcılar, menü, mesajlar, siparişler ve rezervasyonlar kalır.
--  Masalar id ile yerinde güncellenir; masanın canlı durumu (status) korunur.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE `table_orders` ADD COLUMN IF NOT EXISTS `reservation_id` INT DEFAULT NULL;
ALTER TABLE `table_orders` ADD COLUMN IF NOT EXISTS `bill_requested_at` DATETIME DEFAULT NULL;
ALTER TABLE `table_orders` ADD UNIQUE KEY IF NOT EXISTS `uq_to_reservation` (`reservation_id`);

ALTER TABLE `cafe_tables` MODIFY `zone` VARCHAR(40) NOT NULL;

-- 20 planın dışında kalan ve hiç sipariş/rezervasyon kaydı olmayan masalar kaldırılır.
DELETE FROM `cafe_tables` WHERE `id` > 20
   AND `id` NOT IN (SELECT `table_id` FROM `table_orders`)
   AND `id` NOT IN (SELECT `table_id` FROM `reservations`);
-- Kod çakışmasın diye önce geçici kodlar verilir.
UPDATE `cafe_tables` SET `table_code` = CONCAT('E', `id`), `zone` = 'Salon Köşesi';

INSERT INTO `cafe_tables`
(`id`,`table_code`,`table_name`,`zone`,`capacity`,`has_outlet`,`is_quiet`,`pos_x`,`pos_y`,`shape`,`description`) VALUES
(1,'P1','Sol Üst Pencere 1','Pencere Kenarı',2,1,1,408,215,'square','Sol üstteki camın dibinde, saksıların arasında iki kişilik masa. Sabah ışığı ilk buraya uğrar.'),
(2,'P2','Sol Üst Pencere 2','Pencere Kenarı',2,1,0,464,162,'square','Pencere pervazındaki fesleğenlerin yanı. Prize yakın, kısa bir çalışma molasına uygun.'),
(3,'P3','Üst Pencere 1','Pencere Kenarı',2,0,0,556,116,'square','Büyük üst pencerenin solunda, sokağı karşıdan gören ikili masa.'),
(4,'P4','Üst Pencere 2','Pencere Kenarı',2,0,0,644,116,'square','Büyük üst pencerenin sağında. Karşılıklı oturup uzun uzun konuşmak için.'),
(5,'P5','Sağ Üst Pencere 1','Pencere Kenarı',2,1,0,738,162,'square','Kauçuk ağacının gölgesinde, öğleden sonra güneşini alan pencere masası.'),
(6,'P6','Sağ Üst Pencere 2','Pencere Kenarı',2,0,0,794,215,'square','İkindi ışığının en güzel düştüğü köşe. Bir fincan ve bir defter yeter.'),
(7,'P7','Sağ Pencere 1','Pencere Kenarı',2,1,1,835,332,'square','Demlik kulpu tarafında, duvara yaslı sakin masa. Hemen yanında priz var.'),
(8,'P8','Sağ Pencere 2','Pencere Kenarı',2,1,0,835,421,'square','Pencere pervazındaki küçük saksının yanında, priz yakınında ikili masa.'),
(9,'P9','Sağ Alt Pencere 1','Pencere Kenarı',2,1,1,800,539,'square','Girişe yakın camın önünde, yaprakların arasında sessiz bir masa.'),
(10,'P10','Sağ Alt Pencere 2','Pencere Kenarı',2,0,1,745,592,'square','Salonun en alt penceresi. Yağmurlu günlerde camı izlemek için.'),
(11,'O1','Orta Halka Sol Alt','Orta Halka',4,1,0,486,487,'square','Kilimin üzerinde dört kişilik masa. Pasta vitrini tam karşınızda.'),
(12,'O2','Orta Halka Sol','Orta Halka',2,0,0,449,377,'round','Barın soluna bakan yuvarlak ikili masa. Espresso makinesinin sesi buradan duyulur.'),
(13,'O3','Orta Halka Sol Üst','Orta Halka',4,0,0,486,266,'square','Kilimli, dört kişilik geniş masa. Arkadaş buluşmalarının yeri.'),
(14,'O4','Orta Halka Üst Sol','Orta Halka',2,0,0,562,206,'round','Üst pencereyle bar arasında yuvarlak ikili masa.'),
(15,'O5','Orta Halka Üst Sağ','Orta Halka',2,0,0,641,206,'round','Demleme tezgâhına bakan yuvarlak masa. Baristayı izlemek serbest.'),
(16,'O6','Orta Halka Sağ Üst','Orta Halka',4,0,0,714,266,'square','Bar taburelerinin hemen yanında, kilim üstünde dört kişilik masa.'),
(17,'O7','Orta Halka Sağ','Orta Halka',2,0,0,756,377,'round','Barın sağında, pencerelerle tezgâh arasında yuvarlak ikili masa.'),
(18,'O8','Orta Halka Sağ Alt','Orta Halka',4,1,0,714,487,'square','Fırın kokusunun ilk ulaştığı dört kişilik masa. Altında priz bulunur.'),
(19,'K1','Kütüphane Köşesi','Salon Köşesi',4,1,1,385,379,'booth','Kitap rafları arasında koltuk, berjer ve sehpa. Evdeki okuma köşeniz gibi.'),
(20,'K2','Pencere Koltuğu','Salon Köşesi',4,1,1,439,560,'booth','Alt pencerenin önünde geniş kanepe ve iki koltuk. Uzun oturmalar için.')
ON DUPLICATE KEY UPDATE
  `table_code` = VALUES(`table_code`),
  `table_name` = VALUES(`table_name`),
  `zone` = VALUES(`zone`),
  `capacity` = VALUES(`capacity`),
  `has_outlet` = VALUES(`has_outlet`),
  `is_quiet` = VALUES(`is_quiet`),
  `pos_x` = VALUES(`pos_x`),
  `pos_y` = VALUES(`pos_y`),
  `shape` = VALUES(`shape`),
  `description` = VALUES(`description`);

ALTER TABLE `cafe_tables` MODIFY `zone` ENUM('Pencere Kenarı','Orta Halka','Salon Köşesi') NOT NULL;

SET FOREIGN_KEY_CHECKS = 1;
