# University Management System

## Project Report

## Abstract

This project presents a web-based University Management System built as an academic case study of the University of Ibadan (UI), Nigeria. The system manages the academic record of a university: faculties, departments and courses, students with matric numbers protected by a Verhoeff check digit, course registration that depends on school fees and a unit limit, results that a lecturer enters and a head of department approves, automatic grading on the five-point scale, GPA, CGPA and class of degree, and school fees with part payment and waivers. A dashboard, reports, an administrator panel, an audit log, a Lab (GPA, class of degree, unit load and a matric-number checker) and a Demo pack complete the system. It is written in PHP with a JavaScript front end and a MySQL database and is covered by an automated test suite.

# Chapter 1 - Introduction

## 1.1 Background

The **University of Ibadan (UI)**, founded in 1948, is Nigeria's first university. It is organised into faculties, each made of departments, and students are identified by a matriculation (matric) number. Each session, students register the courses of their level, sit examinations and receive grades on a **five-point scale** (A = 5 down to F = 0). Lecturers submit scores, heads of department approve them, and the grade point average (GPA) and cumulative grade point average (CGPA) decide the class of degree. Universities face familiar problems: students registering courses above their level or beyond the unit limit, scores changed after approval, a lecturer approving his or her own results, and fees records that do not match registration. This project uses no real university data: every student, lecturer and score is invented.

## 1.2 Statement of the problem

When records are kept on paper or in separate spreadsheets, matric numbers are mistyped, students register more units than allowed or courses above their level, scores are altered after approval, the same person can enter and approve a result, GPA is calculated inconsistently, and nobody can easily see who has paid fees or which results are waiting for approval.

## 1.3 Aim and objectives

**Aim:** To design and build a secure, easy-to-use University Management System that records students, courses, registrations, results and fees, enforces the academic rules automatically and reports GPA, class of degree and fee collection.

**Objectives:**

1. Manage faculties, departments and courses with coded course numbers (e.g. CSC 101).
2. Register students with matric numbers protected by a check digit.
3. Allow course registration only for active students with paid fees, courses not above their level, and within the unit limit.
4. Let the course lecturer enter scores and calculate grades automatically on the five-point scale.
5. Require the head of the department to approve results, and let the head return them with a reason.
6. Calculate GPA, CGPA and class of degree from approved results only.
7. Record school fees with part payment, full payment and waivers.
8. Provide a dashboard, reports, an admin panel, an audit trail, a Lab and a Demo pack.

## 1.4 Scope

Covers the academic office of a university with a selection of 12 faculties and 23 departments, with invented data and a simplified fee structure. It does not include a student portal, timetables, hostel management, online payment or integration with any real UI system.

## 1.5 Significance

The system shows how simple rules - never the same person entering and approving a result, never a registration that breaks the unit limit - improve the quality of academic records, and gives students a complete example of a secure PHP/MySQL application.

## 1.6 Limitations (honest statement)

- All data are invented; the system is not connected to, or approved by, the University of Ibadan.
- The fee structure is simplified (one fee record per student per session) and no online payment is included.
- There is no student portal: students do not sign in. Staff roles are admin, registrar, head of department, lecturer, bursar and auditor.
- Tests ran on an SQLite copy of the schema because MySQL was not available in the build environment; the SQL files use standard MySQL syntax and should be imported and checked on your own MySQL.
- GitHub Pages cannot run PHP or MySQL; it can only host the offline demo file.

# Chapter 2 - Case study and review

## 2.1 The University of Ibadan

The University of Ibadan (UI) is Nigeria's oldest university. Its academic work is organised in faculties (for example Arts, Science, Technology, Social Sciences, Law and Agriculture), each containing departments that own the courses and the students of a programme.

## 2.2 How the academic year works

| Concept | Role in the case study |
|---|---|
| Faculty / department | Structure; the department head approves results |
| Course | Code such as CSC 101; the first digit is the level; has units and a lecturer |
| Student | Identified by a matric number; belongs to a department and a level |
| Registration | A student's course in a session; needs paid fees and respects the unit limit |
| Result | Score, grade and points; entered by the lecturer, approved by the head |
| Fees | One record per student per session |

