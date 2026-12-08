-- Balik-Gamit: full schema for a FRESH install (includes the claims feature).
-- WARNING: importing this erases existing data. To keep data, run upgrade_claims.sql instead.
CREATE DATABASE IF NOT EXISTS balik_gamit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE balik_gamit;

DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  id_number     VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  contact       VARCHAR(30)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  status        ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  category_id   INT UNSIGNED NOT NULL,
  type          ENUM('lost','found') NOT NULL,
  title         VARCHAR(100) NOT NULL,
  description   TEXT NOT NULL,
  location      VARCHAR(150) NOT NULL,
  item_date     DATE NOT NULL,
  image         VARCHAR(100) NULL,
  share_contact TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('open','claimed') NOT NULL DEFAULT 'open',
  verification  ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_remarks VARCHAR(255) NULL,
  verified_by   INT UNSIGNED NULL,
  verified_at   DATETIME NULL,
  revision      INT UNSIGNED NOT NULL DEFAULT 0,
  claimed_by    INT UNSIGNED NULL,
  claimed_at    DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_items_browse (verification, status, type),
  CONSTRAINT fk_items_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_items_verifier FOREIGN KEY (verified_by) REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_items_claimer  FOREIGN KEY (claimed_by)  REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE claims (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id          INT UNSIGNED NOT NULL,
  claimant_id      INT UNSIGNED NOT NULL,
  message          VARCHAR(500) NOT NULL,
  status           ENUM('pending','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  admin_note       VARCHAR(300) NULL,
  reviewed_by      INT UNSIGNED NULL,
  reviewed_at      DATETIME NULL,
  seen_by_claimant TINYINT(1) NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_claims_item (item_id, status),
  KEY idx_claims_claimant (claimant_id, status),
  CONSTRAINT fk_claims_item     FOREIGN KEY (item_id)     REFERENCES items(id) ON DELETE CASCADE,
  CONSTRAINT fk_claims_claimant FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_claims_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO categories (name) VALUES
  ('Wallet'),('Phone'),('Bag'),('ID card'),('Keys'),('Electronics'),('Clothing'),('Books'),('Other');

-- Demo accounts: admin123 / user12345. Change or delete before real use.
INSERT INTO users (full_name, id_number, email, contact, password_hash, role) VALUES
  ('Admin User', 'ADMIN-001', 'admin@balikgamit.test', '09170000001', '$2y$10$YjcSrQJxNnU7g2UUBHM3pOIaZ1AKONVCZCSOy6GKHe/P8pN2sp3Yq', 'admin'),
  ('Demo User',  'STU-0001',  'user@balikgamit.test',  '09170000002', '$2y$10$pU25npxC7WtsJRSoBJUPaO9c33nIj8hhaj3v0a5hCHRTt3yuWiIky',  'user');
