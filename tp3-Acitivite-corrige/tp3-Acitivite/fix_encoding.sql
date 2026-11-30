SET NAMES utf8mb4;
UPDATE products SET name = CONCAT('Clavier m', UNHEX('C3A9'), 'canique') WHERE id = 1;
UPDATE products SET name = CONCAT(UNHEX('C389'), 'cran 24 pouces') WHERE id = 3;
UPDATE products SET name = CONCAT('Sac ', UNHEX('C3A0'), ' dos') WHERE id = 6;