## 2.3 Grading

A = 70 and above (5 points), B = 60-69 (4), C = 50-59 (3), D = 45-49 (2), E = 40-44 (1), F = below 40 (0). GPA is the units-weighted average of points. Classes: First 4.50-5.00, Second Upper 3.50-4.49, Second Lower 2.40-3.49, Third 1.50-2.39, Pass 1.00-1.49.

## 2.4 Why a simulation

The real systems of a university are large and hold confidential data. This project reproduces their logic on a small scale with invented data so that a student can show how registration, results and fees work.

# Chapter 3 - Requirements analysis

## 3.1 Users (actors)

| Role | Responsibilities in the system |
|---|---|
| admin | Full control: users, settings, faculties, departments, admin panel and every report. |
| registrar | Registrar / records: registers students, manages courses and course registration. |
| hod | Head of department: approves results of the department. |
| lecturer | Lecturer: enters results for his or her own courses. |
| bursar | Bursar: raises school fees and records payments. |
| auditor | Read-only: records, reports and the audit log. |

## 3.2 Functional requirements

Each module below is a working screen in the application.

| Module | What it does | Who may open it |
|---|---|---|
| Faculties | The faculties of the case-study university (a selection). The 3-letter code starts every matric number of the faculty's students. | admin, registrar, hod, lecturer, bursar, auditor |
| Departments | Departments of each faculty. The head of department approves the results of the department's courses. | admin, registrar, hod, lecturer, bursar, auditor |
| Courses | Courses offered. The first digit of the code is the level (CSC 101 is a 100-level course). Only the assigned lecturer can enter results. | admin, registrar, hod, lecturer, bursar, auditor |
| Students | The student register. Every student gets a matric number whose last digit is a Verhoeff check digit. CGPA is calculated from approved results. | admin, registrar, hod, lecturer, bursar, auditor |
| Course registration | Register a student for a course in the current session. The student must have paid at least part of the session's fees, the course level must not be above the student's level, and a semester cannot exceed the unit limit. | admin, registrar, hod, lecturer, auditor |
| Results | The lecturer of a course enters each score; the grade is calculated automatically. The lecturer submits and the head of department (a different person) approves. Approved results count towards GPA. | admin, registrar, hod, lecturer, auditor |
| School fees | One fee record per student per session. Part payment (50%) is enough to register courses; the balance can be paid later. Amounts in naira (₦). | admin, registrar, bursar, auditor |

## 3.3 Business rules the system enforces

| # | Rule | Where enforced |
|---|---|---|
| 1 | Matric numbers have the form FAC/YY/SERIAL+check digit and the last digit is a Verhoeff check | Verhoeff + Hooks::number |
| 2 | Grade scale: A 70+, B 60-69, C 50-59, D 45-49, E 40-44, F below 40 | Hooks::grade |
| 3 | GPA = sum(points x units) / sum(units); CGPA uses approved results only | Hooks::gpa |
| 4 | Class of degree from CGPA: First 4.50+, Second Upper 3.50+, Second Lower 2.40+, Third 1.50+, Pass 1.00+ | Hooks::classify |
| 5 | The first digit of a course code is the level (CSC 101 = 100 level) | Hooks::courseLevel |
| 6 | A student may not register a course above his or her level | Hooks::registration_validate |
| 7 | Registration needs part, full or waived fees for the current session | Hooks::canRegister |
| 8 | Units in one semester may not exceed the limit (default 24) | Hooks::checkLoad |
| 9 | Only the course lecturer enters a score; only a draft can be edited | Hooks::result_validate |
| 10 | The head of the owning department approves; the person who entered cannot approve | maker_checker + Hooks::result_approve |
| 11 | A course with a result cannot be dropped | Hooks::registration_drop |
| 12 | Waiving a fee needs a reason and the administrator | fees.waive + prompt |

