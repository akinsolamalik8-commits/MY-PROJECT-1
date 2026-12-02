# MySQL and VS Code Workbook

A beginner's step-by-step guide to the database of the University Management System, with 32 practice queries. Every query below was **actually executed** on the demo data; the result shown is real.

## 1. Install the tools

1. Install **XAMPP** (Apache + PHP + MySQL) from apachefriends.org, or install PHP and MySQL separately.
2. Install **Visual Studio Code** (code.visualstudio.com).
3. In VS Code open *Extensions* and install: *PHP Intelephense*, *MySQL* (by Weijan Chen) or *SQLTools* with its MySQL driver, and *Live Server* (optional).

## 2. Create the database

Start *MySQL* in the XAMPP control panel. Then open a terminal in the project's `database` folder:

```
mysql -u root -p -e "CREATE DATABASE university_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p university_db < 01_schema.sql
mysql -u root -p university_db < 02_base_data.sql
mysql -u root -p university_db < 03_demo_data.sql
```

(Or use phpMyAdmin -> Import for each file in order.)

## 3. Connect VS Code to MySQL

1. Click the database icon in the left bar -> *Add connection*.
2. Host `127.0.0.1`, port `3306`, user `root`, password (empty on a fresh XAMPP), database `university_db`.
3. Click *Connect*; open a new query file and run the examples below with *Run* (Ctrl+Enter).

## 4. SQL in five minutes

- `SELECT columns FROM table WHERE condition ORDER BY column LIMIT n;` reads data.
- `JOIN` combines tables through foreign keys: `FROM a JOIN b ON b.a_id = a.id`.
- `GROUP BY` with `COUNT`, `SUM`, `AVG` summarises rows.
- `INSERT`, `UPDATE`, `DELETE` change data - always add a `WHERE` to UPDATE/DELETE!

## 5. Practice queries

### Query 1: All faculties

```sql
SELECT code, name, dean FROM faculties ORDER BY name
```

A plain SELECT with ORDER BY.

| code | name | dean |
|---|---|---|
| AGR | Agriculture | Prof. Peter Okeke |
| ART | Arts | Prof. Adebola Oyewole |
| BMS | Basic Medical Sciences | Prof. Yetunde Bakare |
| CLS | Clinical Sciences | Prof. Ibrahim Garba |
| EDU | Education | Prof. Samuel Ogundipe |
| LAW | Law | Prof. Hauwa Abdullahi |

### Query 2: Departments per faculty

```sql
SELECT f.name, COUNT(d.id) AS departments FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id GROUP BY f.id, f.name ORDER BY departments DESC, f.name
```

LEFT JOIN keeps faculties without departments.

| name | departments |
|---|---|
| Science | 4 |
| Social Sciences | 3 |
| Technology | 3 |
| Agriculture | 2 |
| Arts | 2 |
| Basic Medical Sciences | 2 |

### Query 3: Departments and their heads

```sql
SELECT d.code, d.name, u.full_name AS head FROM departments d LEFT JOIN users u ON u.id = d.hod_id ORDER BY d.code LIMIT 10
```

LEFT JOIN with NULL results.

| code | name | head |
|---|---|---|
| ADE | Adult Education |  |
| AEC | Agricultural Economics |  |
| ANA | Anatomy |  |
| ANS | Animal Science |  |
| CHM | Chemistry |  |
| CSC | Computer Science | Prof. Oluwaseun Adewale |

### Query 4: Departments with no head

```sql
SELECT code, name FROM departments WHERE hod_id IS NULL ORDER BY code LIMIT 10
```

Finding NULL values.

| code | name |
|---|---|
| ADE | Adult Education |
| AEC | Agricultural Economics |
| ANA | Anatomy |
| ANS | Animal Science |
| CHM | Chemistry |
| CVE | Civil Engineering |

### Query 5: Courses per department

```sql
SELECT d.code, COUNT(c.id) AS courses FROM departments d JOIN courses c ON c.department_id = d.id GROUP BY d.id, d.code ORDER BY courses DESC, d.code LIMIT 8
```

JOIN and GROUP BY.

| code | courses |
|---|---|
| ADE | 6 |
| AEC | 6 |
| ANA | 6 |
| ANS | 6 |
| CHM | 6 |
| CSC | 6 |

### Query 6: Courses per level

```sql
SELECT level, COUNT(*) AS courses FROM courses GROUP BY level ORDER BY level
```

Counts per category.

| level | courses |
|---|---|
| 100 | 46 |
| 200 | 46 |
| 300 | 46 |

### Query 7: Total units per semester

```sql
SELECT semester, SUM(units) AS units FROM courses GROUP BY semester
```

SUM aggregate.

| semester | units |
|---|---|
| first | 184 |
| second | 230 |

### Query 8: Courses with no lecturer

```sql
SELECT code, title FROM courses WHERE lecturer_id IS NULL ORDER BY code LIMIT 8
```

Finding NULL values.

