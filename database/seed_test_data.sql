-- =============================================================
-- Kangema High School — Test Seed Data (Part 1: Attendance)
-- Ensures at least 3 rows per working table for local testing.
-- Idempotent: safe to re-run (inserts are guarded with
-- WHERE NOT EXISTS on natural keys). Test users use password
-- "TestPass123". Nothing here touches existing real records.
--
--   mysql -u root kangema_highschool < database/seed_test_data.sql
--   mysql -u root kangema_highschool < database/seed_test_data_content.sql
-- =============================================================
USE kangema_highschool;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------
-- 0) Fix a stray label that was saved against the 'sick' reason.
-- ---------------------------------------------------------------
UPDATE attendance_reasons SET label = 'Sick / illness' WHERE code = 'sick' AND label <> 'Sick / illness';

-- ---------------------------------------------------------------
-- 1) Users (2 extra teacher accounts for testing)
-- ---------------------------------------------------------------
INSERT INTO users (role_id, full_name, username, email, password_hash, is_active)
SELECT r.id, 'Test Teacher One', 'test_teacher1', 'tch.one@example.test', '$2y$10$T8g5k8zIeFzwoF56E5KGt.JnwphGMlpW14EIloe2lWPC3DQF6sqa.', 1
FROM roles r WHERE r.name = 'teacher'
  AND NOT EXISTS (SELECT 1 FROM users WHERE username = 'test_teacher1');

INSERT INTO users (role_id, full_name, username, email, password_hash, is_active)
SELECT r.id, 'Test Teacher Two', 'test_teacher2', 'tch.two@example.test', '$2y$10$T8g5k8zIeFzwoF56E5KGt.JnwphGMlpW14EIloe2lWPC3DQF6sqa.', 1
FROM roles r WHERE r.name = 'teacher'
  AND NOT EXISTS (SELECT 1 FROM users WHERE username = 'test_teacher2');

-- ---------------------------------------------------------------
-- 2) Teacher profiles for the two new teachers
-- ---------------------------------------------------------------
INSERT INTO teacher_profiles (user_id, staff_no, designation)
SELECT u.id, 'T001', 'Subject Teacher' FROM users u WHERE u.username = 'test_teacher1'
  AND NOT EXISTS (SELECT 1 FROM teacher_profiles tp WHERE tp.user_id = u.id);

INSERT INTO teacher_profiles (user_id, staff_no, designation)
SELECT u.id, 'T002', 'Head of Department' FROM users u WHERE u.username = 'test_teacher2'
  AND NOT EXISTS (SELECT 1 FROM teacher_profiles tp WHERE tp.user_id = u.id);

-- ---------------------------------------------------------------
-- 3) Attendance terms (need Term 1 and Term 3 2026)
-- ---------------------------------------------------------------
INSERT INTO attendance_terms (term, year, starts_on, ends_on, is_active)
SELECT 1, 2026, '2026-01-05', '2026-04-03', 0
  WHERE NOT EXISTS (SELECT 1 FROM attendance_terms WHERE term = 1 AND year = 2026);

INSERT INTO attendance_terms (term, year, starts_on, ends_on, is_active)
SELECT 3, 2026, '2026-08-24', '2026-11-20', 0
  WHERE NOT EXISTS (SELECT 1 FROM attendance_terms WHERE term = 3 AND year = 2026);

-- ---------------------------------------------------------------
-- 4) Defined classes (Grade 9 East / Grade 9 West)
-- ---------------------------------------------------------------
INSERT INTO attendance_classes (form, stream, is_active)
SELECT 9, 'East', 1 WHERE NOT EXISTS (SELECT 1 FROM attendance_classes WHERE form = 9 AND stream = 'East');
INSERT INTO attendance_classes (form, stream, is_active)
SELECT 9, 'West', 1 WHERE NOT EXISTS (SELECT 1 FROM attendance_classes WHERE form = 9 AND stream = 'West');

