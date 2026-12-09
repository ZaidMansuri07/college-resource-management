-- College Resource Management — schema + demo data
-- Import in phpMyAdmin (or: mysql -u root < college_resource_management.sql)
CREATE DATABASE IF NOT EXISTS college_resource_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE college_resource_management;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rate_limit_hits, password_resets, notifications, substitutions, maintenance_tickets, assets, room_bookings, login_attempts, activity_log, feedback, marks, attendance_checkins, attendance_codes, leave_requests, holidays, notices, notes, attendance, timetable, faculty_subjects, timeslots, classrooms, students, faculty, subjects, semesters, courses, departments, settings, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','faculty','student') NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE settings (
  skey VARCHAR(60) PRIMARY KEY,
  svalue VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  code VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  duration_years TINYINT NOT NULL DEFAULT 4,
  UNIQUE KEY uq_course (department_id, name),
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE semesters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  number TINYINT NOT NULL,
  name VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_sem (course_id, number),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  semester_id INT NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  credits TINYINT NOT NULL DEFAULT 3,
  needs_lab TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE faculty (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  department_id INT NULL,
  designation VARCHAR(80) NULL,
  phone VARCHAR(20) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  semester_id INT NOT NULL,
  roll_no VARCHAR(30) NOT NULL UNIQUE,
  phone VARCHAR(20) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE classrooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  capacity INT NOT NULL DEFAULT 60,
  type VARCHAR(30) NOT NULL DEFAULT 'Lecture Hall'
) ENGINE=InnoDB;

CREATE TABLE timeslots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  day ENUM('Mon','Tue','Wed','Thu','Fri','Sat') NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  UNIQUE KEY uq_slot (day, start_time)
) ENGINE=InnoDB;

