-- =========================================================
-- Kangema High School — Phase 16 Migration
-- Class-teacher assignments persist across terms and years.
-- A teacher stays the class teacher of a class until the
-- assignment is revoked (access denied), reassigned to another
-- teacher, or the account is deactivated. The newest non-revoked
-- row for a class is its current class teacher.
-- term / year columns remain as metadata of when the assignment
-- was last confirmed and are no longer lookup keys.
-- Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase16.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

ALTER TABLE attendance_class_teachers
  ADD COLUMN revoked_at DATETIME NULL DEFAULT NULL AFTER created_by,
  ADD COLUMN revoked_by INT NULL DEFAULT NULL AFTER revoked_at;

ALTER TABLE attendance_class_teachers
  ADD KEY idx_act_active (class_label, revoked_at, id);