-- ---------------------------------------------------------------
-- 5) Class teachers (Grade 10 HARVARD already assigned to mary)
-- ---------------------------------------------------------------
INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by)
SELECT 'Grade 9 East', 2, 2026, (SELECT id FROM users WHERE username = 'mary'), 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_class_teachers WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026);

INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by)
SELECT 'Grade 9 West', 2, 2026, (SELECT id FROM users WHERE username = 'test_teacher2'), 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_class_teachers WHERE class_label = 'Grade 9 West' AND term = 2 AND year = 2026);

-- ---------------------------------------------------------------
-- 6) Students
-- ---------------------------------------------------------------
INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by)
SELECT 'Amina Wanjiru', 'ADM-2026-001', '234567890', 'female', '2010-03-14', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_students WHERE full_name = 'Amina Wanjiru');

INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by)
SELECT 'Brian Otieno', 'ADM-2026-002', '523411230', 'male', '2010-06-21', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_students WHERE full_name = 'Brian Otieno');

INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by)
SELECT 'Cynthia Muthoni', 'ADM-2026-003', '991223456', 'female', '2011-01-09', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_students WHERE full_name = 'Cynthia Muthoni');

-- ---------------------------------------------------------------
-- 7) Enrollments
-- ---------------------------------------------------------------
INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
SELECT s.id, 'Grade 9 East', 9, 'East', 2, 2026, '2026-09-01', 'active', 1
FROM attendance_students s WHERE s.full_name = 'Amina Wanjiru'
  AND NOT EXISTS (SELECT 1 FROM attendance_enrollments e WHERE e.student_id = s.id AND e.class_label = 'Grade 9 East' AND e.term = 2 AND e.year = 2026);

INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
SELECT s.id, 'Grade 9 East', 9, 'East', 2, 2026, '2026-09-01', 'active', 1
FROM attendance_students s WHERE s.full_name = 'Brian Otieno'
  AND NOT EXISTS (SELECT 1 FROM attendance_enrollments e WHERE e.student_id = s.id AND e.class_label = 'Grade 9 East' AND e.term = 2 AND e.year = 2026);

INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
SELECT s.id, 'Grade 10 HARVARD', 10, 'HARVARD', 2, 2026, '2026-09-01', 'active', 1
FROM attendance_students s WHERE s.full_name = 'Cynthia Muthoni'
  AND NOT EXISTS (SELECT 1 FROM attendance_enrollments e WHERE e.student_id = s.id AND e.class_label = 'Grade 10 HARVARD' AND e.term = 2 AND e.year = 2026);

-- ---------------------------------------------------------------
-- 8) Registers for 2026-09-21 (Term 2, a Monday)
-- ---------------------------------------------------------------
INSERT INTO attendance_registers (class_label, form, term, year, register_date, status, is_backfilled, submitted_by)
SELECT 'Grade 9 East', 9, 2, 2026, '2026-09-21', 'locked', 0, 11
  WHERE NOT EXISTS (SELECT 1 FROM attendance_registers WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND register_date = '2026-09-21');

INSERT INTO attendance_registers (class_label, form, term, year, register_date, status, is_backfilled, submitted_by)
SELECT 'Grade 9 West', 9, 2, 2026, '2026-09-21', 'locked', 0, (SELECT id FROM users WHERE username = 'test_teacher2')
  WHERE NOT EXISTS (SELECT 1 FROM attendance_registers WHERE class_label = 'Grade 9 West' AND term = 2 AND year = 2026 AND register_date = '2026-09-21');

INSERT INTO attendance_registers (class_label, form, term, year, register_date, status, is_backfilled, submitted_by)
SELECT 'Grade 10 HARVARD', 10, 2, 2026, '2026-09-21', 'locked', 0, 11
  WHERE NOT EXISTS (SELECT 1 FROM attendance_registers WHERE class_label = 'Grade 10 HARVARD' AND term = 2 AND year = 2026 AND register_date = '2026-09-21');

