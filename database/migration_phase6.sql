-- =========================================================
-- Kangema High School — Phase 6 Migration
-- Alumni applications capture the Admission Number (e.g. 4824)
-- instead of an Admission Year.
--
-- Adds admission_no; the admission_year column from phase 5 is kept
-- on existing installs purely so it can be dropped later once no
-- rows reference it. Fresh installs get admission_no from schema.sql
-- directly. Safe to re-run.
--
--   mysql -u root kangema_highschool < database/migration_phase6.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

-- admission_no (after class_stream)
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = 'kangema_highschool'
               AND table_name = 'alumni' AND column_name = 'admission_no');
SET @sql := IF(@col = 0,
               'ALTER TABLE alumni ADD COLUMN admission_no VARCHAR(20) DEFAULT NULL AFTER class_stream',
               'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;