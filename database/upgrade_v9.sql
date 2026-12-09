-- College Resource Management v9 upgrade: room bookings, equipment inventory, maintenance tickets,
-- substitute faculty, notifications, password resets, rate limiting and lab subjects.
-- Run this once on an existing v8 database (phpMyAdmin > SQL). Existing data is kept.
-- Fresh install? Import database/college_resource_management.sql instead; it already contains all of this.
USE college_resource_management;

-- @@V9TABLES-BEGIN
CREATE TABLE IF NOT EXISTS room_bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  classroom_id INT NOT NULL,
  requested_by INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  purpose VARCHAR(255) NULL,
  booking_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  attendees INT NOT NULL DEFAULT 1,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  decided_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_room_date (classroom_id, booking_date),
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE,
  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asset_tag VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NOT NULL,
  classroom_id INT NULL,
  status ENUM('working','needs_repair','under_repair','retired') NOT NULL DEFAULT 'working',
  purchase_date DATE NULL,
  warranty_until DATE NULL,
  cost DECIMAL(10,2) NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  classroom_id INT NULL,
  asset_id INT NULL,
  reported_by INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to VARCHAR(120) NULL,
  resolution VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  KEY idx_ticket_status (status),
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL,
  FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE SET NULL,
  FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS substitutions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  timetable_id INT NOT NULL,
  sub_date DATE NOT NULL,
  original_faculty_id INT NOT NULL,
  substitute_faculty_id INT NOT NULL,
  leave_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sub (timetable_id, sub_date),
  FOREIGN KEY (timetable_id) REFERENCES timetable(id) ON DELETE CASCADE,
  FOREIGN KEY (original_faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (substitute_faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (leave_id) REFERENCES leave_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NULL,
  status ENUM('requested','issued','used','closed') NOT NULL DEFAULT 'requested',
  expires_at DATETIME NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reset_token (token_hash),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_limit_hits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(40) NOT NULL,
  hit_key VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_rate (bucket, hit_key, created_at)
) ENGINE=InnoDB;
-- @@V9TABLES-END

-- Lab subjects are scheduled only in rooms of type "Laboratory" (MariaDB / XAMPP syntax).
-- Works on both MariaDB and MySQL 8 (MySQL has no ADD COLUMN IF NOT EXISTS).
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subjects' AND COLUMN_NAME = 'needs_lab');
SET @sql := IF(@has_col = 0,
               'ALTER TABLE subjects ADD COLUMN needs_lab TINYINT(1) NOT NULL DEFAULT 0 AFTER credits',
               'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
DROP TABLE IF EXISTS login_attempts;
