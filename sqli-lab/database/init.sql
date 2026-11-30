-- Données exclusivement fictives. Réinitialisation : docker compose down -v && docker compose up --build
DROP DATABASE IF EXISTS sqli_lab;
CREATE DATABASE sqli_lab CHARACTER SET utf8mb4;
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

-- 'password' = mot de passe en clair (démonstration vulnérable uniquement)
-- 'password_hash' = bcrypt (version corrigée)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(100) NOT NULL,
  password_hash VARCHAR(100) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'user'
);
INSERT INTO users (username, password, password_hash, role) VALUES
('admin','Admin#2026','$2b$10$BmJr.azVvjpYm5zkx/nrwuU1b2JqangQgrYz5WoIOZEra48SCHVM6','admin'),
('ahmed','ahmed123','$2b$10$wdbJVPoTzQN6nfw7djW37OkyVt0Ag2nb8hn3BepPTiilUrp9ZbIfq','user'),
('sara','sara123','$2b$10$VK1yojrge0MWTJjQo6IDReSLRITtAJhTfTaDy.ZBhs6CxQQ11KPoi','user');

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  category_id INT NOT NULL
);
INSERT INTO products (name, price, category_id) VALUES
('Clavier mécanique', 59.90, 1),
('Souris sans fil', 24.50, 1),
('Écran 24 pouces', 139.00, 1),
('Cahier A4', 3.20, 2),
('Stylo bleu', 1.10, 2),
('Sac à dos', 45.00, 3);

-- Table fictive servant de cible aux démonstrations UNION
CREATE TABLE lab_secrets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(100) NOT NULL,
  value VARCHAR(100) NOT NULL
);
INSERT INTO lab_secrets (label, value) VALUES
('flag_1','FLAG{donnee_fictive_1}'),
('flag_2','FLAG{donnee_fictive_2}');

-- Moindre privilège : lecture seule, aucune écriture, aucun DDL
CREATE USER IF NOT EXISTS 'lab_user'@'%' IDENTIFIED BY 'lab_pass';
GRANT SELECT ON sqli_lab.* TO 'lab_user'@'%';
FLUSH PRIVILEGES;