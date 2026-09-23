-- =============================================================
-- PHASE 1 — Academic years, permanent identity, journey statuses
-- Non-destructive: adds tables/indexes/enum value only.
-- Applied to live DB; a fresh dump was taken beforehand.
-- =============================================================

-- 1) Academic year registry (the year dimension the rest of the
--    system references via attendance_enrollments.year etc.).
CREATE TABLE IF NOT EXISTS `academic_years` (
  `year` smallint(5) unsigned NOT NULL,
  `label` varchar(40) DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `opened_on` date DEFAULT NULL,
  `closed_on` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`year`),
  KEY `idx_ay_status` (`status`),
  KEY `fk_ay_created_by` (`created_by`),
  CONSTRAINT `fk_ay_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Backfill from years already in use anywhere in the attendance module.
INSERT IGNORE INTO `academic_years` (`year`, `label`, `status`, `opened_on`)
SELECT DISTINCT `year`, CONCAT(`year`), 'open', CONCAT(`year`, '-01-01')
FROM (
    SELECT `year` FROM `attendance_terms`
    UNION SELECT `year` FROM `attendance_enrollments`
    UNION SELECT `year` FROM `attendance_records`
    UNION SELECT `year` FROM `attendance_registers`
    UNION SELECT `year` FROM `attendance_class_teachers`
) t;

-- 3) Permanent, unique student identity. One duplicate test pair was
--    renamed to `5006-2` before this ran; NULLs are permitted.
ALTER TABLE `attendance_students`
  ADD UNIQUE KEY `uq_stu_admission_no` (`admission_no`);

-- 4) Journey exit status: allow marking a student as graduated without
--    deleting their history.
ALTER TABLE `attendance_enrollments`
  MODIFY `status` enum('active','withdrawn','transferred','expelled','graduated') NOT NULL DEFAULT 'active';