| code | title |
|---|---|
| ADE 101 | Introduction to Adult Education |
| ADE 102 | Principles of Adult Education |
| ADE 201 | Intermediate Adult Education I |
| ADE 202 | Intermediate Adult Education II |
| ADE 301 | Advanced Adult Education I |
| ADE 302 | Advanced Adult Education II |

### Query 9: Workload per lecturer

```sql
SELECT u.full_name, COUNT(c.id) AS courses FROM users u JOIN courses c ON c.lecturer_id = u.id GROUP BY u.id, u.full_name ORDER BY courses DESC
```

Counting child rows.

| full_name | courses |
|---|---|
| Dr. Aisha Bello | 18 |
| Dr. Femi Ogunleye | 18 |
| Dr. Chinedu Okafor | 6 |

### Query 10: Course level matches its code (should be 0 mistakes)

```sql
SELECT COUNT(*) AS wrong FROM courses WHERE SUBSTR(code, 5, 1) * 100 <> level
```

Consistency check; should be 0.

| wrong |
|---|
| 0 |

### Query 11: Students by level

```sql
SELECT level, COUNT(*) AS students FROM students GROUP BY level ORDER BY level
```

Counts per category.

| level | students |
|---|---|
| 100 | 38 |
| 200 | 38 |
| 300 | 38 |
| 400 | 19 |

### Query 12: Students by status

```sql
SELECT status, COUNT(*) AS total FROM students GROUP BY status ORDER BY total DESC
```

Status distribution.

| status | total |
|---|---|
| active | 127 |
| suspended | 6 |

### Query 13: Students by faculty

```sql
SELECT f.code, COUNT(s.id) AS students FROM students s JOIN departments d ON d.id = s.department_id JOIN faculties f ON f.id = d.faculty_id GROUP BY f.id, f.code ORDER BY students DESC
```

A three-table join.

| code | students |
|---|---|
| SCI | 62 |
| SOC | 34 |
| TEC | 12 |
| ART | 9 |
| LAW | 8 |
| AGR | 4 |

### Query 14: Students by gender

```sql
SELECT gender, COUNT(*) AS total FROM students GROUP BY gender
```

Simple grouping.

| gender | total |
|---|---|
| female | 76 |
| male | 57 |

### Query 15: Students by mode of entry

```sql
SELECT entry_mode, COUNT(*) AS total FROM students GROUP BY entry_mode ORDER BY total DESC
```

Counts per category.

| entry_mode | total |
|---|---|
| UTME | 122 |
| Direct Entry | 11 |

### Query 16: Matric numbers start with the faculty code (mistakes should be 0)

```sql
SELECT COUNT(*) AS wrong FROM students s JOIN departments d ON d.id = s.department_id JOIN faculties f ON f.id = d.faculty_id WHERE SUBSTR(s.matric_no, 1, 3) <> f.code
```

Consistency check; should be 0.

| wrong |
|---|
| 0 |

### Query 17: Newest students

```sql
SELECT matric_no, surname, first_name FROM students ORDER BY id DESC LIMIT 5
```

Newest first.

| matric_no | surname | first_name |
|---|---|---|
| CLS/23/000010 | Adebayo | Aliyu |
| CLS/24/000029 | Oyelaran | Halima |
| CLS/24/000017 | Okafor | Folake |
| CLS/25/000013 | Oyelaran | Nneka |
| AGR/25/000013 | Onyema | Nasir |

### Query 18: Registrations per session

```sql
SELECT session, status, COUNT(*) AS total FROM registrations GROUP BY session, status ORDER BY session, status
```

Grouping by two columns.

| session | status | total |
|---|---|---|
| 2025/2026 | registered | 342 |
| 2026/2027 | dropped | 19 |
| 2026/2027 | registered | 339 |

### Query 19: Most popular courses (current session)

```sql
SELECT c.code, COUNT(*) AS students FROM registrations g JOIN courses c ON c.id = g.course_id WHERE g.session = '2026/2027' AND g.status = 'registered' GROUP BY c.id, c.code ORDER BY students DESC, c.code LIMIT 5
```

ORDER BY ... LIMIT.

| code | students |
|---|---|
| CSC 101 | 24 |
| CSC 102 | 23 |
| CSC 202 | 18 |
| CSC 201 | 17 |
| ECO 101 | 11 |

### Query 20: Registered above the student's level (should be 0)

```sql
SELECT COUNT(*) AS wrong FROM registrations g JOIN students s ON s.id = g.student_id JOIN courses c ON c.id = g.course_id WHERE g.status = 'registered' AND c.level > s.level
```

Rule proof; should be 0.

| wrong |
|---|
| 0 |

### Query 21: Registered without any fee record (should be 0)

```sql
SELECT COUNT(*) AS wrong FROM registrations g WHERE g.session = '2026/2027' AND g.status = 'registered' AND NOT EXISTS (SELECT 1 FROM fees f WHERE f.student_id = g.student_id AND f.session = g.session AND f.status IN ('part','paid','waived'))
```