CREATE TABLE faculty_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  subject_id INT NOT NULL,
  UNIQUE KEY uq_fs (faculty_id, subject_id),
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE timetable (
  id INT AUTO_INCREMENT PRIMARY KEY,
  semester_id INT NOT NULL,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  classroom_id INT NOT NULL,
  timeslot_id INT NOT NULL,
  UNIQUE KEY uq_t_sem (semester_id, timeslot_id),
  UNIQUE KEY uq_t_fac (faculty_id, timeslot_id),
  UNIQUE KEY uq_t_room (classroom_id, timeslot_id),
  FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE,
  FOREIGN KEY (timeslot_id) REFERENCES timeslots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  att_date DATE NOT NULL,
  status ENUM('present','absent') NOT NULL DEFAULT 'present',
  UNIQUE KEY uq_att (student_id, subject_id, att_date),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  subject_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  file_name VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Added in v8: notices, holidays, leave, check-in codes, marks, feedback, logs ----------------
CREATE TABLE IF NOT EXISTS notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  author_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  audience ENUM('all','students','faculty','class') NOT NULL DEFAULT 'all',
  semester_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS holidays (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hdate DATE NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leave_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  from_date DATE NOT NULL,
  to_date DATE NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  subject_id INT NOT NULL,
  att_date DATE NOT NULL,
  code CHAR(6) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance_checkins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code_id INT NOT NULL,
  student_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_checkin (code_id, student_id),
  FOREIGN KEY (code_id) REFERENCES attendance_codes(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS marks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  exam_name VARCHAR(60) NOT NULL,
  marks DECIMAL(6,2) NOT NULL,
  max_marks DECIMAL(6,2) NOT NULL,
  UNIQUE KEY uq_marks (student_id, subject_id, exam_name),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_feedback (student_id, subject_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------- Added in v9: bookings, inventory, maintenance, substitutions, notifications, resets, rate limits ----------------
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

-- ---------------- Demo data (password for every demo user: "password") ----------------
INSERT INTO settings (skey, svalue) VALUES
 ('college_name','Sardar Institute of Technology'),
 ('academic_year','2026-27'),
 ('min_attendance','75');

INSERT INTO users (id, name, email, password, role) VALUES
 (1,'System Admin','admin@college.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
 (2,'Dr. Meera Shah','meera@college.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','faculty'),
 (3,'Prof. Rahul Patel','rahul@college.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','faculty'),
 (4,'Prof. Nisha Desai','nisha@college.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','faculty'),
 (5,'Dr. Kiran Joshi','kiran@college.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','faculty'),
 (6,'Aarav Mehta','aarav@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (7,'Diya Trivedi','diya@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (8,'Harsh Vora','harsh@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (9,'Isha Parmar','isha@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (10,'Jay Solanki','jay@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (11,'Kavya Rana','kavya@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (12,'Manav Thakkar','manav@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (13,'Nidhi Bhatt','nidhi@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (14,'Om Chauhan','om@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student'),
 (15,'Priya Dave','priya@student.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student');

INSERT INTO departments (id, name, code) VALUES
 (1,'Computer Engineering','CE'),(2,'Information Technology','IT');

INSERT INTO courses (id, department_id, name, duration_years) VALUES
 (1,1,'B.E. Computer Engineering',4),(2,2,'B.E. Information Technology',4);

INSERT INTO semesters (id, course_id, number, name) VALUES
 (1,1,1,'Semester 1'),(2,1,3,'Semester 3'),(3,2,1,'Semester 1');

INSERT INTO subjects (id, semester_id, code, name, credits) VALUES
 (1,1,'CE101','Programming for Problem Solving',4),
 (2,1,'CE102','Engineering Mathematics I',4),
 (3,1,'CE103','Engineering Physics',3),
 (4,1,'CE104','Communication Skills',2),
 (5,2,'CE301','Data Structures',4),
 (6,2,'CE302','Database Management Systems',4),
 (7,2,'CE303','Digital Electronics',3),
 (8,2,'CE304','Discrete Mathematics',3),
 (9,3,'IT101','Fundamentals of IT',3),
 (10,3,'IT102','Web Technologies',4),
 (11,3,'IT103','Mathematics I',3);

UPDATE subjects SET needs_lab = 1 WHERE code IN ('CE101', 'IT102');

INSERT INTO faculty (id, user_id, department_id, designation, phone) VALUES
 (1,2,1,'Associate Professor','9825000001'),
 (2,3,1,'Assistant Professor','9825000002'),
 (3,4,2,'Assistant Professor','9825000003'),
 (4,5,1,'Professor','9825000004');

INSERT INTO students (id, user_id, semester_id, roll_no, phone) VALUES
 (1,6,1,'CE26001','9900000001'),(2,7,1,'CE26002','9900000002'),(3,8,1,'CE26003','9900000003'),(4,9,1,'CE26004','9900000004'),
 (5,10,2,'CE24001','9900000005'),(6,11,2,'CE24002','9900000006'),(7,12,2,'CE24003','9900000007'),
 (8,13,3,'IT26001','9900000008'),(9,14,3,'IT26002','9900000009'),(10,15,3,'IT26003','9900000010');

INSERT INTO classrooms (name, capacity, type) VALUES
 ('LH-101',60,'Lecture Hall'),('LH-102',60,'Lecture Hall'),('LH-201',40,'Lecture Hall'),('Lab-1',30,'Laboratory'),('Lab-2',30,'Laboratory');

INSERT INTO timeslots (day, start_time, end_time)
SELECT d.day, s.st, s.et
FROM (SELECT 'Mon' AS day UNION ALL SELECT 'Tue' UNION ALL SELECT 'Wed' UNION ALL SELECT 'Thu' UNION ALL SELECT 'Fri') d
CROSS JOIN (
  SELECT '09:00:00' AS st, '10:00:00' AS et UNION ALL SELECT '10:00:00', '11:00:00' UNION ALL SELECT '11:15:00', '12:15:00'
  UNION ALL SELECT '12:15:00', '13:15:00' UNION ALL SELECT '14:00:00', '15:00:00' UNION ALL SELECT '15:00:00', '16:00:00'
) s;

INSERT INTO faculty_subjects (faculty_id, subject_id) VALUES
 (1,1),(4,2),(4,3),(2,4),(2,5),(1,6),(2,7),(4,8),(3,9),(3,10),(4,11);

-- Sample attendance for the last 6 days
INSERT INTO attendance (student_id, subject_id, faculty_id, att_date, status)
SELECT st.id, s.id, fs.faculty_id, DATE_SUB(CURDATE(), INTERVAL n.n DAY),
       IF((st.id * 7 + s.id * 3 + n.n) % 6 = 0, 'absent', 'present')
FROM students st
JOIN subjects s ON s.semester_id = st.semester_id
JOIN faculty_subjects fs ON fs.subject_id = s.id
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) n;

-- Demo data for the new tables
INSERT IGNORE INTO settings (skey, svalue) VALUES ('attendance_lock_days', '7');
INSERT IGNORE INTO holidays (hdate, title) VALUES ('2026-12-25', 'Christmas'), ('2027-01-14', 'Uttarayan (Makar Sankranti)'), ('2027-01-26', 'Republic Day');
INSERT INTO notices (author_id, title, body, audience) VALUES
 (1, 'Welcome to the new semester', 'Check your timetable and keep your attendance above the minimum requirement.', 'all'),
 (1, 'Faculty meeting', 'All faculty members are requested to attend the department meeting on Friday at 3 PM.', 'faculty');
INSERT INTO marks (student_id, subject_id, exam_name, marks, max_marks)
SELECT st.id, s.id, 'Mid-1', 12 + ((st.id * 5 + s.id * 7) % 17), 30 FROM students st JOIN subjects s ON s.semester_id = st.semester_id;

-- Demo data for v9: equipment, a booking, a maintenance ticket
INSERT INTO assets (asset_tag, name, category, classroom_id, status, purchase_date, warranty_until, cost) VALUES
 ('PRJ-001','Epson EB-X51 projector','Projector',1,'working','2024-06-10','2027-06-09',38500),
 ('PRJ-002','Epson EB-X51 projector','Projector',2,'needs_repair','2024-06-10','2027-01-20',38500),
 ('PRJ-003','BenQ MX560 projector','Projector',3,'working','2023-07-01','2026-12-31',31000),
 ('SB-001','Interactive smart board 75"','Smart board',1,'working','2025-01-15','2028-01-14',145000),
 ('AC-101','Split AC 2 ton','Air conditioner',1,'working','2022-04-05','2027-04-04',52000),
 ('AC-102','Split AC 2 ton','Air conditioner',2,'working','2022-04-05','2027-04-04',52000),
 ('PC-L1-01','Dell OptiPlex 7010 desktop','Computer',4,'working','2024-08-20','2027-08-19',61000),
 ('PC-L1-02','Dell OptiPlex 7010 desktop','Computer',4,'working','2024-08-20','2027-08-19',61000),
 ('PC-L1-03','Dell OptiPlex 7010 desktop','Computer',4,'under_repair','2024-08-20','2027-08-19',61000),
 ('PC-L2-01','HP ProDesk 400 desktop','Computer',5,'working','2023-11-02','2026-11-01',54000),
 ('NET-001','24-port network switch','Networking',4,'working','2024-08-20','2029-08-19',18500),
 ('SPK-001','PA speaker system','Audio',NULL,'working','2021-02-11',NULL,24000);

INSERT INTO maintenance_tickets (classroom_id, asset_id, reported_by, title, description, priority, status, assigned_to, created_at) VALUES
 (2, 2, 2, 'Projector in LH-102 shows no picture', 'Lamp indicator blinks red after 5 minutes.', 'high', 'open', NULL, NOW() - INTERVAL 1 DAY),
 (4, 9, 3, 'PC 3 in Lab-1 does not boot', 'Stuck on the BIOS screen.', 'medium', 'in_progress', 'IT support (Ravi)', NOW() - INTERVAL 2 DAY);
INSERT INTO maintenance_tickets (classroom_id, asset_id, reported_by, title, priority, status, assigned_to, resolution, created_at, resolved_at) VALUES
 (1, 5, 6, 'AC in LH-101 is leaking water', 'low', 'resolved', 'Maintenance (Suresh)', 'Drain pipe cleaned.', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 4 DAY);

INSERT INTO room_bookings (classroom_id, requested_by, title, purpose, booking_date, start_time, end_time, attendees, status, decided_by) VALUES
 (3, 2, 'Extra DBMS doubt session', 'Before mid-semester exam', CURDATE() + INTERVAL 2 DAY, '16:00:00', '17:00:00', 30, 'pending', NULL),
 (1, 1, 'Department seminar: Careers in AI', 'Guest lecture', CURDATE() + INTERVAL 4 DAY, '16:00:00', '18:00:00', 55, 'approved', 1);
INSERT INTO leave_requests (faculty_id, from_date, to_date, reason, status, admin_note) VALUES
 (1, CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 2 DAY, 'Paper presentation at a national conference', 'approved', 'Arrange substitutes');
INSERT INTO leave_requests (faculty_id, from_date, to_date, reason, status) VALUES
 (2, CURDATE() + INTERVAL 7 DAY, CURDATE() + INTERVAL 7 DAY, 'Family function', 'pending');
