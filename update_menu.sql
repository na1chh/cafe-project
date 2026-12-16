-- Farenin Evi yeni menü: mevcut veritabanını silmeden güncelleme (phpMyAdmin > SQL sekmesi).
-- Kullanıcılar, masalar, rezervasyonlar ve mesajlar korunur. İkinci kez çalıştırılabilir.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Eski menü şeması mı? (ürün numaraları yalnızca bu durumda taşınır)
SET @eski := (SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'category' AND COLUMN_TYPE LIKE '%Artizan%');

ALTER TABLE `menu_items` ADD COLUMN IF NOT EXISTS `options` VARCHAR(255) DEFAULT NULL;
ALTER TABLE `table_order_items` ADD COLUMN IF NOT EXISTS `variant` VARCHAR(60) DEFAULT NULL;
ALTER TABLE `reservation_orders` ADD COLUMN IF NOT EXISTS `variant` VARCHAR(60) DEFAULT NULL;

-- Menüden kalkan ürünlerin sipariş satırları silinir, numarası değişenler taşınır (7>6, 8>7, 14>17)
DELETE FROM `table_order_items`  WHERE @eski > 0 AND (menu_item_id IN (4,6,9,10) OR menu_item_id > 14);
DELETE FROM `reservation_orders` WHERE @eski > 0 AND (menu_item_id IN (4,6,9,10) OR menu_item_id > 14);
UPDATE `table_order_items`  SET menu_item_id = CASE menu_item_id WHEN 7 THEN 6 WHEN 8 THEN 7 WHEN 14 THEN 17 ELSE menu_item_id END WHERE @eski > 0;
UPDATE `reservation_orders` SET menu_item_id = CASE menu_item_id WHEN 7 THEN 6 WHEN 8 THEN 7 WHEN 14 THEN 17 ELSE menu_item_id END WHERE @eski > 0;

ALTER TABLE `menu_items` MODIFY `category` VARCHAR(60) NOT NULL;
DELETE FROM `menu_items`;

