-- =========================================================
-- Kangema High School — Phase 15 Migration
-- Partition teacher records out of the general users table.
-- teacher_profiles holds teacher-only facts (designation, staff
-- number). Class assignments live beside the attendance module
-- in attendance_class_teachers (one class teacher per class/term/year).
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase15.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS teacher_profiles (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  staff_no    VARCHAR(40)  DEFAULT NULL,
  designation VARCHAR(80)  DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tprofile_user (user_id),
  CONSTRAINT fk_tprofile_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill a profile row for every existing teacher account.
INSERT IGNORE INTO teacher_profiles (user_id)
SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'teacher';