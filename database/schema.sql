-- ============================================================
--  CMS Custom — Schéma BDD MVP
--  Fichier : database/schema.sql
--  Créé le : 2025
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Table : pages
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pages` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `title`       VARCHAR(255) NOT NULL,
  `slug`        VARCHAR(255) NOT NULL UNIQUE,
  `status`      ENUM('draft','published') DEFAULT 'draft',
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : sections  (blocs/modules rattachés à une page)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sections` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `page_id`      INT NOT NULL,
  `module`       VARCHAR(100) NOT NULL,
  `content_json` JSON,
  `sort_order`   INT DEFAULT 0,
  `status`       ENUM('active','hidden') DEFAULT 'active',
  FOREIGN KEY (`page_id`) REFERENCES `pages`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : media
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `media` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `filename`    VARCHAR(255) NOT NULL,
  `filepath`    VARCHAR(500) NOT NULL,
  `mime_type`   VARCHAR(100),
  `size`        INT,
  `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : users  (admin uniquement pour le MVP)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `email`      VARCHAR(255) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','editor') DEFAULT 'admin',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : settings  (clés / valeurs globales)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `key_name`  VARCHAR(100) PRIMARY KEY,
  `value`     TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Données initiales : settings par défaut
-- ------------------------------------------------------------
INSERT IGNORE INTO `settings` (`key_name`, `value`) VALUES
  ('site_name',        'Mon Site'),
  ('site_description', ''),
  ('admin_email',      'admin@example.com'),
  ('theme',            'default');

SET FOREIGN_KEY_CHECKS = 1;
