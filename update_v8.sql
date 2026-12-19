-- =====================================================================
--  FARE'NIN EVI  |  v8: yenilenen krokiye göre 8 masanın yeri ve marka yazımı
--  phpMyAdmin'de atelier_cafe_db seçiliyken SQL sekmesinde çalıştırın (önce update_v7.sql).
--  Silmez ve tekrar çalıştırılabilir: id'ler, rezervasyonlar, siparişler ve canlı durum aynı kalır.
-- =====================================================================
SET NAMES utf8mb4;
UPDATE `cafe_tables` SET `table_name` = 'Pencere Barı Sol', `capacity` = 2, `pos_x` = 540, `pos_y` = 136, `description` = 'Üst pencerenin önündeki uzun barda sol taraftaki tabureler. Sokağı karşıdan görür.' WHERE `id` = 3;
UPDATE `cafe_tables` SET `table_name` = 'Pencere Barı Sağ', `capacity` = 2, `pos_x` = 659, `pos_y` = 136, `description` = 'Üst pencerenin önündeki uzun barda sağ taraftaki tabureler. Yan yana uzun uzun konuşmak için.' WHERE `id` = 4;
UPDATE `cafe_tables` SET `table_name` = 'Koltuk Köşesi Üst', `capacity` = 2, `pos_x` = 712, `pos_y` = 179, `description` = 'Mavi kanepenin yanındaki sarı berjer; lambader ışığında rahat bir ikili köşe.' WHERE `id` = 5;
UPDATE `cafe_tables` SET `table_name` = 'Koltuk Köşesi Alt', `capacity` = 2, `pos_x` = 787, `pos_y` = 264, `description` = 'Kilimin ucundaki sarı berjer. Bir fincan ve bir defter yeter.' WHERE `id` = 6;
UPDATE `cafe_tables` SET `table_name` = 'Bar Taburesi Alt', `capacity` = 2, `pos_x` = 652, `pos_y` = 448, `description` = 'Demleme barının altında iki tabure. Pasta vitrini hemen yanınızda.' WHERE `id` = 11;
UPDATE `cafe_tables` SET `table_name` = 'Bar Taburesi Üst', `capacity` = 2, `pos_x` = 666, `pos_y` = 323, `description` = 'Demleme barının sağında iki tabure. Fare''yi izlemek serbest.' WHERE `id` = 16;
UPDATE `cafe_tables` SET `table_name` = 'Kütüphane Köşesi', `capacity` = 4, `pos_x` = 371, `pos_y` = 378, `description` = 'Kitap rafları ve iki lambanın arasında, kilim üstünde dört kişilik masa. Evdeki okuma köşeniz gibi.' WHERE `id` = 19;
UPDATE `cafe_tables` SET `table_name` = 'Kırmızı Koltuklar', `capacity` = 4, `pos_x` = 450, `pos_y` = 551, `description` = 'Alt pencerenin yanında geniş kırmızı kanepe, iki berjer ve sehpa. Uzun oturmalar için.' WHERE `id` = 20;

UPDATE `users` SET `full_name` = REPLACE(`full_name`, 'Farenin', 'Fare''nin') WHERE `role` = 'admin';
UPDATE `menu_items` SET
  `name` = REPLACE(`name`, 'Farenin', 'Fare''nin'),
  `description` = REPLACE(`description`, 'Farenin', 'Fare''nin'),
  `pairing_tip` = REPLACE(`pairing_tip`, 'Farenin', 'Fare''nin');
