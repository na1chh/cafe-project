-- =====================================================================
--  FARE'NIN EVI  |  v10: bar taburelerini kaldır, büyük oturma gruplarını 6 kişilik yap
--  phpMyAdmin'de atelier_cafe_db seçiliyken SQL sekmesine yapıştırın.
--  Bar taburesi masaları (O1 id 11, O6 id 16) yalnızca görsel kalır: tablodan silinir.
--  Silmeden önce geçmiş sipariş ve rezervasyonlar normal masalara taşınır (Kazanç Defteri bozulmaz):
--    O1 kayıtları -> O3 (id 13), O6 kayıtları -> O7 (id 17).
--  Birden fazla kez çalıştırılabilir.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `table_orders` SET `table_id` = 13 WHERE `table_id` = 11 AND EXISTS (SELECT 1 FROM (SELECT id FROM cafe_tables WHERE id = 13) x);
UPDATE `table_orders` SET `table_id` = 17 WHERE `table_id` = 16 AND EXISTS (SELECT 1 FROM (SELECT id FROM cafe_tables WHERE id = 17) x);
UPDATE `reservations` SET `table_id` = 13 WHERE `table_id` = 11 AND EXISTS (SELECT 1 FROM (SELECT id FROM cafe_tables WHERE id = 13) x);
UPDATE `reservations` SET `table_id` = 17 WHERE `table_id` = 16 AND EXISTS (SELECT 1 FROM (SELECT id FROM cafe_tables WHERE id = 17) x);

-- Açık hesabı taşınan masa dolu görünsün
UPDATE `cafe_tables` t SET t.`status` = 'occupied'
 WHERE t.`id` IN (13, 17) AND EXISTS (SELECT 1 FROM `table_orders` o WHERE o.`table_id` = t.`id` AND o.`status` <> 'closed');

DELETE FROM `cafe_tables` WHERE `table_code` IN ('O1', 'O6') AND `table_name` LIKE 'Bar Taburesi%';

-- Büyük oturma grupları: 6 kişilik
UPDATE `cafe_tables` SET `capacity` = 6, `description` = 'Kilimli, altı kişilik geniş masa. Arkadaş buluşmalarının yeri.' WHERE `table_code` = 'O3';
UPDATE `cafe_tables` SET `capacity` = 6, `description` = 'Fırın kokusunun ilk ulaştığı altı kişilik masa. Altında priz bulunur.' WHERE `table_code` = 'O8';
UPDATE `cafe_tables` SET `capacity` = 6, `description` = 'Kitap rafları ve iki lambanın arasında, kilim üstünde altı kişilik masa. Evdeki okuma köşeniz gibi.' WHERE `table_code` = 'K1';
UPDATE `cafe_tables` SET `capacity` = 6, `description` = 'Alt pencerenin yanında geniş kırmızı kanepe, iki berjer ve sehpa. Altı kişiye kadar rahat sığar, uzun oturmalar için.' WHERE `table_code` = 'K2';
