-- =========================================================
-- Kangema High School — Phase 9 Migration
-- Newsletter dispatch log tables.
--
-- A "dispatch" is one bulk run to all active subscribers; each
-- recipient outcome is recorded so admins can audit what was sent.
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase9.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS newsletter_dispatches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(240) NOT NULL,
  sender VARCHAR(120) NOT NULL DEFAULT '',
  recipient_count INT NOT NULL DEFAULT 0,
  sent_count INT NOT NULL DEFAULT 0,
  failed_count INT NOT NULL DEFAULT 0,
  dispatched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_nd_date (dispatched_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS newsletter_dispatch_recipients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dispatch_id INT NOT NULL,
  email VARCHAR(150) NOT NULL,
  status ENUM('sent','failed') NOT NULL,
  INDEX idx_ndr_dispatch (dispatch_id),
  CONSTRAINT fk_ndr_dispatch FOREIGN KEY (dispatch_id)
    REFERENCES newsletter_dispatches (id) ON DELETE CASCADE
) ENGINE=InnoDB;