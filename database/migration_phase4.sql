-- =========================================================
-- Kangema High School — Phase 4 Migration
-- Alumni accounts & stories:
--   * 'alumni' role so approved alumni can sign in
--   * alumni applications track status + linked user account
--   * alumni_stories: ONE story per alumni, school-reviewed
--     before it is published.
--
-- Apply to an EXISTING install (fresh installs already get all
-- of this from schema.sql + seed.sql). Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase4.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------
-- Alumni login role
-- ---------------------------------------------------------
INSERT INTO roles (name, description) VALUES
('alumni', 'Approved alumni who can write and edit their own story')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- ---------------------------------------------------------
-- Alumni applications: status pending -> approved -> (login).
-- user_id links to users() once an account is granted.
-- NOTE: alumni had no rows at migration time, so the table is
-- rebuilt cleanly rather than ALTERed.
-- ---------------------------------------------------------
DROP TABLE IF EXISTS alumni;
CREATE TABLE alumni (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  graduation_year INT DEFAULT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  user_id INT DEFAULT NULL,                        -- set when account is granted
  applied_note TEXT,                               -- optional message on application
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alumni_email (email),
  UNIQUE KEY uq_alumni_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_alumni_status (status)
) ENGINE=InnoDB;

-- One alumni story per approved alumnus (UNIQUE alumni_id).
CREATE TABLE IF NOT EXISTS alumni_stories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumni_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  photo_path VARCHAR(255) DEFAULT NULL,
  status ENUM('draft','submitted','published','rejected') NOT NULL DEFAULT 'draft',
  review_note VARCHAR(255) DEFAULT NULL,           -- school feedback on a rejection
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alumni_story (alumni_id),          -- hard limit: one story per alumni
  FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
  INDEX idx_story_status (status)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;