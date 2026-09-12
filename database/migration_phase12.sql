-- =========================================================
-- Kangema High School — Phase 12 Migration
-- Lesson plans: teachers draft formatted lesson plans with a
-- rich-text body (bold, italic, font sizes, colours, lists,
-- links, etc.). Private to the author unless published.
-- Safe to re-run (table created with IF NOT EXISTS).
--
--   mysql -u root kangema_highschool < database/migration_phase12.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS lesson_plans (
  id           INT NOT NULL AUTO_INCREMENT,
  teacher_id   INT NOT NULL,
  title        VARCHAR(200) NOT NULL,
  subject      VARCHAR(100) NOT NULL,
  topic        VARCHAR(200) DEFAULT NULL,
  class_label  VARCHAR(80)  DEFAULT NULL,
  lesson_date  DATE DEFAULT NULL,
  duration_min SMALLINT UNSIGNED DEFAULT NULL,
  content      MEDIUMTEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lp_teacher (teacher_id),
  KEY idx_lp_subject (subject),
  KEY idx_lp_pub    (is_published),
  CONSTRAINT fk_lp_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;