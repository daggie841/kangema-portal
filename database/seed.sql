-- =========================================================
-- Kangema High School — Seed Data
-- Sample/placeholder content only. Replace via the admin
-- dashboard with verified official information.
-- =========================================================
USE kangema_highschool;

-- Roles
INSERT INTO roles (name, description) VALUES
('super_admin', 'Full access to all modules and user management'),
('content_manager', 'Manages news, events, gallery, homepage content'),
('academic_manager', 'Manages academic performance, results, achievements'),
('finance_manager', 'Manages fees, financial reports, development projects'),
('editor', 'Can create and edit content, cannot manage administrators'),
('operations_manager', 'Manages maintenance work orders, assets and the document centre'),
('alumni', 'Approved alumni who can write and edit their own story'),
('teacher', 'Approved teacher who can log in and upload assignments');

-- Default super admin
-- Username: admin   Password: ChangeMe!2026   (CHANGE THIS IMMEDIATELY AFTER FIRST LOGIN)
-- Hash below was generated with PHP password_hash('ChangeMe!2026', PASSWORD_BCRYPT)
INSERT INTO users (role_id, full_name, username, email, password_hash, is_active)
VALUES (1, 'Site Administrator', 'admin', 'admin@kangemahighschool.ac.ke',
'$2y$10$YhXZed7o5.yaf.xbgGwl.O37VbOCAG.Z3xGrxWbgV0dv.e7rk61cu', 1);

-- School settings (editable placeholders)
INSERT INTO school_settings (setting_key, setting_value) VALUES
('school_name', 'Kangema High School'),
('school_motto', 'Discipline, Diligence, Distinction'),
('school_tagline', 'Excellence, Discipline, Service'),
('school_intro', 'Kangema High School is a national-standard secondary school in Kangema, Murang''a County, Kenya, committed to academic excellence and holistic student development.'),
('years_of_excellence', '60+ (placeholder — confirm founding year)'),
('student_population', '1,240 (placeholder)'),
('alumni_count', '4,800+ (placeholder)'),
('physical_address', 'Kangema–Muriranja''s Road, Kangema, Murang''a County, Kenya (placeholder — confirm)'),
('postal_address', 'P.O. Box 112–10202, Kangema (placeholder)'),
('phone_primary', '+254 700 000 000 (placeholder)'),
('email_primary', 'info@kangemahighschool.ac.ke (placeholder)'),
('google_maps_embed', ''),
('principal_welcome', 'On behalf of the staff, students and board of management, welcome to Kangema High School. (placeholder — replace with the Principal''s actual message)'),
('vision', 'A centre of academic excellence and integrity (placeholder — confirm official wording)'),
('mission', 'To provide holistic, learner-centred education that develops academic excellence, strong character and lifelong skills (placeholder — confirm official wording)');

INSERT INTO social_links (platform, url) VALUES
('Facebook', '#'), ('Twitter', '#'), ('Instagram', '#'), ('YouTube', '#');

INSERT INTO seo_settings (page_slug, seo_title, meta_description) VALUES
('home', 'Kangema High School | Home', 'Kangema High School is a national-standard secondary school in Kangema, Murang''a County, Kenya.'),
('about', 'About Kangema High School', 'History, vision, mission and leadership of Kangema High School.'),
('academics', 'Academic Performance | Kangema High School', 'KCSE performance trends and results for Kangema High School.');

-- News categories
INSERT INTO news_categories (name) VALUES
('Academic'), ('Sports'), ('Events'), ('Announcements'), ('Achievements'), ('Alumni'), ('School News');

-- Document centre categories (public document types)
INSERT INTO document_categories (name) VALUES
('School Calendar'), ('Joining Instructions'), ('Fee Structure'), ('Application Forms'),
('Circulars'), ('Policies'), ('Financial Reports'), ('School Rules');

-- Gallery categories
INSERT INTO gallery_categories (name) VALUES
('School'), ('Academics'), ('Sports'), ('Students'), ('Events'), ('Facilities'), ('Alumni');