## 3.4 Non-functional requirements

| Requirement | How it is met |
|---|---|
| Security | Hashed passwords (bcrypt), CSRF tokens on every change, account lock-out, rate limiting, prepared statements, role-based permissions, audit log |
| Responsive | One layout for phone, tablet and desktop (tables turn into cards on phones) |
| Accessible | Keyboard navigation, labels on every field, high-contrast colours, dark mode |
| Portable | Plain PHP 8.1+, MySQL/MariaDB, no framework to install |
| Maintainable | 7 modules described by one configuration file; business rules kept in one rule file |
| Auditable | Every sign-in, create, edit and decision is written to an append-only log |

# Chapter 4 - System design

## 4.1 Architecture

The system is a three-tier web application:

```
Browser (HTML + CSS + JavaScript single-page app)
      |  JSON over HTTPS  (api/index.php?r=/...)
      v
PHP 8 API  -> Router -> Controller -> Rules (Hooks) -> Db (PDO)
      |
      v
MySQL / MariaDB database
```

The front end is a single-page application: after sign-in the browser never reloads; it asks the API for data and redraws the screen. The API is stateless apart from the PHP session that identifies the signed-in user.

## 4.2 Database design

The database has **12 tables**. Relationships are enforced with foreign keys.

```
faculties 1---* departments (hod_id -> users)
departments 1---* courses (lecturer_id -> users)
departments 1---* students
students 1---* registrations *---1 courses
registrations 1---1 results (entered_by, approved_by -> users)
students 1---* fees
users 1---* audit_logs
```

## 4.3 Role and permission matrix

| Permission | admin | registrar | hod | lecturer | bursar | auditor |
|---|---|---|---|---|---|---|
| dashboard.view | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| students.view | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| students.create | ✔ | ✔ |  |  |  |  |
| students.edit | ✔ | ✔ |  |  |  |  |
| courses.view | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| courses.manage | ✔ | ✔ |  |  |  |  |
| registrations.view | ✔ | ✔ | ✔ | ✔ |  | ✔ |
| registrations.manage | ✔ | ✔ |  |  |  |  |
| results.view | ✔ | ✔ | ✔ | ✔ |  | ✔ |
| results.enter |  |  |  | ✔ |  |  |
| results.approve | ✔ |  | ✔ |  |  |  |
| fees.view | ✔ | ✔ |  |  | ✔ | ✔ |
| fees.create | ✔ |  |  |  | ✔ |  |
| fees.pay |  |  |  |  | ✔ |  |
| fees.waive | ✔ |  |  |  |  |  |
| academics.view | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| academics.manage | ✔ |  |  |  |  |  |
| reports.view | ✔ | ✔ | ✔ |  | ✔ | ✔ |
| audit.view | ✔ |  |  |  |  | ✔ |
| users.manage | ✔ |  |  |  |  |  |
| settings.manage | ✔ |  |  |  |  |  |

## 4.4 Key workflows

### Registration

Bursar raises the *School fee* of a student and records at least a 50% payment -> the registrar registers the student for courses of his or her level -> the system checks status, level, fees, duplicates and the unit limit.

### Results (maker-checker)

The course **lecturer** enters a score; grade and points are calculated -> *Submit to HOD* -> the **head of department** (never the person who entered) approves or returns the result with a reason. Only approved results count towards GPA.

### Fees

Bursar records 50% or full payment; the administrator can waive a balance with a recorded reason.

# Chapter 5 - Implementation

## 5.1 Technology

| Layer | Technology | Why |
|---|---|---|
| Back end | PHP 8.1+ (strict types, PDO) | Widely available on school and shared hosting |
| Front end | Vanilla JavaScript (ES modules), CSS | No build step; opens anywhere |
| Database | MySQL 5.7+ / MariaDB 10.3+ (InnoDB, utf8mb4) | Free, reliable, transactional |
| Tests | PHP test-suite on SQLite copy | Runs without MySQL installed |

## 5.2 Modules

