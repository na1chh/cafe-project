-- v9: masa açıklamalarındaki "Barista" sözcüğü "Fare" oldu (yalnız veri, şema değişmez).
SET NAMES utf8mb4;
UPDATE `cafe_tables` SET `description` = REPLACE(`description`, 'Baristayı', 'Fare''yi');
