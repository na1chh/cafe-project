-- =====================================================================
--  FARE'NIN EVI  |  v11: P5 ve P6 tek 6 kişilik "Koltuk Köşesi" masası olur
--  phpMyAdmin'de atelier_cafe_db seçiliyken SQL sekmesine yapıştırın (önce update_v10.sql).
--  P6 silinmeden önce sipariş ve rezervasyon kayıtları P5'e taşınır (Kazanç Defteri bozulmaz).
--  Birden fazla kez çalıştırılabilir.
-- =====================================================================
SET NAMES utf8mb4;

SET @p5 = (SELECT id FROM cafe_tables WHERE table_code = 'P5');
SET @p6 = (SELECT id FROM cafe_tables WHERE table_code = 'P6');

UPDATE `table_orders` SET `table_id` = @p5 WHERE `table_id` = @p6 AND @p5 IS NOT NULL;
UPDATE `reservations` SET `table_id` = @p5 WHERE `table_id` = @p6 AND @p5 IS NOT NULL;

-- Taşınan canlı durum: açık hesap ya da oturan misafir varsa dolu, bekleyen rezervasyon varsa rezerve
UPDATE `cafe_tables` t
  JOIN (SELECT `status` FROM `cafe_tables` WHERE `id` = @p6) old
   SET t.`status` = IF(t.`status` = 'occupied' OR old.`status` = 'occupied', 'occupied',
                    IF(t.`status` = 'reserved' OR old.`status` = 'reserved', 'reserved', 'available'))
 WHERE t.`id` = @p5;

-- Yeni yer: eski P5 (712,179) ile P6 (787,264) noktalarının ortası
UPDATE `cafe_tables` SET `table_name` = 'Koltuk Köşesi', `capacity` = 6, `pos_x` = 750, `pos_y` = 222,
       `description` = 'Mavi kanepe ve iki sarı berjer bir arada; lambader ışığında altı kişiye kadar rahat bir oturma köşesi.'
 WHERE `id` = @p5;

DELETE FROM `cafe_tables` WHERE `id` = @p6 AND @p5 IS NOT NULL;