| Module | Purpose |
|---|---|
| Dashboard | Students, registrations, results awaiting approval, fee collection, charts |
| Students | Register with matric numbers, CGPA from approved results |
| Course registration | Rules for level, fees and unit load |
| Results | Lecturer enters, head approves, grading |
| School fees | Part and full payment, waivers, balances |
| Faculties, departments, courses | Academic structure |
| Lab and Demo pack | GPA, class, unit load, matric checker; scripted scenarios |
| Reports, system report, audit, admin panel | Management figures and accountability |

## 5.3 Security measures

| Threat | Defence |
|---|---|
| Guessing passwords | 5 wrong attempts lock the account for 15 minutes; rate-limited login; bcrypt hashes |
| Forged requests (CSRF) | Every POST/PUT needs a secret token header; wrong token = HTTP 419 |
| SQL injection | Only prepared statements; search text is escaped |
| Cross-site scripting | All output is HTML-escaped by the template helper |
| Privilege abuse | Permission check on every endpoint, not just the menu |
| One person abusing authority | Maker-checker: the requester can never approve their own request |
| Tampering | Audit log of every action with user, time and IP address |
| Leaking secrets to GitHub | Real passwords live in `config.local.php`, which `.gitignore` excludes |

# Chapter 6 - Testing

The project ships with **162 automated checks** (`php tests/run_tests.php`). They sign in as every role and call the real API.

## 6.1 Checks by area

| Area | Checks |
|---|---|
| Public configuration & sign-in | 15 |
| Every role can sign in and sees only its own menu | 12 |
| User management | 19 |
| Settings | 4 |
| Audit log | 7 |
| Admin panel, demo pack, lab, reports | 22 |
| Faculties, departments and courses | 13 |
| Students and matric numbers | 10 |
| School fees | 5 |
| Course registration rules | 10 |
| Unit-load limit | 6 |
| Results workflow (lecturer enters, head of department approves) | 21 |
| Fee payment and waiver | 6 |
| Dashboard, reports, demo & lab | 12 |
| **Total** | **162** |


## 6.2 Defence-pack scenarios (executed by the system)

| Scenario | Input | Expected | System answered |
|---|---|---|---|
| Genuine matric number | SCI/26/000015 | accepted | accepted |
| One digit mistyped | SCI/26/000016 | blocked | blocked |
| Two neighbouring digits swapped | SCI/26/000105 | blocked | blocked |
| Score of 69 | 69 | B | B |
| Score of 70 | 70 | A | A |
| Score of 39 | 39 | F | F |
| Three courses: 70, 60 and 50 (3 units each) | 70:3, 60:3, 50:3 | 4 | 4 |
| CGPA of 4.50 | 4.50 | First Class | First Class |
| CGPA of 2.39 | 2.39 | Third Class | Third Class |
| 21 units already, adding a 4-unit course | 21 + 4, limit 24 | blocked | blocked |
| 21 units already, adding a 3-unit course | 21 + 3, limit 24 | accepted | accepted |
| Student whose fees are unpaid | unpaid | blocked | blocked |
| Student who paid part of the fees | part | accepted | accepted |

# Chapter 7 - Conclusion

## 7.1 Summary

The University Management System meets its objectives: it records students, courses, registrations, results and fees, enforces the main academic rules, requires a head of department to approve results and calculates GPA and class of degree from approved scores, with an audit trail. The automated tests and the in-system demonstration pack show that each rule behaves as designed.

## 7.2 Recommendations and future work

- Student portal for registration, results and fee payment.
- Online payment gateway for school fees.
- Timetable and examination scheduling.
- Transcripts and graduation clearance.
- Semester-level GPA and carry-over course handling.
- Independent security review before any real use.

## References

1. PHP Manual - php.net/manual.
2. MySQL 8.0 Reference Manual - dev.mysql.com/doc.
3. OWASP Top 10 and Cheat Sheet Series - owasp.org.
4. Verhoeff, J. (1969). Error Detecting Decimal Codes. Mathematisch Centrum, Amsterdam.
5. University of Ibadan - ui.edu.ng.
6. National Universities Commission (NUC), Nigeria - nuc.edu.ng.
7. Mozilla Developer Network (MDN) - JavaScript and CSS documentation.

