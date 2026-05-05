-- Schéma base de données Moulinette ASKIL
-- Exécuter dans phpMyAdmin sur la base "matrice"

USE `matrice`;

CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(50) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `nom`            VARCHAR(100) NOT NULL,
  `slug`           VARCHAR(100) UNIQUE NOT NULL,
  `accueil_fichier` VARCHAR(150) DEFAULT NULL,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `matrices` (
  `id`                  INT AUTO_INCREMENT PRIMARY KEY,
  `client_id`           INT NOT NULL,
  `nom`                 VARCHAR(100) NOT NULL,
  `bandeau_description` TEXT NOT NULL,
  `script_js`           LONGTEXT NOT NULL,
  `nom_fichier`         VARCHAR(150) NOT NULL,
  `date_creation`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
