-- =========================================================
-- Kangema High School — Phase 10 Migration
-- Assignments module: teachers upload assignment PDFs that
-- students can search by year, term and subject.
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase10.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  subject VARCHAR(100) NOT NULL,
  year SMALLINT NOT NULL,
  term TINYINT NOT NULL DEFAULT 1,
  description VARCHAR(500) DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,
  uploaded_by INT DEFAULT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_asgn_year_term (year, term),
  INDEX idx_asgn_subject (subject),
  INDEX idx_asgn_status (status),
  CONSTRAINT fk_asgn_uploader FOREIGN KEY (uploaded_by)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;