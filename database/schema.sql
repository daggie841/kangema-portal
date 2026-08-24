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
  name VARCHAR(50) NOT NULL UNIQUE,          -- super_admin, content_manager, academic_manager, finance_manager, editor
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
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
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
  status ENUM('planned','in_progress','completed') NOT NULL DEFAULT 'planned',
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
  graduation_year INT DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  story TEXT,
  photo_path VARCHAR(255) DEFAULT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,     -- private by default until approved
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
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

SET FOREIGN_KEY_CHECKS = 1;
