-- =========================================================
-- Kangema High School Website — Database Schema
-- Engine: MySQL 8+ / MariaDB 10.4+
-- =========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS kangema_highschool
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kangema_highschool;

-- ---------------------------------------------------------
-- Roles & Users
-- ---------------------------------------------------------
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,          -- super_admin, content_manager, academic_manager, finance_manager, editor, operations_manager
  description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_id INT NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME DEFAULT NULL,
  failed_login_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  INDEX idx_users_role (role_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- In-app notifications (admin bell)
-- ---------------------------------------------------------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(50) NOT NULL DEFAULT 'general',   -- enquiry, feedback, maintenance, message, security, general
  title VARCHAR(150) NOT NULL,
  body TEXT DEFAULT NULL,
  link VARCHAR(255) DEFAULT NULL,
  target_role VARCHAR(50) DEFAULT NULL,          -- NULL = visible to all staff roles
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_read (is_read),
  INDEX idx_notif_created (created_at),
  INDEX idx_notif_role (target_role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- School settings (single-row key content, editable in CMS)
-- ---------------------------------------------------------
CREATE TABLE school_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(80) NOT NULL UNIQUE,
  setting_value TEXT,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE social_links (
  id INT AUTO_INCREMENT PRIMARY KEY,
  platform VARCHAR(40) NOT NULL,
  url VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE seo_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_slug VARCHAR(100) NOT NULL UNIQUE,     -- 'home', 'about', 'academics', ...
  seo_title VARCHAR(160),
  meta_description VARCHAR(300),
  og_image VARCHAR(255)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- School history & leadership
-- ---------------------------------------------------------
CREATE TABLE school_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  era_label VARCHAR(80) NOT NULL,            -- e.g. "1962", "Founding Years"
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE leadership (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  position VARCHAR(120) NOT NULL,
  category ENUM('administration','department','board') NOT NULL DEFAULT 'administration',
  photo_path VARCHAR(255) DEFAULT NULL,
  biography TEXT,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Academics
-- ---------------------------------------------------------
CREATE TABLE academic_performance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL UNIQUE,
  mean_score DECIMAL(4,2) NOT NULL,
  mean_grade VARCHAR(5) NOT NULL,
  candidates INT NOT NULL,
  university_transition_rate DECIMAL(5,2) DEFAULT NULL,
  notes TEXT,
  created_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE academic_results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL,
  grade_band VARCHAR(5) NOT NULL,             -- A, A-, B+, ...
  student_count INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_year_band (year, grade_band)
) ENGINE=InnoDB;

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  year INT NOT NULL,
  mean_grade VARCHAR(5) NOT NULL,
  trend ENUM('up','stable','down') NOT NULL DEFAULT 'stable'
) ENGINE=InnoDB;

CREATE TABLE achievements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  year INT DEFAULT NULL,
  category VARCHAR(60) DEFAULT NULL,           -- academic, sports, stem, ...
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- results publish/unpublish per year
CREATE TABLE results_publication (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL UNIQUE,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  principal_remarks TEXT,
  published_at DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Facilities
-- ---------------------------------------------------------
CREATE TABLE facilities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  status ENUM('operational','upgrade_in_progress','planned') NOT NULL DEFAULT 'operational',
  cover_image VARCHAR(255) DEFAULT NULL,
  date_added DATE DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE facility_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  facility_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  caption VARCHAR(150) DEFAULT NULL,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- News & events
-- ---------------------------------------------------------
CREATE TABLE news_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  featured_image VARCHAR(255) DEFAULT NULL,
  content MEDIUMTEXT NOT NULL,
  author_id INT DEFAULT NULL,
  category_id INT DEFAULT NULL,
   status ENUM('draft','review','approved','published','archived') NOT NULL DEFAULT 'draft',
  seo_title VARCHAR(160) DEFAULT NULL,
  seo_description VARCHAR(300) DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES news_categories(id) ON DELETE SET NULL,
  INDEX idx_news_status (status)
) ENGINE=InnoDB;

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  description TEXT,
  event_date DATE NOT NULL,
  start_time TIME DEFAULT NULL,
  end_time TIME DEFAULT NULL,
  venue VARCHAR(150) DEFAULT NULL,
  featured_image VARCHAR(255) DEFAULT NULL,
  registration_info TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_events_date (event_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Gallery
-- ---------------------------------------------------------
CREATE TABLE gallery_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  image_path VARCHAR(255) NOT NULL,
  category_id INT DEFAULT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  uploaded_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES gallery_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Finance
-- ---------------------------------------------------------
-- Partitioned by year (RANGE) so public searches like "2025 Term 2"
-- prune all other years' partitions. Every UNIQUE/PRIMARY key must
-- include the partitioning column (MySQL requirement).
CREATE TABLE fees_structure (
  id INT AUTO_INCREMENT,
  form_level TINYINT NOT NULL,                -- 1-4
  year SMALLINT NOT NULL,                     -- e.g. 2025
  term TINYINT NOT NULL DEFAULT 1,            -- 1, 2 or 3
  amount DECIMAL(10,2) NOT NULL,
  document_path VARCHAR(255) DEFAULT NULL,    -- uploaded PDF (/uploads/finance/...)
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id, year),
  UNIQUE KEY uq_fee_form_year_term (form_level, year, term),
  INDEX idx_fee_year_term (year, term)
) ENGINE=InnoDB
PARTITION BY RANGE (year) (
  PARTITION p_before_2024 VALUES LESS THAN (2024),
  PARTITION p_2024           VALUES LESS THAN (2025),
  PARTITION p_2025           VALUES LESS THAN (2026),
  PARTITION p_2026           VALUES LESS THAN (2027),
  PARTITION p_2027           VALUES LESS THAN (2028),
  PARTITION p_max            VALUES LESS THAN MAXVALUE
);

CREATE TABLE financial_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  period VARCHAR(40) DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE development_projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  description TEXT,
  estimated_cost DECIMAL(12,2) DEFAULT NULL,
  amount_raised DECIMAL(12,2) DEFAULT 0,
  status ENUM('proposed','approved','funded','in_progress','completed') NOT NULL DEFAULT 'proposed',
  image_path VARCHAR(255) DEFAULT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Alumni
-- ---------------------------------------------------------
CREATE TABLE alumni (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  graduation_year INT DEFAULT NULL,                -- year they completed school
  admission_no VARCHAR(20) DEFAULT NULL,           -- admission/student number, e.g. 4824
  class_stream VARCHAR(30) DEFAULT NULL,           -- e.g. "Form 4 East"
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  user_id INT DEFAULT NULL,                        -- set when an account is granted
  applied_note TEXT,                               -- optional message on application
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alumni_email (email),
  UNIQUE KEY uq_alumni_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_alumni_status (status)
) ENGINE=InnoDB;

-- One alumni story per approved alumnus (UNIQUE alumni_id).
CREATE TABLE alumni_stories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumni_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  photo_path VARCHAR(255) DEFAULT NULL,
  status ENUM('draft','submitted','published','rejected') NOT NULL DEFAULT 'draft',
  review_note VARCHAR(255) DEFAULT NULL,           -- school feedback on a rejection
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alumni_story (alumni_id),          -- hard limit: one story per alumni
  FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
  INDEX idx_story_status (status)
) ENGINE=InnoDB;

CREATE TABLE alumni_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT,
  event_date DATE DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Contact & location
-- ---------------------------------------------------------
CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  subject VARCHAR(180) DEFAULT NULL,
  message TEXT NOT NULL,
  status ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE routes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  step_order INT NOT NULL DEFAULT 0,
  origin_label VARCHAR(120) NOT NULL,          -- "From Nairobi", "From Kangema Town"
  instructions TEXT NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Audit log (security)
-- ---------------------------------------------------------
CREATE TABLE audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  action VARCHAR(120) NOT NULL,
  entity VARCHAR(80) DEFAULT NULL,
  entity_id INT DEFAULT NULL,
  details TEXT,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Shared workflow transition history (one row per status change)
-- Pipelines are declared in includes/workflow.php:
--   enquiry:    new -> under_review -> responded -> closed
--   feedback:   submitted -> assigned -> investigating -> resolved -> closed
--   maintenance: reported -> assigned -> in_progress -> completed -> verified
--   document:   draft -> reviewed -> approved -> published -> archived
--   news:       draft -> review -> approved -> published -> archived
--   project:    proposed -> approved -> funded -> in_progress -> completed
-- ---------------------------------------------------------
CREATE TABLE workflow_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(40) NOT NULL,
  entity_id INT NOT NULL,
  from_status VARCHAR(30) DEFAULT NULL,
  to_status VARCHAR(30) NOT NULL,
  note VARCHAR(500) DEFAULT NULL,
  actor_id INT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_wf_entity (entity_type, entity_id),
  INDEX idx_wf_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Document management system
-- ---------------------------------------------------------
CREATE TABLE document_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category_id INT DEFAULT NULL,
  owner_id INT DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,            -- /uploads/documents/...
  version INT NOT NULL DEFAULT 1,
  status ENUM('draft','reviewed','approved','published','archived') NOT NULL DEFAULT 'draft',
  access_level ENUM('public','staff','admin') NOT NULL DEFAULT 'staff',
  description VARCHAR(500) DEFAULT NULL,
  review_date DATE DEFAULT NULL,
  expiry_date DATE DEFAULT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES document_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_doc_status (status),
  INDEX idx_doc_review (review_date),
  INDEX idx_doc_expiry (expiry_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Admissions enquiries workflow
-- ---------------------------------------------------------
CREATE TABLE enquiries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_name VARCHAR(120) NOT NULL,
  date_of_birth DATE DEFAULT NULL,
  gender ENUM('male','female') DEFAULT NULL,
  current_school VARCHAR(150) DEFAULT NULL,
  intended_form TINYINT UNSIGNED DEFAULT NULL,
  intended_term TINYINT UNSIGNED DEFAULT NULL,
  intended_year SMALLINT DEFAULT NULL,
  enquiry_type ENUM('new_joiner','transfer') NOT NULL DEFAULT 'new_joiner',
  result_slip_path VARCHAR(255) DEFAULT NULL,
  parent_name VARCHAR(120) NOT NULL,
  parent_email VARCHAR(150) NOT NULL,
  parent_phone VARCHAR(30) DEFAULT NULL,
  message TEXT NOT NULL,
  status ENUM('new','under_review','responded','closed') NOT NULL DEFAULT 'new',
  assigned_to INT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_enq_status (status),
  INDEX idx_enq_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Complaints & feedback workflow
-- ---------------------------------------------------------
CREATE TABLE feedback_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tracking_code CHAR(12) NOT NULL UNIQUE,
  type ENUM('complaint','compliment','suggestion') NOT NULL DEFAULT 'complaint',
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  submitter_name VARCHAR(120) DEFAULT NULL,
  contact_email VARCHAR(150) DEFAULT NULL,
  contact_phone VARCHAR(30) DEFAULT NULL,
  status ENUM('submitted','assigned','investigating','resolved','closed') NOT NULL DEFAULT 'submitted',
  assigned_to INT DEFAULT NULL,
  resolution_note TEXT DEFAULT NULL,
  resolved_at DATETIME DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_fb_status (status),
  INDEX idx_fb_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Asset & inventory register ('condition' is a reserved word, hence
-- condition_state)
-- ---------------------------------------------------------
CREATE TABLE assets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asset_tag VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(60) NOT NULL,
  facility_id INT DEFAULT NULL,
  location_text VARCHAR(120) DEFAULT NULL,
  condition_state ENUM('good','fair','poor','condemned') NOT NULL DEFAULT 'good',
  status ENUM('active','under_repair','idle','disposed') NOT NULL DEFAULT 'active',
  serial_number VARCHAR(80) DEFAULT NULL,
  quantity INT NOT NULL DEFAULT 1,
  purchase_date DATE DEFAULT NULL,
  purchase_cost DECIMAL(12,2) DEFAULT NULL,
  responsible_user INT DEFAULT NULL,
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  FOREIGN KEY (responsible_user) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_asset_category (category),
  INDEX idx_asset_condition (condition_state),
  INDEX idx_asset_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Maintenance reports / work orders
-- ---------------------------------------------------------
CREATE TABLE maintenance_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference_code CHAR(12) NOT NULL UNIQUE,
  source ENUM('public','staff') NOT NULL DEFAULT 'public',
  reporter_name VARCHAR(120) DEFAULT NULL,
  reporter_phone VARCHAR(30) DEFAULT NULL,
  facility_id INT DEFAULT NULL,
  asset_id INT DEFAULT NULL,
  location_text VARCHAR(120) DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  photo_path VARCHAR(255) DEFAULT NULL,
  priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status ENUM('reported','assigned','in_progress','completed','verified') NOT NULL DEFAULT 'reported',
  assigned_to INT DEFAULT NULL,
  completion_note TEXT DEFAULT NULL,
  completed_at DATETIME DEFAULT NULL,
  verified_by INT DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE SET NULL,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_maint_status (status),
  INDEX idx_maint_priority (priority),
  INDEX idx_maint_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Best KCSE Students
-- ---------------------------------------------------------
CREATE TABLE best_students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  grade VARCHAR(3) NOT NULL,
  points DECIMAL(4,1) DEFAULT NULL,
  course VARCHAR(120) DEFAULT NULL,
  photo_path VARCHAR(255) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  sort_order TINYINT UNSIGNED DEFAULT 0,
  is_featured TINYINT(1) DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bs_year (year)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Blogs
-- ---------------------------------------------------------
CREATE TABLE blogs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  excerpt VARCHAR(300) DEFAULT NULL,
  content_blocks JSON DEFAULT NULL,
  featured_image VARCHAR(255) DEFAULT NULL,
  author_id INT DEFAULT NULL,
  status ENUM('draft','published') DEFAULT 'draft',
  seo_title VARCHAR(70) DEFAULT NULL,
  seo_description VARCHAR(160) DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_blogs_status (status),
  INDEX idx_blogs_published (published_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Page-visit tracking (admin traffic graph)
-- ---------------------------------------------------------
CREATE TABLE page_visits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page VARCHAR(80) NOT NULL,               -- e.g. "index.php", "about.php"
  path VARCHAR(255) NOT NULL DEFAULT '',   -- full request URI including query string
  visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pv_page (page),
  INDEX idx_pv_date (visited_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Newsletter subscribers (homepage updates popup)
-- ---------------------------------------------------------
CREATE TABLE newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ns_email (email),
  INDEX idx_ns_active (is_active)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Newsletter dispatch log (admin bulk-email runs)
-- ---------------------------------------------------------
CREATE TABLE newsletter_dispatches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(240) NOT NULL,
  sender VARCHAR(120) NOT NULL DEFAULT '',
  recipient_count INT NOT NULL DEFAULT 0,
  sent_count INT NOT NULL DEFAULT 0,
  failed_count INT NOT NULL DEFAULT 0,
  dispatched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_nd_date (dispatched_at)
) ENGINE=InnoDB;

CREATE TABLE newsletter_dispatch_recipients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dispatch_id INT NOT NULL,
  email VARCHAR(150) NOT NULL,
  status ENUM('sent','failed') NOT NULL,
  INDEX idx_ndr_dispatch (dispatch_id),
  CONSTRAINT fk_ndr_dispatch FOREIGN KEY (dispatch_id)
    REFERENCES newsletter_dispatches (id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
