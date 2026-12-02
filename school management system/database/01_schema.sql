-- =====================================================================
--  University Management System (University of Ibadan case study)
--  File 1 of 3 : DATABASE STRUCTURE
--  Engine       : MySQL 5.7+ / MariaDB 10.3+  (InnoDB, utf8mb4)
--
--  HOW TO USE
--    1. Create an empty database first:
--         CREATE DATABASE university_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--       (On shared hosting / cPanel create it from the "MySQL Databases" screen.)
--    2. Select that database in phpMyAdmin  ->  Import  ->  choose this file.
--    3. Then import 02_base_data.sql  and (optionally) 03_demo_data.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
--  USERS : staff accounts that can sign in
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','registrar','hod','lecturer','bursar','auditor') NOT NULL DEFAULT 'auditor',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  FACULTIES : faculties of the case-study university
-- ---------------------------------------------------------------------
CREATE TABLE faculties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  code CHAR(3) NOT NULL,
  dean VARCHAR(100) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_faculties_code (code),
  UNIQUE KEY uq_faculties_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  DEPARTMENTS : departments inside a faculty
-- ---------------------------------------------------------------------
CREATE TABLE departments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  faculty_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  code CHAR(3) NOT NULL,
  hod_id INT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_departments_code (code),
  UNIQUE KEY uq_departments_faculty_id_name (faculty_id,name),
  FOREIGN KEY (faculty_id) REFERENCES faculties(id),
  FOREIGN KEY (hod_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  COURSES : courses offered
-- ---------------------------------------------------------------------
CREATE TABLE courses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  department_id INT UNSIGNED NOT NULL,
  code VARCHAR(8) NOT NULL,
  title VARCHAR(140) NOT NULL,
  units TINYINT NOT NULL,
  level SMALLINT NOT NULL,
  semester ENUM('first','second') NOT NULL,
  lecturer_id INT UNSIGNED NULL,
  status ENUM('active','retired') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_courses_code (code),
  KEY idx_courses_level (level),
  FOREIGN KEY (department_id) REFERENCES departments(id),
  FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  STUDENTS : the student register (matric number carries a check digit)
-- ---------------------------------------------------------------------
CREATE TABLE students (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  matric_no VARCHAR(16) NOT NULL,
  surname VARCHAR(60) NOT NULL,
  first_name VARCHAR(60) NOT NULL,
  other_names VARCHAR(60) NULL,
  gender ENUM('male','female') NOT NULL,
  date_of_birth DATE NOT NULL,
  department_id INT UNSIGNED NOT NULL,
  level SMALLINT NOT NULL,
  entry_mode ENUM('UTME','Direct Entry','Postgraduate') NOT NULL,
  entry_year SMALLINT NOT NULL,
  state_of_origin VARCHAR(40) NULL,
  phone VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  status ENUM('active','suspended','graduated','withdrawn') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_students_matric_no (matric_no),
  KEY idx_students_level (level),
  KEY idx_students_status (status),
  FOREIGN KEY (department_id) REFERENCES departments(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  REGISTRATIONS : course registration per session
-- ---------------------------------------------------------------------
CREATE TABLE registrations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  student_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  session VARCHAR(9) NOT NULL,
  status ENUM('registered','dropped') NOT NULL DEFAULT 'registered',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_registrations_student_id_course_id_session (student_id,course_id,session),
  KEY idx_registrations_session (session),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  RESULTS : results: entered by the lecturer, approved by the head of department
-- ---------------------------------------------------------------------
CREATE TABLE results (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  registration_id INT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  grade CHAR(1) NOT NULL,
  points TINYINT NOT NULL,
  status ENUM('draft','submitted','approved') NOT NULL DEFAULT 'draft',
  entered_by INT UNSIGNED NOT NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_results_registration_id (registration_id),
  KEY idx_results_status (status),
  FOREIGN KEY (registration_id) REFERENCES registrations(id),
  FOREIGN KEY (entered_by) REFERENCES users(id),
  FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  FEES : school fees per student per session
-- ---------------------------------------------------------------------
CREATE TABLE fees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  student_id INT UNSIGNED NOT NULL,
  session VARCHAR(9) NOT NULL,
  description VARCHAR(120) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('unpaid','part','paid','waived') NOT NULL DEFAULT 'unpaid',
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fees_student_id_session (student_id,session),
  KEY idx_fees_status (status),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  PHOTOS : one passport photograph per record (stored as a BLOB)
-- ---------------------------------------------------------------------
CREATE TABLE photos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  entity VARCHAR(40) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  mime VARCHAR(40) NOT NULL,
  data LONGBLOB NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_photos_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  AUDIT_LOGS : who did what, when, from where (never edited or deleted)
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  username VARCHAR(50) NULL,
  action VARCHAR(50) NOT NULL,
  entity_type VARCHAR(30) NULL,
  entity_id INT UNSIGNED NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_audit_action (action),
  KEY idx_audit_created (created_at),
  KEY idx_audit_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  SETTINGS : key / value configuration editable by the administrator
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  setting_key VARCHAR(60) NOT NULL,
  setting_value TEXT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  RATE_LIMITS : brute-force / abuse protection counters
-- ---------------------------------------------------------------------
CREATE TABLE rate_limits (
  bucket VARCHAR(120) NOT NULL,
  hits INT NOT NULL,
  window_start DATETIME NOT NULL,
  PRIMARY KEY (bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
