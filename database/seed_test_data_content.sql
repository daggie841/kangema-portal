-- =============================================================
-- Kangema High School — Test Seed Data (Part 2: Content)
-- Contents: events, assets, facilities-adjacent, documents, blogs,
-- contact messages, enquiries, feedback, newsletter subscribers,
-- alumni + stories, financial documents.
-- Idempotent: safe to re-run.
--   mysql -u root kangema_highschool < database/seed_test_data_content.sql
-- =============================================================
USE kangema_highschool;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------
-- 15) Events
-- ---------------------------------------------------------------
INSERT INTO events (name, description, event_date, start_time, end_time, venue, registration_info)
SELECT 'Academic Day', 'Showcase of student projects and laboratories.', '2026-10-15', '08:00:00', '16:00:00', 'Main Hall', 'Open to parents'
  WHERE NOT EXISTS (SELECT 1 FROM events WHERE name = 'Academic Day');

INSERT INTO events (name, description, event_date, start_time, end_time, venue, registration_info)
SELECT 'Sports Gala', 'Inter-house athletics and ball games.', '2026-11-05', '09:00:00', '17:00:00', 'School Grounds', 'Register in student affairs'
  WHERE NOT EXISTS (SELECT 1 FROM events WHERE name = 'Sports Gala');

INSERT INTO events (name, description, event_date, start_time, end_time, venue, registration_info)
SELECT 'Parent-Teacher Conference', 'End of term results review meetings.', '2026-11-20', '08:30:00', '14:00:00', 'Classrooms', 'Teachers host in their classrooms'
  WHERE NOT EXISTS (SELECT 1 FROM events WHERE name = 'Parent-Teacher Conference');

-- ---------------------------------------------------------------
-- 16) Assets (facilities ids 1 = Dormitory, 2 = Labs, 3 = Classes)
-- ---------------------------------------------------------------
INSERT INTO assets (asset_tag, name, category, facility_id, location_text, condition_state, status, serial_number, quantity, purchase_date, purchase_cost, responsible_user, notes)
SELECT 'AST-001', 'Projector', 'Electronics', 3, 'Room 4', 'good', 'active', 'SN-0001', 1, '2025-02-10', 85000.00, (SELECT id FROM users WHERE username = 'test_teacher1'), 'Seed data'
  WHERE NOT EXISTS (SELECT 1 FROM assets WHERE asset_tag = 'AST-001');

INSERT INTO assets (asset_tag, name, category, facility_id, location_text, condition_state, status, serial_number, quantity, purchase_date, purchase_cost, responsible_user, notes)
SELECT 'AST-002', 'Reference Library Books', 'Books', 1, 'Library', 'good', 'active', NULL, 240, '2025-05-01', 120000.00, (SELECT id FROM users WHERE username = 'test_teacher1'), 'Seed data'
  WHERE NOT EXISTS (SELECT 1 FROM assets WHERE asset_tag = 'AST-002');

INSERT INTO assets (asset_tag, name, category, facility_id, location_text, condition_state, status, serial_number, quantity, purchase_date, purchase_cost, responsible_user, notes)
SELECT 'AST-003', 'Research Microscopes', 'Science Equipment', 2, 'Lab A', 'fair', 'active', 'SN-0003', 2, '2024-09-12', 45000.00, (SELECT id FROM users WHERE username = 'test_teacher2'), 'Seed data'
  WHERE NOT EXISTS (SELECT 1 FROM assets WHERE asset_tag = 'AST-003');

-- ---------------------------------------------------------------
-- 17) Documents
-- ---------------------------------------------------------------
INSERT INTO documents (title, category_id, owner_id, file_path, version, status, access_level, description, review_date, expiry_date)
SELECT 'Staff Handbook 2026', 6, 1, '/uploads/documents/staff-handbook-2026.pdf', 1, 'published', 'staff', 'Annual staff handbook for the school year.', '2026-06-30', '2027-06-30'
  WHERE NOT EXISTS (SELECT 1 FROM documents WHERE title = 'Staff Handbook 2026');

INSERT INTO documents (title, category_id, owner_id, file_path, version, status, access_level, description, review_date, expiry_date)
SELECT 'Tuition Fee Circular', 3, 11, '/uploads/documents/fee-circular-2026.pdf', 2, 'published', 'public', 'Posted schedule of school fees for the year.', '2026-08-31', NULL
  WHERE NOT EXISTS (SELECT 1 FROM documents WHERE title = 'Tuition Fee Circular');

INSERT INTO documents (title, category_id, owner_id, file_path, version, status, access_level, description, review_date, expiry_date)
SELECT 'Term Two Exam Timetable', 1, 3, '/uploads/documents/exam-timetable-t2.pdf', 1, 'published', 'public', 'Official examination timetable.', '2026-11-05', '2026-12-04'
  WHERE NOT EXISTS (SELECT 1 FROM documents WHERE title = 'Term Two Exam Timetable');

