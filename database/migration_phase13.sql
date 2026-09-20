-- =========================================================
-- Kangema High School — Phase 13 Migration
-- Class attendance module (replaces the paper register).
-- Safe to re-run (tables created with IF NOT EXISTS).
--
--   mysql -u root kangema_highschool < database/migration_phase13.sql
--
-- Design notes (full rationale in docs/attendance_module.md):
--  * Four concerns are kept clearly separate: the student core
--    record, the enrollment history (one row per class/term/year,
--    never overwritten), the attendance events, and the permission
--    delegations.
--  * Deliberate denormalization: class_label/form/term/year are
--    stored directly on every attendance record so "this class's
--    register for this date" is a single-row-range query. This is
--    a read-speed trade-off, not an oversight.
--  * Every "remove" of a student is a status change on the
--    enrollment (soft delete). Historical attendance is never purged.
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;

-- 1) Student core record ---------------------------------------
CREATE TABLE IF NOT EXISTS attendance_students (
  id            INT NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(120) NOT NULL,
  admission_no  VARCHAR(40)  DEFAULT NULL,
  upi           VARCHAR(40)  DEFAULT NULL,
  gender        ENUM('male','female','other') NOT NULL DEFAULT 'other',
  date_of_birth DATE         DEFAULT NULL,
  bio           TEXT         DEFAULT NULL,
  created_by    INT          DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stu_name (full_name),
  KEY idx_stu_adm  (admission_no),
  KEY idx_stu_upi  (upi),
  CONSTRAINT fk_stu_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Enrollment history ----------------------------------------
-- One row per class/term/year membership. A student who moves from
-- Form 1 Term 3 to Form 2 Term 1 keeps both rows; history is never
-- overwritten. Soft delete = status change + left_on + leave_reason.
CREATE TABLE IF NOT EXISTS attendance_enrollments (
  id           INT NOT NULL AUTO_INCREMENT,
  student_id   INT NOT NULL,
  class_label  VARCHAR(80)  NOT NULL,
  form         TINYINT UNSIGNED NOT NULL,
  stream       VARCHAR(40)  DEFAULT NULL,
  term         TINYINT UNSIGNED NOT NULL,
  year         SMALLINT UNSIGNED NOT NULL,
  enrolled_on  DATE NOT NULL,
  status       ENUM('active','withdrawn','transferred','expelled') NOT NULL DEFAULT 'active',
  left_on      DATE DEFAULT NULL,
  leave_reason VARCHAR(200) DEFAULT NULL,
  created_by   INT DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_enroll (student_id, class_label, term, year),
  KEY idx_enroll_scope (year, term, form, class_label, status),
  KEY idx_enroll_student (student_id),
  CONSTRAINT fk_enroll_student FOREIGN KEY (student_id) REFERENCES attendance_students (id) ON DELETE CASCADE,
  CONSTRAINT fk_enroll_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Daily registers -------------------------------------------
-- One row per class + date that receives the daily record. Tracks
-- submission, locking, and late (backdated) entries.
CREATE TABLE IF NOT EXISTS attendance_registers (
  id            INT NOT NULL AUTO_INCREMENT,
  class_label   VARCHAR(80) NOT NULL,
  form          TINYINT UNSIGNED NOT NULL,
  term          TINYINT UNSIGNED NOT NULL,
  year          SMALLINT UNSIGNED NOT NULL,
  register_date DATE NOT NULL,
  status        ENUM('open','locked') NOT NULL DEFAULT 'open',
  is_backfilled TINYINT(1) NOT NULL DEFAULT 0,
  submitted_by  INT DEFAULT NULL,
  submitted_at  DATETIME DEFAULT NULL,
  backfilled_by INT DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_register (class_label, term, year, register_date),
  KEY idx_register_scope (year, term, form, register_date),
  CONSTRAINT fk_reg_submitted_by FOREIGN KEY (submitted_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_reg_backfilled_by FOREIGN KEY (backfilled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Attendance events -----------------------------------------
-- class_label/form/term/year stored denormalized so register reads
-- are single-table range scans (see design notes above).
CREATE TABLE IF NOT EXISTS attendance_records (
  id             INT NOT NULL AUTO_INCREMENT,
  register_id    INT DEFAULT NULL,
  student_id     INT NOT NULL,
  class_label    VARCHAR(80) NOT NULL,
  form           TINYINT UNSIGNED NOT NULL,
  term           TINYINT UNSIGNED NOT NULL,
  year           SMALLINT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  session        VARCHAR(20) NOT NULL DEFAULT 'FULL',
  status         ENUM('present','absent','late','left_early','excused') NOT NULL,
  reason_code    VARCHAR(40)  DEFAULT NULL,
  reason_detail  VARCHAR(500) DEFAULT NULL,
  recorded_by    INT DEFAULT NULL,
  edit_count     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_edited_by INT DEFAULT NULL,
  last_edited_at DATETIME DEFAULT NULL,
  edit_reason    VARCHAR(300) DEFAULT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_record (student_id, attendance_date, session),
  KEY idx_rec_scope (year, term, form, class_label, attendance_date),
  KEY idx_rec_register (register_id),
  KEY idx_rec_student (student_id, attendance_date),
  CONSTRAINT fk_rec_student FOREIGN KEY (student_id) REFERENCES attendance_students (id) ON DELETE CASCADE,
  CONSTRAINT fk_rec_register FOREIGN KEY (register_id) REFERENCES attendance_registers (id) ON DELETE SET NULL,
  CONSTRAINT fk_rec_recorded_by FOREIGN KEY (recorded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Reason codes (configurable; 'sensitive' hidden from delegates) --
CREATE TABLE IF NOT EXISTS attendance_reasons (
  id           INT NOT NULL AUTO_INCREMENT,
  code         VARCHAR(40) NOT NULL,
  label        VARCHAR(80) NOT NULL,
  is_sensitive TINYINT(1) NOT NULL DEFAULT 0,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  sort_order   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reason_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Class-teacher assignment (separate from delegations) ---------
CREATE TABLE IF NOT EXISTS attendance_class_teachers (
  id          INT NOT NULL AUTO_INCREMENT,
  class_label VARCHAR(80) NOT NULL,
  term        TINYINT UNSIGNED NOT NULL,
  year        SMALLINT UNSIGNED NOT NULL,
  teacher_id  INT NOT NULL,
  created_by  INT DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_class_teacher (class_label, term, year),
  KEY idx_ct_teacher (teacher_id, year, term),
  CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) Teaching staff per class (delegation is restricted to these) --
CREATE TABLE IF NOT EXISTS attendance_teaching_staff (
  id          INT NOT NULL AUTO_INCREMENT,
  class_label VARCHAR(80) NOT NULL,
  term        TINYINT UNSIGNED NOT NULL,
  year        SMALLINT UNSIGNED NOT NULL,
  teacher_id  INT NOT NULL,
  subject     VARCHAR(80) DEFAULT NULL,
  created_by  INT DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_teaching_staff (class_label, term, year, teacher_id, subject),
  KEY idx_ts_teacher (teacher_id, year, term),
  CONSTRAINT fk_ts_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_ts_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) Delegations (scoped time-limited grants; separate from the
--    class-teacher assignment table by design) --------------------
CREATE TABLE IF NOT EXISTS attendance_delegations (
  id           INT NOT NULL AUTO_INCREMENT,
  class_label  VARCHAR(80) NOT NULL,
  term         TINYINT UNSIGNED NOT NULL,
  year         SMALLINT UNSIGNED NOT NULL,
  granted_by   INT NOT NULL,
  teacher_id   INT NOT NULL,
  scope        ENUM('day','week','until_revoked') NOT NULL DEFAULT 'day',
  valid_from   DATE NOT NULL,
  valid_until  DATE DEFAULT NULL,
  revoked_at   DATETIME DEFAULT NULL,
  revoked_by   INT DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_del_teacher (teacher_id, year, term, class_label),
  KEY idx_del_scope   (class_label, term, year),
  CONSTRAINT fk_del_granted_by  FOREIGN KEY (granted_by) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_del_teacher     FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_del_revoked_by  FOREIGN KEY (revoked_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) Term calendar (school-in-session dates) ------------------------
CREATE TABLE IF NOT EXISTS attendance_terms (
  id          INT NOT NULL AUTO_INCREMENT,
  term        TINYINT UNSIGNED NOT NULL,
  year        SMALLINT UNSIGNED NOT NULL,
  starts_on   DATE NOT NULL,
  ends_on     DATE NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_term (term, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-day overrides (holidays, mid-term breaks, weekend make-up days).
CREATE TABLE IF NOT EXISTS attendance_day_overrides (
  id           INT NOT NULL AUTO_INCREMENT,
  day_date     DATE NOT NULL,
  term         TINYINT UNSIGNED NOT NULL,
  year         SMALLINT UNSIGNED NOT NULL,
  is_school_day TINYINT(1) NOT NULL DEFAULT 0,
  label        VARCHAR(120) DEFAULT NULL,
  created_by   INT DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_day_override (day_date),
  KEY idx_override_scope (year, term),
  CONSTRAINT fk_ov_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10) Notice/alert feed (parent-absence channel hook + anomaly
--     alerts). NOT the attendance record itself — a queue that the
--     future parent-communication feature can consume. -------------
CREATE TABLE IF NOT EXISTS attendance_notices (
  id             INT NOT NULL AUTO_INCREMENT,
  student_id     INT NOT NULL,
  class_label    VARCHAR(80) NOT NULL,
  term           TINYINT UNSIGNED NOT NULL,
  year           SMALLINT UNSIGNED NOT NULL,
  notice_date    DATE NOT NULL,
  notice_type    ENUM('parent_absent','parent_late','chronic','edit_anomaly') NOT NULL,
  reason_code    VARCHAR(40)  DEFAULT NULL,
  run_end_date   DATE DEFAULT NULL,
  detail         VARCHAR(500) DEFAULT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notice (notice_type, student_id, class_label, term, year, notice_date),
  KEY idx_notice_scope (year, term, class_label),
  CONSTRAINT fk_notice_student FOREIGN KEY (student_id) REFERENCES attendance_students (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeds ----------------------------------------------------------
-- Reason codes (configurable by admin; sensitive marked as such).
INSERT INTO attendance_reasons (code, label, is_sensitive, is_active, sort_order) VALUES
  ('sick',            'Sick / doctor permission', 0, 1, 10),
  ('fees',            'Fee arrears',              0, 1, 20),
  ('family_emergency','Family emergency',         1, 1, 30),
  ('suspension',      'Suspended',                1, 1, 40),
  ('unexcused',       'No reason given',          0, 1, 50),
  ('other',           'Other (free text)',        0, 1, 99)
ON DUPLICATE KEY UPDATE label = VALUES(label);

-- Seed the current term so the module works out of the box.
INSERT INTO attendance_terms (term, year, starts_on, ends_on, is_active) VALUES
  (3, 2026, '2026-09-01', '2026-12-04', 1)
ON DUPLICATE KEY UPDATE is_active = 1;