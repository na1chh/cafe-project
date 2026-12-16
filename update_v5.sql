-- Farenin Evi v5: mevcut veritabanını silmeden güncelleme (önce update_menu.sql çalıştırılmalı)

-- 1) 18 masanın konumu: pos_x = left% x 12, pos_y = top% x 7.5 (floorplan-2d üzerindeki masa merkezleri)
UPDATE cafe_tables SET pos_x = 210, pos_y = 218 WHERE table_code = 'P1';
UPDATE cafe_tables SET pos_x = 210, pos_y = 323 WHERE table_code = 'P2';
UPDATE cafe_tables SET pos_x = 210, pos_y = 431 WHERE table_code = 'P3';
UPDATE cafe_tables SET pos_x = 786, pos_y = 653 WHERE table_code = 'P4';
UPDATE cafe_tables SET pos_x = 444, pos_y = 401 WHERE table_code = 'S1';
UPDATE cafe_tables SET pos_x = 598, pos_y = 401 WHERE table_code = 'S2';
UPDATE cafe_tables SET pos_x = 598, pos_y = 506 WHERE table_code = 'S3';
UPDATE cafe_tables SET pos_x = 750, pos_y = 409 WHERE table_code = 'S4';
UPDATE cafe_tables SET pos_x = 750, pos_y = 514 WHERE table_code = 'S5';
UPDATE cafe_tables SET pos_x = 654, pos_y = 304 WHERE table_code = 'S6';
UPDATE cafe_tables SET pos_x = 966, pos_y = 233 WHERE table_code = 'L1';
UPDATE cafe_tables SET pos_x = 966, pos_y = 356 WHERE table_code = 'L2';
UPDATE cafe_tables SET pos_x = 966, pos_y = 488 WHERE table_code = 'L3';
UPDATE cafe_tables SET pos_x = 966, pos_y = 615 WHERE table_code = 'L4';
UPDATE cafe_tables SET pos_x = 210, pos_y = 559 WHERE table_code = 'B1';
UPDATE cafe_tables SET pos_x = 402, pos_y = 559 WHERE table_code = 'B2';
UPDATE cafe_tables SET pos_x = 210, pos_y = 638 WHERE table_code = 'B3';
UPDATE cafe_tables SET pos_x = 402, pos_y = 638 WHERE table_code = 'B4';

-- 2) Eski marka adı kalmışsa
UPDATE users SET full_name = 'Farenin Evi Yönetim' WHERE full_name LIKE 'Atelier%';

-- 3) Canlı sayaçlar ve "Haftanın Gözdesi" için örnek kapanmış siparişler (bugün ve son 3 gün)
INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'S1'), NULL, 'Mert', NULL, 530.00, 'closed', NOW() - INTERVAL 28 MINUTE);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 1, 2, 155.00), (LAST_INSERT_ID(), 11, 1, 220.00);

INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'L2'), NULL, 'Selin', NULL, 395.00, 'closed', NOW() - INTERVAL 21 MINUTE);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 5, 1, 175.00), (LAST_INSERT_ID(), 11, 1, 220.00);

INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'S5'), NULL, 'Zeynep', NULL, 415.00, 'closed', NOW() - INTERVAL 14 MINUTE);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 1, 1, 155.00), (LAST_INSERT_ID(), 7, 1, 165.00), (LAST_INSERT_ID(), 17, 1, 95.00);

INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'P1'), NULL, 'Can', NULL, 505.00, 'closed', NOW() - INTERVAL 1 DAY);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 3, 2, 145.00), (LAST_INSERT_ID(), 13, 1, 215.00);

INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'B1'), NULL, 'Deniz', NULL, 905.00, 'closed', NOW() - INTERVAL 2 DAY);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 1, 3, 155.00), (LAST_INSERT_ID(), 11, 2, 220.00);

INSERT INTO table_orders (table_id, user_id, customer_name, order_note, total_amount, status, created_at)
VALUES ((SELECT id FROM cafe_tables WHERE table_code = 'S6'), NULL, 'Ayşe', NULL, 535.00, 'closed', NOW() - INTERVAL 3 DAY);
INSERT INTO table_order_items (table_order_id, menu_item_id, quantity, unit_price)
VALUES (LAST_INSERT_ID(), 7, 2, 165.00), (LAST_INSERT_ID(), 12, 1, 205.00);