-- ---------------------------------------------------------------
-- 9) Attendance records
-- ---------------------------------------------------------------
INSERT INTO attendance_records (register_id, student_id, class_label, form, term, year, attendance_date, session, status, reason_code, recorded_by)
SELECT (SELECT id FROM attendance_registers WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND register_date = '2026-09-21'),
       s.id, 'Grade 9 East', 9, 2, 2026, '2026-09-21', 'FULL', 'present', NULL, 11
FROM attendance_students s WHERE s.full_name = 'Amina Wanjiru'
  AND NOT EXISTS (SELECT 1 FROM attendance_records r WHERE r.student_id = s.id AND r.attendance_date = '2026-09-21' AND r.session = 'FULL');

INSERT INTO attendance_records (register_id, student_id, class_label, form, term, year, attendance_date, session, status, reason_code, recorded_by)
SELECT (SELECT id FROM attendance_registers WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND register_date = '2026-09-21'),
       s.id, 'Grade 9 East', 9, 2, 2026, '2026-09-21', 'FULL', 'absent', 'sick', 11
FROM attendance_students s WHERE s.full_name = 'Brian Otieno'
  AND NOT EXISTS (SELECT 1 FROM attendance_records r WHERE r.student_id = s.id AND r.attendance_date = '2026-09-21' AND r.session = 'FULL');

INSERT INTO attendance_records (register_id, student_id, class_label, form, term, year, attendance_date, session, status, reason_code, recorded_by)
SELECT (SELECT id FROM attendance_registers WHERE class_label = 'Grade 10 HARVARD' AND term = 2 AND year = 2026 AND register_date = '2026-09-21'),
       s.id, 'Grade 10 HARVARD', 10, 2, 2026, '2026-09-21', 'FULL', 'late', NULL, 11
FROM attendance_students s WHERE s.full_name = 'Cynthia Muthoni'
  AND NOT EXISTS (SELECT 1 FROM attendance_records r WHERE r.student_id = s.id AND r.attendance_date = '2026-09-21' AND r.session = 'FULL');

-- ---------------------------------------------------------------
-- 10) Teaching staff per class
-- ---------------------------------------------------------------
INSERT INTO attendance_teaching_staff (class_label, term, year, teacher_id, subject, created_by)
SELECT 'Grade 9 East', 2, 2026, (SELECT id FROM users WHERE username = 'test_teacher1'), 'Mathematics', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_teaching_staff WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND teacher_id = (SELECT id FROM users WHERE username = 'test_teacher1') AND subject = 'Mathematics');

INSERT INTO attendance_teaching_staff (class_label, term, year, teacher_id, subject, created_by)
SELECT 'Grade 9 West', 2, 2026, (SELECT id FROM users WHERE username = 'test_teacher2'), 'English', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_teaching_staff WHERE class_label = 'Grade 9 West' AND term = 2 AND year = 2026 AND teacher_id = (SELECT id FROM users WHERE username = 'test_teacher2') AND subject = 'English');

INSERT INTO attendance_teaching_staff (class_label, term, year, teacher_id, subject, created_by)
SELECT 'Grade 10 HARVARD', 2, 2026, 11, 'Chemistry', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_teaching_staff WHERE class_label = 'Grade 10 HARVARD' AND term = 2 AND year = 2026 AND teacher_id = 11 AND subject = 'Chemistry');

-- ---------------------------------------------------------------
-- 11) Delegations
-- ---------------------------------------------------------------
INSERT INTO attendance_delegations (class_label, term, year, granted_by, teacher_id, scope, valid_from, valid_until)
SELECT 'Grade 9 East', 2, 2026, 1, (SELECT id FROM users WHERE username = 'test_teacher1'), 'until_revoked', '2026-09-01', '2026-12-04'
  WHERE NOT EXISTS (SELECT 1 FROM attendance_delegations WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND teacher_id = (SELECT id FROM users WHERE username = 'test_teacher1') AND scope = 'until_revoked');

