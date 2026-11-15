-- =============================================================
-- School Calendar Management System — Release 1
-- Non-destructive migration: adds tables/columns/indexes only.
-- Reuses academic_years, attendance_terms, attendance_students,
-- attendance_enrollments, attendance_classes, users and roles.
-- =============================================================

-- 1) Term breaks (midterm) on the shared academic term record.
ALTER TABLE `attendance_terms`
  ADD COLUMN IF NOT EXISTS `midterm_starts_on` date DEFAULT NULL AFTER `ends_on`,
  ADD COLUMN IF NOT EXISTS `midterm_ends_on` date DEFAULT NULL AFTER `midterm_starts_on`;

-- 2) Guardian contacts. A student may have more than one guardian; the
--    email address is what parent accounts are verified against.
CREATE TABLE IF NOT EXISTS `student_guardians` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `relationship` varchar(40) NOT NULL DEFAULT 'Guardian',
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_guardian_student` (`student_id`),
  KEY `idx_guardian_email` (`email`),
  KEY `idx_guardian_phone` (`phone`),
  CONSTRAINT `fk_guardian_student` FOREIGN KEY (`student_id`) REFERENCES `attendance_students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Parent portal accounts (separate audience from staff users).
CREATE TABLE IF NOT EXISTS `parent_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified_at` datetime DEFAULT NULL,
  `otp_hash` varchar(255) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `otp_last_sent_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parent_email` (`email`),
  KEY `idx_parent_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Parent ⇄ student links. One parent account may hold several children.
CREATE TABLE IF NOT EXISTS `parent_students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `relationship` varchar(40) NOT NULL DEFAULT 'Parent',
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parent_student` (`parent_id`, `student_id`),
  KEY `idx_ps_student` (`student_id`),
  CONSTRAINT `fk_ps_parent` FOREIGN KEY (`parent_id`) REFERENCES `parent_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps_student` FOREIGN KEY (`student_id`) REFERENCES `attendance_students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Configurable event categories.
CREATE TABLE IF NOT EXISTS `calendar_event_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#0b4a3a',
  `notify_parents` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cal_cat_slug` (`slug`),
  KEY `idx_cal_cat_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Calendar activities with the approval/publishing workflow.
CREATE TABLE IF NOT EXISTS `calendar_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `year` smallint(5) unsigned NOT NULL,
  `term` tinyint(3) unsigned NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `slug` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `all_day` tinyint(1) NOT NULL DEFAULT 0,
  `venue` varchar(180) DEFAULT NULL,
  `audience_scope` enum('school','classes','students') NOT NULL DEFAULT 'school',
  `visibility` enum('public','parents') NOT NULL DEFAULT 'public',
  `instructions` text DEFAULT NULL,
  `department` varchar(120) DEFAULT NULL,
  `notify_parents` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('draft','pending','approved','published','rejected','postponed','cancelled') NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `published_by` int(11) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancellation_reason` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cal_term` (`year`, `term`, `start_date`),
  KEY `idx_cal_status` (`status`),
  KEY `idx_cal_visibility` (`visibility`),
  KEY `idx_cal_dates` (`start_date`, `end_date`),
  KEY `idx_cal_created_by` (`created_by`),
  KEY `idx_cal_category` (`category_id`),
  CONSTRAINT `fk_cal_category` FOREIGN KEY (`category_id`) REFERENCES `calendar_event_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cal_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cal_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cal_published_by` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) Audience targeting: whole school needs no rows; otherwise one row per
--    class or selected student.
CREATE TABLE IF NOT EXISTS `calendar_event_targets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `target_type` enum('class','student') NOT NULL,
  `class_label` varchar(80) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cal_target_class` (`event_id`, `class_label`),
  UNIQUE KEY `uq_cal_target_student` (`event_id`, `student_id`),
  KEY `idx_cal_target_class` (`class_label`),
  KEY `idx_cal_target_student` (`student_id`),
  CONSTRAINT `fk_cal_target_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_target_student` FOREIGN KEY (`student_id`) REFERENCES `attendance_students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) Event change history (never silently overwrite published changes).
CREATE TABLE IF NOT EXISTS `calendar_event_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `change_type` varchar(30) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `old_start_date` date DEFAULT NULL,
  `old_end_date` date DEFAULT NULL,
  `new_start_date` date DEFAULT NULL,
  `new_end_date` date DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cal_updates_event` (`event_id`, `created_at`),
  KEY `idx_cal_updates_user` (`changed_by`),
  CONSTRAINT `fk_cal_updates_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_updates_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) Attachments/notices for an activity.
CREATE TABLE IF NOT EXISTS `calendar_event_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cal_att_event` (`event_id`),
  CONSTRAINT `fk_cal_att_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_att_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10) Parent notifications (portal + email, with delivery status).
CREATE TABLE IF NOT EXISTS `calendar_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `channel` enum('portal','email','sms') NOT NULL DEFAULT 'portal',
  `kind` varchar(30) NOT NULL DEFAULT 'published',
  `status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `error_message` varchar(255) DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cal_notif` (`event_id`, `parent_id`, `channel`, `kind`),
  KEY `idx_cal_notif_parent` (`parent_id`, `read_at`),
  KEY `idx_cal_notif_status` (`status`),
  CONSTRAINT `fk_cal_notif_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_notif_parent` FOREIGN KEY (`parent_id`) REFERENCES `parent_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_notif_student` FOREIGN KEY (`student_id`) REFERENCES `attendance_students` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11) Starter categories. Administrators can add or rename categories later.
INSERT IGNORE INTO `calendar_event_categories` (`name`, `slug`, `description`, `color`, `notify_parents`, `sort_order`) VALUES
  ('Academic', 'academic', 'Lessons, assessments and academic programmes', '#0b4a3a', 1, 10),
  ('Examinations', 'examinations', 'Examination periods and assessment weeks', '#16324f', 1, 20),
  ('Parents'' Meetings', 'parents-meetings', 'Meetings between the school and parents', '#c9972c', 1, 30),
  ('Sports & Athletics', 'sports', 'Sports days, games and athletics', '#1e7a4c', 1, 40),
  ('Educational Trips', 'trips', 'School trips and educational visits', '#1f7a5c', 1, 50),
  ('School Ceremonies', 'ceremonies', 'Prize giving, dedications and official ceremonies', '#8a5a00', 1, 60),
  ('Cultural & Drama', 'cultural', 'Music, drama, cultural days and clubs', '#7b3f00', 0, 70),
  ('Student Orientation', 'orientation', 'New student orientation and induction', '#0b4a3a', 1, 80),
  ('Holidays & Breaks', 'holidays', 'Term breaks, public holidays and midterms', '#5c6560', 1, 90),
  ('General Announcements', 'announcements', 'General school notices and announcements', '#16324f', 1, 100),
  ('Staff Activities', 'staff', 'Staff meetings, training and internal activities', '#5c6560', 0, 110);