-- ---------------------------------------------------------------
-- 18) Blogs
-- ---------------------------------------------------------------
INSERT INTO blogs (title, slug, excerpt, content_blocks, featured_image, author_id, status, seo_title, seo_description, published_at)
SELECT 'Preparations for the 2026 Exams', 'preparations-for-2026-exams', 'How the school is readying students for the national exams.',
       '[{"type":"paragraph","text":"Students have completed their mock papers and revision schedules are live."}]',
       NULL, 11, 'published', 'Preparations for the 2026 Exams', 'Exam readiness update from Kangema High.', NOW()
  WHERE NOT EXISTS (SELECT 1 FROM blogs WHERE slug = 'preparations-for-2026-exams');

-- ---------------------------------------------------------------
-- 19) Contact messages
-- ---------------------------------------------------------------
INSERT INTO contact_messages (full_name, email, phone, subject, message, status, ip_address)
SELECT 'Seed Visitor', 'seed.contact@example.test', '0711000001', 'General question', 'Requesting school prospectus details.', 'unread', '127.0.0.1'
  WHERE NOT EXISTS (SELECT 1 FROM contact_messages WHERE email = 'seed.contact@example.test' AND subject = 'General question');

-- ---------------------------------------------------------------
-- 20) Enquiries
-- ---------------------------------------------------------------
INSERT INTO enquiries (student_name, date_of_birth, gender, current_school, intended_form, intended_term, intended_year, enquiry_type, result_slip_path, parent_name, parent_email, parent_phone, message, status, assigned_to, ip_address)
SELECT 'Seed Enquiry Student', '2011-05-18', 'male', 'Beta Primary School', 1, 1, 2027, 'new_joiner', NULL, 'Seed Parent', 'seed.parent@example.test', '0722000001', 'Requesting admission requirements.', 'new', 3, '127.0.0.1'
  WHERE NOT EXISTS (SELECT 1 FROM enquiries WHERE student_name = 'Seed Enquiry Student' AND parent_email = 'seed.parent@example.test');

-- ---------------------------------------------------------------
-- 21) Feedback submissions
-- ---------------------------------------------------------------
INSERT INTO feedback_submissions (tracking_code, type, subject, message, is_anonymous, submitter_name, contact_email, contact_phone, status, assigned_to, resolution_note, ip_address)
SELECT 'FB-SEED-001', 'compliment', 'Thank you', 'Appreciate the improved school facilities.', 1, NULL, NULL, NULL, 'submitted', NULL, NULL, '127.0.0.1'
  WHERE NOT EXISTS (SELECT 1 FROM feedback_submissions WHERE tracking_code = 'FB-SEED-001');

-- ---------------------------------------------------------------
-- 22) Newsletter subscribers
-- ---------------------------------------------------------------
INSERT INTO newsletter_subscribers (email, is_active)
SELECT 'seed.sub1@example.test', 1 WHERE NOT EXISTS (SELECT 1 FROM newsletter_subscribers WHERE email = 'seed.sub1@example.test');
INSERT INTO newsletter_subscribers (email, is_active)
SELECT 'seed.sub2@example.test', 1 WHERE NOT EXISTS (SELECT 1 FROM newsletter_subscribers WHERE email = 'seed.sub2@example.test');

-- ---------------------------------------------------------------
-- 23) Alumni (+ story)
-- ---------------------------------------------------------------
INSERT INTO alumni (full_name, graduation_year, admission_year, class_stream, admission_no, email, phone, status, user_id, applied_note)
SELECT 'Seed Alumnus Member', 2026, 2022, 'Form 4 East', 'ADM-2019-044', 'seed.alum@example.test', '0733000001', 'approved', NULL, 'Seed record for dashboard testing'
  WHERE NOT EXISTS (SELECT 1 FROM alumni WHERE email = 'seed.alum@example.test');

INSERT INTO alumni_stories (alumni_id, title, content, photo_path, status, review_note, published_at)
SELECT a.id, 'From Kangema to Campus', 'A short reflection on the transition to university after Form Four.', NULL, 'published', NULL, NOW() - INTERVAL 30 DAY
FROM alumni a WHERE a.email = 'seed.alum@example.test'
  AND NOT EXISTS (SELECT 1 FROM alumni_stories st WHERE st.alumni_id = a.id AND st.title = 'From Kangema to Campus');

-- ---------------------------------------------------------------
-- 24) Financial documents
-- ---------------------------------------------------------------
INSERT INTO financial_documents (title, period, file_path, is_public)
SELECT 'Seed Budget FY2026', '2025/2026', '/uploads/financial/budget-2026.pdf', 1
  WHERE NOT EXISTS (SELECT 1 FROM financial_documents WHERE title = 'Seed Budget FY2026');

INSERT INTO financial_documents (title, period, file_path, is_public)
SELECT 'Seed Audit Report 2026', '2025/2026', '/uploads/financial/audit-2026.pdf', 1
  WHERE NOT EXISTS (SELECT 1 FROM financial_documents WHERE title = 'Seed Audit Report 2026');