INSERT INTO attendance_delegations (class_label, term, year, granted_by, teacher_id, scope, valid_from, valid_until)
SELECT 'Grade 9 West', 2, 2026, 1, 11, 'day', '2026-09-15', '2026-09-15'
  WHERE NOT EXISTS (SELECT 1 FROM attendance_delegations WHERE class_label = 'Grade 9 West' AND term = 2 AND year = 2026 AND teacher_id = 11 AND scope = 'day');

INSERT INTO attendance_delegations (class_label, term, year, granted_by, teacher_id, scope, valid_from, valid_until)
SELECT 'Grade 9 East', 2, 2026, 1, (SELECT id FROM users WHERE username = 'test_teacher2'), 'week', '2026-10-05', '2026-10-11'
  WHERE NOT EXISTS (SELECT 1 FROM attendance_delegations WHERE class_label = 'Grade 9 East' AND term = 2 AND year = 2026 AND teacher_id = (SELECT id FROM users WHERE username = 'test_teacher2') AND scope = 'week');

-- ---------------------------------------------------------------
-- 12) Calendar day overrides
-- ---------------------------------------------------------------
INSERT INTO attendance_day_overrides (day_date, term, year, is_school_day, label, created_by)
SELECT '2026-10-01', 2, 2026, 1, 'Founders Day', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_day_overrides WHERE day_date = '2026-10-01');

INSERT INTO attendance_day_overrides (day_date, term, year, is_school_day, label, created_by)
SELECT '2026-10-02', 2, 2026, 0, 'Mid-term break', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_day_overrides WHERE day_date = '2026-10-02');

INSERT INTO attendance_day_overrides (day_date, term, year, is_school_day, label, created_by)
SELECT '2026-10-03', 2, 2026, 1, 'School day (extended)', 1
  WHERE NOT EXISTS (SELECT 1 FROM attendance_day_overrides WHERE day_date = '2026-10-03');

-- ---------------------------------------------------------------
-- 13) Parent notices
-- ---------------------------------------------------------------
INSERT INTO attendance_notices (student_id, class_label, term, year, notice_date, notice_type, reason_code, run_end_date, detail)
SELECT s.id, 'Grade 9 East', 2, 2026, '2026-09-21', 'parent_absent', 'sick', NULL, 'Sent to parent after first absence'
FROM attendance_students s WHERE s.full_name = 'Brian Otieno'
  AND NOT EXISTS (SELECT 1 FROM attendance_notices n WHERE n.student_id = s.id AND n.class_label = 'Grade 9 East' AND n.term = 2 AND n.year = 2026 AND n.notice_type = 'parent_absent' AND n.notice_date = '2026-09-21');

INSERT INTO attendance_notices (student_id, class_label, term, year, notice_date, notice_type, reason_code, run_end_date, detail)
SELECT s.id, 'Grade 9 East', 2, 2026, '2026-09-22', 'chronic', NULL, '2026-09-22', '3 consecutive absences (test data)'
FROM attendance_students s WHERE s.full_name = 'Brian Otieno'
  AND NOT EXISTS (SELECT 1 FROM attendance_notices n WHERE n.student_id = s.id AND n.class_label = 'Grade 9 East' AND n.term = 2 AND n.year = 2026 AND n.notice_type = 'chronic' AND n.notice_date = '2026-09-22');

INSERT INTO attendance_notices (student_id, class_label, term, year, notice_date, notice_type, reason_code, run_end_date, detail)
SELECT s.id, 'Grade 10 HARVARD', 2, 2026, '2026-09-21', 'parent_absent', 'unexcused', NULL, 'Repeated lateness flagged'
FROM attendance_students s WHERE s.full_name = 'Cynthia Muthoni'
  AND NOT EXISTS (SELECT 1 FROM attendance_notices n WHERE n.student_id = s.id AND n.class_label = 'Grade 10 HARVARD' AND n.term = 2 AND n.year = 2026 AND n.notice_type = 'parent_absent' AND n.notice_date = '2026-09-21');