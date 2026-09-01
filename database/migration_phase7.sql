-- =========================================================
-- Kangema High School — Phase 7 Migration
-- Page-visit tracking for the admin traffic graph.
--
-- One row per public page view; the tracker runs from
-- includes/header.php on every public-facing page.
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase7.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS page_visits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page VARCHAR(80) NOT NULL,               -- e.g. "index.php", "about.php"
  path VARCHAR(255) NOT NULL DEFAULT '',   -- full request URI including query string
  visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pv_page (page),
  INDEX idx_pv_date (visited_at)
) ENGINE=InnoDB;