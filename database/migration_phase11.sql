-- =========================================================
-- Kangema High School — Phase 11 Migration
-- Teacher accounts: a self-registered teacher role whose
-- holders can log in and upload assignments once approved.
-- Safe to re-run (role is idempotent by unique name).
--
--   mysql -u root kangema_highschool < database/migration_phase11.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

INSERT INTO roles (name, description)
SELECT 'teacher', 'Approved teacher who can log in and upload assignments'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'teacher');