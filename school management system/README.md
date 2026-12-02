# University Management System - University of Ibadan

A case study of the University of Ibadan (UI): student records, course registration, results entered by lecturers and approved by heads of department, GPA and class of degree, and school fees.

> **Academic project.** Academic project - not an official University of Ibadan system. All students, staff, scores and fees are invented.


## Features

- Faculties
- Departments
- Courses
- Students
- Course registration
- Results
- School fees
- Dashboard, management reports, detailed system report, administrator panel
- Lab (calculators and number checker) and a Demo pack of 13 verification scenarios
- Role-based access, CSRF protection, account lock-out, audit log, maker-checker approvals

## Quick start (XAMPP, 5 minutes)

1. Copy this folder to `C:\xampp\htdocs\`.
2. In phpMyAdmin create a database called `university_db` (collation `utf8mb4_unicode_ci`) and import, in order: `database/01_schema.sql`, `database/02_base_data.sql`, `database/03_demo_data.sql` (demo data is optional).
3. Copy `api/config/config.local.sample.php` to `api/config/config.local.php` and enter your MySQL password. **Never commit `config.local.php`** (it is in `.gitignore`).
4. Open `http://localhost/ui-university-management-system/` and sign in.

Run `php tools/check_install.php` to check your setup.

## Demo accounts

Password for every demo account: `Campus@2026`

- `admin` - Full control: users, settings, faculties, departments, admin panel and every report.
- `registrar` - Registrar / records: registers students, manages courses and course registration.
- `hod` - Head of department: approves results of the department.
- `lecturer` - Lecturer: enters results for his or her own courses.
- `bursar` - Bursar: raises school fees and records payments.
- `auditor` - Read-only: records, reports and the audit log.

Set `demo_mode` to `false` in `config.local.php` before any real use.

## Files

| Path | Purpose |
|---|---|
| `index.html` | Application (needs PHP + MySQL) |
| `project-page.html` | The same front end as one file (still needs `api/`) |
| `offline-demo.html` | **Offline demo** - open it in any browser, no server needed. Browse, search, run the lab. Changes are not saved |
| `api/` | PHP back end (`config/resources.php` describes every module, `controllers/Hooks.php` holds the business rules) |
| `database/` | MySQL schema, base data, demo data |
| `tests/` | 162 automated checks - run `php tests/run_tests.php` |
| `docs/` | 7 PDF manuals + sources |

## Manuals

1. Project Report · 2. Installation & Deployment Guide · 3. User Manual · 4. Technical Documentation · 5. Defence & Presentation Guide · 7. MySQL & VS Code Workbook

## Honest limits

- GitHub Pages cannot run PHP or MySQL; use XAMPP or a PHP host. Only `offline-demo.html` works without a server.
- Automated tests ran on a SQLite copy of the schema; import the SQL on your own MySQL and run `tools/check_install.php`.
- All people, numbers and records are invented.