INSERT INTO `menu_items`
(`id`,`category`,`name`,`origin_or_tag`,`tasting_notes`,`description`,`pairing_tip`,`price`,`roast_intensity`,`temp_type`,`is_barista_pick`,`is_available`) VALUES
(1,'İmza & Klasik Kahveler','Farenin Evi Flat White','Brezilya Cerrado & Etiyopya Sidamo harmanı','Kavrulmuş fındık, sütlü çikolata, kırmızı elma','Kapıyı açtığımız ilk gün tahtaya yazdığımız kahve. Çift ristretto, ince dokulu süt ve ağızda yavaşça açılan fındık tadı. Sütü 58 derecede bırakıyoruz; şekeri kendiliğinden ortaya çıkıyor.','Antep Fıstıklı Kruvasan ile: tereyağı, fındık notasını uzatır.',155.00,'balanced','hot',1,1),
(2,'İmza & Klasik Kahveler','Tonka Latte','Brezilya Cerrado, tonka çekirdekli ev şurubu','Vanilya, badem, sıcak karamel','Tonka çekirdeğini rendeleyip şeker kamışıyla iki saat kısık ateşte demliyoruz. Ortaya vanilyayı andıran ama ondan daha derin bir koku çıkıyor. Yumuşak içimi sevenlerin kahvesi.','Deniz Tuzlu Kurabiye ile: tuz, şurubun tatlılığını dengeler.',170.00,'soft','hot',0,1),
(3,'İmza & Klasik Kahveler','Kakuleli Cortado','Guatemala Huehuetenango','Bitter kakao, kakule, yanık şeker','Eşit ölçüde espresso ve ılık süt, üzerine havanda o an dövülmüş kakule. Güneydoğu''nun mırra sofralarından aklımızda kalan bir koku, küçük bir bardağa sığdı.','Espresso Tiramisu ile: kakao kakaoyu tanır.',145.00,'strong','hot',1,1),
(4,'İmza & Klasik Kahveler','Pencere Önü Americano','Brezilya & Kolombiya harmanı · Sıcak veya Buzlu','Kavrulmuş badem, bitter çikolata, temiz bitiş','Çift shot taze espresso ve yumuşak içimli su. Acele etmeden pencere kenarında yudumlamak için dengeli, berrak ve her saate yakışan bir klasik.','Farenin Tarçınlı & Cevizli Kurabiyesi ile: tarçın, kavrum notasını tamamlar.',130.00,'balanced','hot',0,1),
(5,'Demleme & Soğuk Kahve','V60 Etiyopya Yirgacheffe','Etiyopya Yirgacheffe, 2.050 m, yıkanmış','Yasemin, bergamot, beyaz şeftali','Çiçek kokusunu fincana taşıyan bir çekirdek. 15 gram kahve, 250 gram su ve 2 dakika 45 saniye. Soğudukça şeftali öne çıkar; bu yüzden son yudumu saklayın.','San Sebastian Cheesecake ile: ferah asit, kremayı hafifletir.',175.00,'soft','hot',1,1),
(6,'Demleme & Soğuk Kahve','AeroPress Sumatra Mandheling','Endonezya Sumatra, ıslak soyma','Sedir, siyah çikolata, baharat','Toprağı, yağmuru ve ormanı andıran, düşük asitli bir kahve. Kısa sürede basınçla demliyoruz; gövdesi neredeyse espresso kadar yoğun, bitişi uzun ve sakin.','Deniz Tuzlu Kurabiye ile: bitter çikolata, sedir notasını çağırır.',180.00,'strong','hot',0,1),
(7,'Demleme & Soğuk Kahve','18 Saat Cold Brew','Brezilya & Sumatra harmanı, soğuk demleme','Kakao, pekmez, ceviz','Akşam kapanışta demlenmeye bırakıyor, ertesi öğlen süzüyoruz. Isı görmediği için acılaşmıyor; geriye koyu, yuvarlak ve neredeyse şeker eklenmiş gibi bir tat kalıyor.','Espresso Tiramisu ile: aynı kakaonun iki hâli.',165.00,'strong','cold',1,1),
(8,'Sıcak & Bitkisel Seçkiler','Seremoni Matcha Latte','Japonya Uji, seremoni sınıfı · Sıcak veya Buzlu','Taze yeşil yaprak, kremamsı süt, hafif tatlılık','Bambu çırpıcıyla sıcak suda açılan parlak yeşil matcha, ipeksi sütle buluşuyor. Kahveye sakin bir mola vermek isteyenlerin gözdesi.','Bahçe Çilekli Pasta ile: çilek ve matcha dengesi çok ferah.',175.00,'none','hot',1,1),
(9,'Sıcak & Bitkisel Seçkiler','Kadife Belçika Sıcak Çikolata','%70 Belçika bitter çikolata, sıcak süt','Yoğun kakao, sıcak vanilya, ince tarçın','Toz karışım değil, gerçek kuvertür çikolatayı sıcak sütle ağır ağır eritiyoruz. Yağmurlu günlerde elleri ısıtan yoğun ve kadifemsi bir kupa.','Bal & Meyveli Bulut Pankek ile: tatlı bir kış molası.',160.00,'none','hot',0,1),
(10,'Sıcak & Bitkisel Seçkiler','Bahçeden Bitki Çayı','Seçenekler: Papatya & Melisa · Ihlamur & Tarçın · Adaçayı & Kuru Limon · Hibiskus & Kuşburnu','Çiçeksi, dingindirici, doğal aroma','Mevsiminde kurutulmuş bütün yaprak ve çiçeklerden, cam demlikte taze demlenir. Sipariş verirken dilediğiniz karışımı seçebilirsiniz.','Fırından Mevsim Tartı ile: hafif ve huzurlu bir eşlikçi.',115.00,'none','hot',0,1),
(11,'Fırından Tatlılar & Eşlikçiler','San Sebastian Cheesecake','Her sabah fırından, günlük','Yanık karamel, krema, vanilya','Üstü bilerek yanık, ortası bilerek akışkan. 240 derecede 26 dakika, sonra dört saat sabır. Öğleden sonraya çoğu zaman kalmıyor.','V60 Etiyopya Yirgacheffe ile: çiçeksi asit, kremayı dengeler.',220.00,'none','none',1,1),
(12,'Fırından Tatlılar & Eşlikçiler','Antep Fıstıklı Kruvasan','72 saat dinlenen hamur','Antep fıstığı, tereyağı, deniz tuzu','Üç gün dinlenen hamur, yirmi yedi kat. İçine şekerini kısık tuttuğumuz fıstık kreması sıkıyoruz. Kırıntısı bol; çatal istemek ayıp değil.','Farenin Evi Flat White ile: fındık ve fıstık aynı dili konuşur.',205.00,'none','none',0,1),
(13,'Fırından Tatlılar & Eşlikçiler','Espresso Tiramisu','Doppio ile ıslatılmış kedidili','Mascarpone, ham kakao, espresso','Likör kullanmıyoruz; bütün işi taze çekilmiş doppio görüyor. Kakaoyu servisten hemen önce eliyoruz ki nemlenmesin.','Kakuleli Cortado ile: baharat, mascarponeyi uyandırır.',215.00,'none','none',1,1),
(14,'Fırından Tatlılar & Eşlikçiler','Bahçe Çilekli Pasta','Günlük pandispanya, taze mevsim çileği','Taze çilek, hafif vanilya kreması, yumuşak kek','Şekerini hafif tuttuğumuz bulut gibi pandispanya katları arasında taze çilek dilimleri ve ev yapımı pastacı kreması.','Seremoni Matcha Latte ile: taze meyve notalarını öne çıkarır.',210.00,'none','none',1,1),
(15,'Fırından Tatlılar & Eşlikçiler','Fırından Mevsim Tartı','Seçenekler: Ekşi Vişneli · Taze Çilekli · Tarçınlı Elmalı','Tereyağlı kıtır hamur, mevsim meyvesi','İncecik tereyağlı tart tabanı ve fırında karamelize olmuş meyve dolgusu. Sipariş verirken vişneli, çilekli veya tarçınlı elmalı seçeneklerinden birini seçebilirsiniz.','Bahçeden Bitki Çayı ile: meyve ve bitki uyumu.',195.00,'none','none',0,1),
(16,'Fırından Tatlılar & Eşlikçiler','Bal & Meyveli Bulut Pankek','Siparişe özel taze döküm · 3 katlı','Çiçek balı, tereyağı, taze çilek ve yaban mersini','Sipariş geldiği an tavada pişen üç katlı puf pankekler; üzerinde eriyen tereyağı, doğal çiçek balı ve taze meyvelerle gelir.','Farenin Evi Flat White ile: keyifli bir hafta sonu klasiği.',225.00,'none','none',0,1),
(17,'Fırından Tatlılar & Eşlikçiler','Deniz Tuzlu Kurabiye','%70 bitter çikolata, Ayvalık tuzu','Bitter çikolata, yanık tereyağı, deniz tuzu','Tereyağını fındık kokusu çıkana kadar yakıyor, hamuru bir gece dinlendiriyoruz. Kenarı çıtır, ortası yumuşak, üstü belli belirsiz tuzlu.','AeroPress Sumatra Mandheling ile: gövdeli kahve ister.',95.00,'none','none',0,1),
(18,'Fırından Tatlılar & Eşlikçiler','Farenin Tarçınlı & Cevizli Kurabiyesi','Kavrulmuş ceviz, Seylan tarçını','Esmer şeker, tarçın, çıtır ceviz','Fırından çıktığı an bütün kafeyi saran o sıcak tarçın kokusunun sebebi. İçi yumuşak, cevizleri iri doğranmış ev yapımı kurabiye.','Pencere Önü Americano ile: sade kahveye sıcak baharat eşliği.',90.00,'none','none',0,1);

UPDATE `menu_items` SET `options` = 'Papatya & Melisa|Ihlamur & Tarçın|Adaçayı & Kuru Limon|Hibiskus & Kuşburnu' WHERE id = 10;
UPDATE `menu_items` SET `options` = 'Ekşi Vişneli|Taze Çilekli|Tarçınlı Elmalı' WHERE id = 15;

ALTER TABLE `menu_items` MODIFY `category` ENUM('İmza & Klasik Kahveler','Demleme & Soğuk Kahve','Sıcak & Bitkisel Seçkiler','Fırından Tatlılar & Eşlikçiler') NOT NULL;
ALTER TABLE `menu_items` AUTO_INCREMENT = 19;

SET FOREIGN_KEY_CHECKS = 1;
