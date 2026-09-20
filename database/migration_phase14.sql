-- =========================================================
-- Kangema High School — Phase 14 Migration
-- Centre-managed class list (Form + Stream) for attendance.
-- Super admin defines the classes that the school uses, e.g.
-- "Form 1" (no stream) or "Form 2 East". Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase14.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS attendance_classes (
  id         INT NOT NULL AUTO_INCREMENT,
  form       TINYINT UNSIGNED NOT NULL,
  stream     VARCHAR(40)     DEFAULT NULL,
  is_active  TINYINT(1)      NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_class (form, stream),
  KEY idx_class_form (form)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;