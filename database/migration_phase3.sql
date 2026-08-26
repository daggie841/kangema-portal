-- =========================================================
-- Kangema High School — Phase 3 Migration
-- Workflows, operations, documents and approval pipelines.
--
-- Apply to an EXISTING install (fresh installs already get all of
-- this from schema.sql). Safe to re-run: CREATE TABLE IF NOT EXISTS,
-- INSERT IGNORE, and the ALTER ... MODIFY statements are no-ops when
-- the definition already matches.
--
--   mysql -u root kangema_highschool < database/migration_phase3.sql
-- =========================================================
USE kangema_highschool;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------
-- Shared workflow transition history (roadmap section 6).
-- One row per status change across every workflow entity.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS workflow_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(40) NOT NULL,            -- enquiry | feedback | maintenance | document | news | project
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
-- Document management (roadmap section 10)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category_id INT DEFAULT NULL,
  owner_id INT DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,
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
-- Admissions enquiries (roadmap section 6)
-- New -> Under Review -> Responded -> Closed
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS enquiries (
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
-- Complaints & feedback (roadmap section 6)
-- Submitted -> Assigned -> Investigating -> Resolved -> Closed
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS feedback_submissions (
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
-- Asset & inventory register (roadmap section 8)
-- NB: the column is named condition_state because CONDITION is a
-- reserved word in MySQL/MariaDB.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS assets (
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
-- Maintenance reports / work orders (roadmap sections 6 & 8)
-- Reported -> Assigned -> In Progress -> Completed -> Verified
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance_reports (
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

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Approval gates on existing publishing workflows (section 6)
-- ---------------------------------------------------------
-- News gains a Review -> Approved gate before publication.
-- Existing draft/published/archived rows remain valid in the new enum.
ALTER TABLE news
  MODIFY status ENUM('draft','review','approved','published','archived') NOT NULL DEFAULT 'draft';

-- Development projects gain the full lifecycle. Two steps are required:
-- the first MODIFY temporarily admits the legacy value so the UPDATE can
-- remap it, then the second MODIFY enforces the final enum.
ALTER TABLE development_projects
  MODIFY status ENUM('planned','proposed','approved','funded','in_progress','completed') NOT NULL DEFAULT 'proposed';

UPDATE development_projects SET status = 'proposed' WHERE status = 'planned';

ALTER TABLE development_projects
  MODIFY status ENUM('proposed','approved','funded','in_progress','completed') NOT NULL DEFAULT 'proposed';

-- ---------------------------------------------------------
-- New role for the operations module
-- ---------------------------------------------------------
INSERT IGNORE INTO roles (name, description) VALUES
('operations_manager', 'Manages maintenance work orders, assets and the document centre');

-- ---------------------------------------------------------
-- v2 additions: admission type, term intake, transfer result slips.
-- Guarded so the whole file stays safe to re-run on installs that
-- already created enquiries without these columns.
-- ---------------------------------------------------------
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enquiries' AND COLUMN_NAME = 'intended_term');
SET @ddl = IF(@has_col = 0,
  'ALTER TABLE enquiries ADD COLUMN intended_term TINYINT UNSIGNED DEFAULT NULL AFTER intended_form',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enquiries' AND COLUMN_NAME = 'enquiry_type');
SET @ddl = IF(@has_col = 0,
  'ALTER TABLE enquiries ADD COLUMN enquiry_type ENUM(''new_joiner'',''transfer'') NOT NULL DEFAULT ''new_joiner'' AFTER intended_year',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enquiries' AND COLUMN_NAME = 'result_slip_path');
SET @ddl = IF(@has_col = 0,
  'ALTER TABLE enquiries ADD COLUMN result_slip_path VARCHAR(255) DEFAULT NULL AFTER enquiry_type',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------
-- v3: in-app notifications for the admin bell
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(50) NOT NULL DEFAULT 'general',
  title VARCHAR(150) NOT NULL,
  body TEXT DEFAULT NULL,
  link VARCHAR(255) DEFAULT NULL,
  target_role VARCHAR(50) DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_read (is_read),
  INDEX idx_notif_created (created_at),
  INDEX idx_notif_role (target_role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- v4: best KCSE students
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS best_students (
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
-- v5: blogs
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS blogs (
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
