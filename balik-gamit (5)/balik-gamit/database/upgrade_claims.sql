-- Upgrade an EXISTING Balik-Gamit database to add claims (no data is erased).
-- Run in phpMyAdmin: select the balik_gamit database, open the SQL tab, paste, Go.
USE balik_gamit;

ALTER TABLE items ADD COLUMN share_contact TINYINT(1) NOT NULL DEFAULT 0 AFTER image;

CREATE TABLE IF NOT EXISTS claims (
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

-- If your users/items tables use a different column type than INT UNSIGNED for id,
-- change item_id / claimant_id / reviewed_by above to match, or the foreign keys will fail.