-- Placeholder history milestones
INSERT INTO school_history (era_label, title, description, sort_order) VALUES
('Founding Years', 'School established', 'Placeholder — replace with the confirmed founding year and story.', 1),
('Early Growth', 'Boarding wing introduced', 'Placeholder — replace with verified milestone details.', 2),
('Academic Transformation', 'Rise in KCSE performance', 'Placeholder — replace with verified milestone details.', 3),
('Modern Era', 'ICT & infrastructure expansion', 'Placeholder — replace with verified milestone details.', 4);

-- Placeholder leadership
INSERT INTO leadership (full_name, position, category, biography, sort_order) VALUES
('Placeholder Name', 'Principal', 'administration', 'Replace with the current Principal''s verified biography.', 1),
('Placeholder Name', 'Deputy Principal', 'administration', 'Replace with the current Deputy Principal''s verified biography.', 2);

-- Placeholder academic performance (clearly marked as sample)
INSERT INTO academic_performance (year, mean_score, mean_grade, candidates, university_transition_rate, notes) VALUES
(2020, 5.80, 'C+', 225, 61.00, 'SAMPLE DATA — replace with verified KCSE records'),
(2021, 6.10, 'C+', 241, 64.00, 'SAMPLE DATA — replace with verified KCSE records'),
(2022, 6.40, 'C+', 260, 68.00, 'SAMPLE DATA — replace with verified KCSE records'),
(2023, 6.70, 'B-', 276, 70.00, 'SAMPLE DATA — replace with verified KCSE records'),
(2024, 6.90, 'B-', 298, 74.00, 'SAMPLE DATA — replace with verified KCSE records'),
(2025, 7.20, 'B',  312, 77.00, 'SAMPLE DATA — replace with verified KCSE records');

INSERT INTO results_publication (year, is_published, principal_remarks) VALUES
(2025, 1, 'SAMPLE placeholder remarks — replace with the Principal''s actual statement.');

-- Sample grade distribution, subjects and achievements for 2025 (clearly
-- marked as sample data — manage via Admin > Academics)
INSERT INTO academic_results (year, grade_band, student_count) VALUES
(2025, 'A', 12), (2025, 'A-', 24), (2025, 'B+', 38), (2025, 'B', 45),
(2025, 'B-', 52), (2025, 'C+', 40), (2025, 'C', 30), (2025, 'C-', 18),
(2025, 'D+', 10), (2025, 'D', 4);

INSERT INTO subjects (name, year, mean_grade, trend) VALUES
('Mathematics', 2025, 'B+', 'up'),
('Biology', 2025, 'B', 'up'),
('English', 2025, 'B', 'stable'),
('Geography', 2025, 'B-', 'up'),
('Chemistry', 2025, 'B-', 'stable');

INSERT INTO achievements (title, description, year, category) VALUES
('Top 3 in County', 'SAMPLE — ranked among the top three schools in the county for KCSE performance.', 2025, 'academic'),
('Sciences Olympiad Finalist', 'SAMPLE — school team represented the region at the national science congress.', 2024, 'stem'),
('100% Mathematics Pass Rate', 'SAMPLE — every candidate attained grade C+ or higher in Mathematics.', 2025, 'academic');

-- Placeholder routes
INSERT INTO routes (step_order, origin_label, instructions) VALUES
(1, 'From Nairobi', 'Placeholder — replace with verified driving directions.'),
(2, 'From Murang''a Town', 'Placeholder — replace with verified driving directions.'),
(3, 'From Kangema Town', 'Placeholder — replace with verified driving directions.'),
(4, 'Public Transport', 'Placeholder — replace with verified matatu route information.');

-- Placeholder fees (sample, per brief instructions)
INSERT INTO fees_structure (form_level, year, term, amount) VALUES
(1, YEAR(CURDATE()), 1, 45000.00),
(2, YEAR(CURDATE()), 1, 43000.00),
(3, YEAR(CURDATE()), 1, 43000.00),
(4, YEAR(CURDATE()), 1, 46000.00);
