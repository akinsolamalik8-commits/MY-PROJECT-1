-- =====================================================================
--  File 2 of 3 : BASE DATA (needed to run the system)
--  Settings, 12 faculties, 23 departments of the case study, and the 'admin' account.
--  First sign-in: admin / Campus@2026  (you will be asked to choose a new password)
-- =====================================================================
SET NAMES utf8mb4;

-- System settings
INSERT INTO settings (setting_key, setting_value) VALUES
  ('current_session', '2026/2027'),
  ('max_units', '24'),
  ('org_name', 'University of Ibadan - Case Study'),
  ('support_email', 'support@example.com');

-- Faculties
INSERT INTO faculties (id, name, code, dean, status, created_at) VALUES
  (1, 'Arts', 'ART', 'Prof. Adebola Oyewole', 'active', '2026-01-31 09:00:00'),
  (2, 'Science', 'SCI', 'Prof. Kemi Adeleke', 'active', '2026-01-31 09:00:00'),
  (3, 'Technology', 'TEC', 'Prof. Tunji Ajayi', 'active', '2026-01-31 09:00:00'),
  (4, 'Social Sciences', 'SOC', 'Prof. Ngozi Anyanwu', 'active', '2026-01-31 09:00:00'),
  (5, 'Education', 'EDU', 'Prof. Samuel Ogundipe', 'active', '2026-01-31 09:00:00'),
  (6, 'Law', 'LAW', 'Prof. Hauwa Abdullahi', 'active', '2026-01-31 09:00:00'),
  (7, 'Agriculture', 'AGR', 'Prof. Peter Okeke', 'active', '2026-01-31 09:00:00'),
  (8, 'Basic Medical Sciences', 'BMS', 'Prof. Yetunde Bakare', 'active', '2026-01-31 09:00:00'),
  (9, 'Clinical Sciences', 'CLS', 'Prof. Ibrahim Garba', 'active', '2026-01-31 09:00:00'),
  (10, 'Public Health', 'PUH', 'Prof. Chioma Nwachukwu', 'active', '2026-01-31 09:00:00'),
  (11, 'Pharmacy', 'PHA', 'Prof. Funmi Ilori', 'active', '2026-01-31 09:00:00'),
  (12, 'Veterinary Medicine', 'VET', 'Prof. Dayo Olaniyan', 'active', '2026-01-31 09:00:00');

-- Departments
INSERT INTO departments (id, faculty_id, name, code, hod_id, status, created_at) VALUES
  (1, 1, 'History', 'HIS', NULL, 'active', '2026-01-31 09:00:00'),
  (2, 1, 'English', 'ENG', NULL, 'active', '2026-01-31 09:00:00'),
  (3, 2, 'Computer Science', 'CSC', NULL, 'active', '2026-01-31 09:00:00'),
  (4, 2, 'Mathematics', 'MTH', NULL, 'active', '2026-01-31 09:00:00'),
  (5, 2, 'Physics', 'PHY', NULL, 'active', '2026-01-31 09:00:00'),
  (6, 2, 'Chemistry', 'CHM', NULL, 'active', '2026-01-31 09:00:00'),
  (7, 3, 'Civil Engineering', 'CVE', NULL, 'active', '2026-01-31 09:00:00'),
  (8, 3, 'Electrical and Electronic Engineering', 'EEE', NULL, 'active', '2026-01-31 09:00:00'),
  (9, 3, 'Mechanical Engineering', 'MEE', NULL, 'active', '2026-01-31 09:00:00'),
  (10, 4, 'Economics', 'ECO', NULL, 'active', '2026-01-31 09:00:00'),
  (11, 4, 'Political Science', 'POS', NULL, 'active', '2026-01-31 09:00:00'),
  (12, 4, 'Sociology', 'SOC', NULL, 'active', '2026-01-31 09:00:00'),
  (13, 5, 'Educational Management', 'EDM', NULL, 'active', '2026-01-31 09:00:00'),
  (14, 5, 'Adult Education', 'ADE', NULL, 'active', '2026-01-31 09:00:00'),
  (15, 6, 'Law', 'LAW', NULL, 'active', '2026-01-31 09:00:00'),
  (16, 7, 'Agricultural Economics', 'AEC', NULL, 'active', '2026-01-31 09:00:00'),
  (17, 7, 'Animal Science', 'ANS', NULL, 'active', '2026-01-31 09:00:00'),
  (18, 8, 'Anatomy', 'ANA', NULL, 'active', '2026-01-31 09:00:00'),
  (19, 8, 'Physiology', 'PHS', NULL, 'active', '2026-01-31 09:00:00'),
  (20, 9, 'Medicine and Surgery', 'MED', NULL, 'active', '2026-01-31 09:00:00'),
  (21, 10, 'Epidemiology and Medical Statistics', 'EPI', NULL, 'active', '2026-01-31 09:00:00'),
  (22, 11, 'Pharmacology', 'PCL', NULL, 'active', '2026-01-31 09:00:00'),
  (23, 12, 'Veterinary Medicine', 'VMD', NULL, 'active', '2026-01-31 09:00:00');

-- Administrator account
INSERT INTO users (id, username, full_name, email, password_hash, role, is_active, must_change_password, failed_attempts, locked_until, last_login_at, created_at, updated_at) VALUES
  (1, 'admin', 'System Administrator', 'admin@example.com', '$2y$10$ME108w/PwPQuR7g75oQrb.U6Grn9uOxNDHO63AzjolBSQCrlc0VzW', 'admin', 1, 1, 0, NULL, NULL, '2026-11-27 09:00:00', '2026-11-27 09:00:00');