# Appendix A - Data dictionary

### Table `audit_logs` (24 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| user_id | INT | FK |
| username | VARCHAR(50) |  |
| action | VARCHAR(50) |  |
| entity_type | VARCHAR(30) |  |
| entity_id | INT | FK |
| details | TEXT |  |
| ip_address | VARCHAR(45) |  |
| created_at | DATETIME |  |

### Table `courses` (138 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| department_id | INT | FK |
| code | VARCHAR(8) |  |
| title | VARCHAR(140) |  |
| units | TINYINT |  |
| level | SMALLINT |  |
| semester | TEXT |  |
| lecturer_id | INT | FK |
| status | TEXT |  |
| created_at | DATETIME |  |

### Table `departments` (23 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| faculty_id | INT | FK |
| name | VARCHAR(100) |  |
| code | CHAR(3) |  |
| hod_id | INT | FK |
| status | TEXT |  |
| created_at | DATETIME |  |

### Table `faculties` (12 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| name | VARCHAR(100) |  |
| code | CHAR(3) |  |
| dean | VARCHAR(100) |  |
| status | TEXT |  |
| created_at | DATETIME |  |

### Table `fees` (228 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| student_id | INT | FK |
| session | VARCHAR(9) |  |
| description | VARCHAR(120) |  |
| amount | DECIMAL(12,2) |  |
| amount_paid | DECIMAL(12,2) |  |
| status | TEXT |  |
| note | VARCHAR(255) |  |
| created_by | INT | FK |
| created_at | DATETIME |  |

### Table `photos` (0 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| entity | VARCHAR(40) |  |
| entity_id | INT | FK |
| mime | VARCHAR(40) |  |
| data | LONGBLOB |  |
| updated_at | DATETIME |  |

### Table `registrations` (700 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| student_id | INT | FK |
| course_id | INT | FK |
| session | VARCHAR(9) |  |
| status | TEXT |  |
| created_by | INT | FK |
| created_at | DATETIME |  |

### Table `results` (359 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| registration_id | INT | FK |
| score | TINYINT |  |
| grade | CHAR(1) |  |
| points | TINYINT |  |
| status | TEXT |  |
| entered_by | INT |  |
| approved_by | INT |  |
| approved_at | DATETIME |  |
| note | VARCHAR(255) |  |
| created_at | DATETIME |  |
| updated_at | DATETIME |  |

### Table `settings` (4 demo rows)

| Column | Type | Key |
|---|---|---|
| setting_key | VARCHAR(60) | PK |
| setting_value | TEXT |  |

### Table `students` (133 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| matric_no | VARCHAR(16) |  |
| surname | VARCHAR(60) |  |
| first_name | VARCHAR(60) |  |
| other_names | VARCHAR(60) |  |
| gender | TEXT |  |
| date_of_birth | DATE |  |
| department_id | INT | FK |
| level | SMALLINT |  |
| entry_mode | TEXT |  |
| entry_year | SMALLINT |  |
| state_of_origin | VARCHAR(40) |  |
| phone | VARCHAR(20) |  |
| email | VARCHAR(150) |  |
| status | TEXT |  |
| created_by | INT | FK |
| created_at | DATETIME |  |
| updated_at | DATETIME |  |

### Table `users` (9 demo rows)

| Column | Type | Key |
|---|---|---|
| id | INTEGER | PK |
| username | VARCHAR(50) |  |
| full_name | VARCHAR(120) |  |
| email | VARCHAR(150) |  |
| password_hash | VARCHAR(255) |  |
| role | TEXT |  |
| is_active | TINYINT(1) |  |
| must_change_password | TINYINT(1) |  |
| failed_attempts | INT |  |
| locked_until | DATETIME |  |
| last_login_at | DATETIME |  |
| created_at | DATETIME |  |
| updated_at | DATETIME |  |
