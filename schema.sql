-- ============================================================
--  GEST'IMMO — Schéma de la base d'articles
--  (exécuté automatiquement par install.php — ou à importer
--   manuellement dans phpMyAdmin OVH si tu préfères)
-- ============================================================

CREATE TABLE IF NOT EXISTS admins (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(80)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(200) NOT NULL UNIQUE,
  title            VARCHAR(255) NOT NULL,
  excerpt          VARCHAR(500) NOT NULL DEFAULT '',
  body             MEDIUMTEXT   NOT NULL,
  cover_image      VARCHAR(255) DEFAULT NULL,
  cover_alt        VARCHAR(255) DEFAULT NULL,
  author           VARCHAR(120) NOT NULL DEFAULT '',
  category         VARCHAR(80)  NOT NULL DEFAULT '',
  meta_title       VARCHAR(255) DEFAULT NULL,
  meta_description VARCHAR(320) DEFAULT NULL,
  status           ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at       DATETIME     NOT NULL,
  updated_at       DATETIME     NOT NULL,
  published_at     DATETIME     DEFAULT NULL,
  INDEX idx_status_pub (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
