-- Farenin Evi: mevcut veritabanını silmeden marka güncellemesi (phpMyAdmin > SQL sekmesi).
-- İkinci kez çalıştırılabilir. Şifreler değişmez.
SET NAMES utf8mb4;
UPDATE users SET full_name = 'Farenin Evi Yönetim' WHERE role = 'admin' AND (full_name LIKE 'Pinh%' OR full_name LIKE 'Atelier%');
UPDATE users SET email = REPLACE(email, '@pinhankahve.com', '@fareninevi.com') WHERE email LIKE '%@pinhankahve.com';
UPDATE users SET email = REPLACE(email, '@ateliercafe.com', '@fareninevi.com') WHERE email = 'admin@ateliercafe.com';
UPDATE menu_items SET name = REPLACE(name, 'Pinhân', 'Farenin Evi'), description = REPLACE(description, 'Pinhân', 'Farenin Evi') WHERE name LIKE '%Pinh%' OR description LIKE '%Pinh%';