NOT EXISTS subquery; should be 0.

| wrong |
|---|
| 0 |

### Query 22: Results by status

```sql
SELECT status, COUNT(*) AS total FROM results GROUP BY status ORDER BY total DESC
```

Status distribution.

| status | total |
|---|---|
| approved | 346 |
| draft | 9 |
| submitted | 4 |

### Query 23: Grade distribution (approved results)

```sql
SELECT grade, COUNT(*) AS total FROM results WHERE status = 'approved' GROUP BY grade ORDER BY grade
```

Filter before grouping.

| grade | total |
|---|---|
| A | 101 |
| B | 64 |
| C | 65 |
| D | 35 |
| E | 18 |
| F | 63 |

### Query 24: Average score per course (top 5)

```sql
SELECT c.code, ROUND(AVG(r.score), 1) AS average FROM results r JOIN registrations g ON g.id = r.registration_id JOIN courses c ON c.id = g.course_id WHERE r.status = 'approved' GROUP BY c.id, c.code ORDER BY average DESC, c.code LIMIT 5
```

AVG with a join.

| code | average |
|---|---|
| ENG 102 | 87.7 |
| CVE 201 | 87.5 |
| EEE 201 | 83.0 |
| MTH 202 | 79.3 |
| CVE 202 | 78.5 |

### Query 25: Grades match scores (mistakes should be 0)

```sql
SELECT COUNT(*) AS wrong FROM results WHERE (score >= 70 AND grade <> 'A') OR (score < 40 AND grade <> 'F')
```

Consistency check; should be 0.

| wrong |
|---|
| 0 |

### Query 26: Maker-checker proof: entered_by equals approved_by?

```sql
SELECT COUNT(*) AS self_approved FROM results WHERE approved_by IS NOT NULL AND approved_by = entered_by
```

Should always be 0.

| self_approved |
|---|
| 0 |

### Query 27: Approved results without an approver (should be 0)

```sql
SELECT COUNT(*) AS wrong FROM results WHERE status = 'approved' AND approved_by IS NULL
```

Should be 0.

| wrong |
|---|
| 0 |

### Query 28: CGPA of the first students

```sql
SELECT s.matric_no, ROUND(SUM(r.points * c.units) * 1.0 / SUM(c.units), 2) AS cgpa FROM results r JOIN registrations g ON g.id = r.registration_id JOIN courses c ON c.id = g.course_id JOIN students s ON s.id = g.student_id WHERE r.status = 'approved' GROUP BY s.id, s.matric_no ORDER BY cgpa DESC, s.matric_no LIMIT 5
```

Weighted average with SUM / SUM.

| matric_no | cgpa |
|---|---|
| SCI/25/000084 | 5.0 |
| SCI/25/000176 | 5.0 |
| SOC/25/000107 | 5.0 |
| SCI/24/000086 | 4.75 |
| LAW/25/000021 | 4.67 |

### Query 29: Fees by status (current session)

```sql
SELECT status, COUNT(*) AS students, SUM(amount) AS due, SUM(amount_paid) AS paid FROM fees WHERE session = '2026/2027' GROUP BY status ORDER BY status
```

Several aggregates at once.

| status | students | due | paid |
|---|---|---|---|
| paid | 82 | 14980000 | 14980000 |
| part | 33 | 5890000 | 2945000 |
| unpaid | 18 | 3140000 | 0 |

### Query 30: Outstanding balance (current session)

```sql
SELECT SUM(amount - amount_paid) AS outstanding FROM fees WHERE session = '2026/2027' AND status IN ('unpaid','part')
```

Arithmetic inside SUM.

| outstanding |
|---|
| 6085000 |

### Query 31: Users by role

```sql
SELECT role, COUNT(*) AS total FROM users GROUP BY role
```

Account overview.

| role | total |
|---|---|
| admin | 1 |
| auditor | 1 |
| bursar | 1 |
| hod | 2 |
| lecturer | 3 |
| registrar | 1 |

### Query 32: Latest audit events

```sql
SELECT created_at, username, action FROM audit_logs ORDER BY id DESC LIMIT 5
```

Newest first.

| created_at | username | action |
|---|---|---|
| 2026-11-30 00:10:16 | admin | auth.login |
| 2026-11-30 00:10:16 | auditor | auth.login |
| 2026-11-30 00:10:16 | bursar | auth.login |
| 2026-11-30 00:10:16 | lecturer | auth.login |
| 2026-11-30 00:10:16 | hod | auth.login |

## 6. Backup and restore

```
mysqldump -u root -p university_db > backup.sql
mysql -u root -p university_db < backup.sql
```

## 7. Common problems

| Problem | Fix |
|---|---|
| Access denied for user | Wrong password: edit config.local.php and the VS Code connection |
| Unknown database | Run the CREATE DATABASE command first |
| Cannot connect | MySQL is not started in XAMPP |
| Import stops with an error | Import 01 first, then 02, then 03 - the order matters (foreign keys) |

