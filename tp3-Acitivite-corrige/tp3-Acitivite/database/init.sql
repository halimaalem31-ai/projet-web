CREATE DATABASE IF NOT EXISTS sqli_lab CHARACTER SET utf8mb4;
USE sqli_lab;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  department VARCHAR(100) NOT NULL
);

INSERT INTO students (name, email, department) VALUES
('Ahmed Benali','ahmed@example.test','Cybersecurity'),
('Sara Mansouri','sara@example.test','Software Engineering'),
('Yacine Bouziane','yacine@example.test','Cybersecurity');

-- ===== Activité 4 : authentification =====
-- Version vulnérable : mots de passe EN CLAIR (comptes fictifs, démo uniquement)
CREATE TABLE users_plain (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(100) NOT NULL
);
INSERT INTO users_plain (username, password) VALUES
('admin','admin123'),
('sara','sara2024'),
('yacine','yacine2024');

-- Version corrigée : mots de passe HACHÉS (bcrypt via password_hash)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);
INSERT INTO users (username, password_hash) VALUES
('admin','$2y$10$aBsCiUYXe50a3srJ.pvnF.hbBqlfny0L7/oLVhWXxmb4yCDaKtHlW'),
('sara','$2y$10$yGC5uyZkZtNzNHXl7GcNfeOBftEo3KlmJ.I0vNDioDq0n/sGpRqmW'),
('yacine','$2y$10$y4pBPyCTI4P6U5jw5S2Ig.Ezdy1pzvatHTeOThw.Xkr/yBgqKlcMG');

-- ===== Activité 5 : UNION =====
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  category_id INT NOT NULL
);
INSERT INTO products (name, price, category_id) VALUES
('Clavier mécanique', 59.90, 1),
('Souris sans fil',   24.50, 1),
('Écran 24 pouces',  149.00, 1),
('Cahier A4',          3.20, 2),
('Stylo bleu',         1.10, 2),
('Sac à dos',         39.00, 3);

-- Utilisateur applicatif : moindre privilège (lecture seule)
CREATE USER IF NOT EXISTS 'lab_user'@'%' IDENTIFIED BY 'lab_pass';
GRANT SELECT ON sqli_lab.* TO 'lab_user'@'%';
FLUSH PRIVILEGES;
