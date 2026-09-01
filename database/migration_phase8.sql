-- =========================================================
-- Kangema High School — Phase 8 Migration
-- Newsletter subscribers captured from the homepage popup.
--
-- One row per subscribed email. Subscribed emails are excluded
-- from the popup so a returning visitor never sees it again.
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase8.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ns_email (email),
  INDEX idx_ns_active (is_active)
) ENGINE=InnoDB;