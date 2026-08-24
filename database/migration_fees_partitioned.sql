-- =========================================================
-- Migration: Partitioned fees structure (year + term)
-- Run once against kangema_highschool. Works on MySQL 8+
-- and MariaDB 10.4+ (both ship with XAMPP-era builds).
--
-- Why partitioning?
--   Public visitors query exactly one slice of fee history
--   (e.g. WHERE year = 2025 AND term = 2). RANGE partitioning
--   on `year` lets MySQL prune every other year's partition,
--   so searches stay fast no matter how many years accumulate.
-- =========================================================

USE kangema_highschool;

-- ---------------------------------------------------------
-- 1. Build the new partitioned table beside the old one.
--    NOTE: MySQL requires every UNIQUE/PRIMARY key to include
--    the partitioning column, hence PRIMARY KEY (id, year).
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS fees_structure_new (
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

-- ---------------------------------------------------------
-- 2. Carry over any existing rows. Legacy tables had a free-
--    text term ('Per Term') and no year, so we map them onto
--    the current year / Term 1 — admins can adjust afterwards.
-- ---------------------------------------------------------
INSERT INTO fees_structure_new (form_level, year, term, amount, document_path)
SELECT
  fs.form_level,
  YEAR(CURDATE()) AS year,
  CASE
    WHEN fs.term LIKE '%1%' THEN 1
    WHEN fs.term LIKE '%2%' THEN 2
    WHEN fs.term LIKE '%3%' THEN 3
    ELSE 1
  END AS term,
  fs.amount,
  fs.document_path
FROM fees_structure AS fs
ON DUPLICATE KEY UPDATE fees_structure_new.amount = VALUES(amount);

-- ---------------------------------------------------------
-- 3. Swap the tables.
-- ---------------------------------------------------------
RENAME TABLE fees_structure TO fees_structure_old,
             fees_structure_new TO fees_structure;

DROP TABLE IF EXISTS fees_structure_old;

-- ---------------------------------------------------------
-- 4. Yearly maintenance (run before each new school year):
--    Splits p_max so e.g. 2028 gets its own fast partition:
--
--    ALTER TABLE fees_structure
--      REORGANIZE PARTITION p_max INTO (
--        PARTITION p_2028 VALUES LESS THAN (2029),
--        PARTITION p_max  VALUES LESS THAN MAXVALUE
--      );
--
--    Verify pruning is working with:
--      EXPLAIN SELECT * FROM fees_structure WHERE year = 2025 AND term = 2;
--    The "partitions" column should list only p_2025.
-- ---------------------------------------------------------
