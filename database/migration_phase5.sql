-- =========================================================
-- Kangema High School — Phase 5 Migration
-- Alumni applications now capture school attendance:
--   * admission_year (year they joined the school)
--   * class_stream   (e.g. "Form 4 East")
--
-- Applies to an EXISTING install. Safe to re-run (each ALTER
-- only runs if the column does not already exist).
--
--   mysql -u root kangema_highschool < database/migration_phase5.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

-- admission_year (after graduation_year)
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = 'kangema_highschool'
               AND table_name = 'alumni' AND column_name = 'admission_year');
SET @sql := IF(@col = 0,
               'ALTER TABLE alumni ADD COLUMN admission_year INT DEFAULT NULL AFTER graduation_year',
               'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- class_stream (after admission_year)
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = 'kangema_highschool'
               AND table_name = 'alumni' AND column_name = 'class_stream');
SET @sql := IF(@col = 0,
               'ALTER TABLE alumni ADD COLUMN class_stream VARCHAR(30) DEFAULT NULL AFTER admission_year',
               'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;