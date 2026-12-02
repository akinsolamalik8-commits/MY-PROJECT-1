# Technical Documentation

## 1. Overview

University Management System is a PHP 8 + JavaScript + MySQL application. A small **generic engine** turns the configuration file `api/config/resources.php` into REST endpoints and screens, so the 7 business modules share one tested code path.

## 2. Folder structure

```
ui-university-management-system/
  index.html              single-page app shell
  assets/css/app.css      responsive styles (light + dark)
  assets/js/              main.js (router, shell), api.js, ui.js, util.js, charts.js
  assets/js/views/        resource.js (generic list/detail/form), dashboard, reports, admin, lab, demo, users, audit, settings
  api/index.php           front controller + route table
  api/core/               Router, Http, Db (PDO), Auth, Validator, Audit, Settings, Project, Photo, Verhoeff
  api/controllers/        ResourceController (engine), Hooks (business rules), Provider (reports), Generic, Meta, Auth, User, Audit
  api/config/             config.php, project.php, permissions.php, resources.php
  database/               01_schema.sql, 02_base_data.sql, 03_demo_data.sql
  tests/                  run_tests.php + api_test.php (automated)
  tools/                  check_install.php, generate_demo_data.php, export_docinfo.php
  docs/                   the PDF manuals
```

## 3. Request life-cycle

1. The browser calls `api/index.php?r=/r/courses` (the `?r=` form works on every server).
2. `Router` matches the route and calls a controller method.
3. `Auth::require('permission')` checks the session, the CSRF token (for changes) and the role.
4. `Validator` cleans every input against the rules in `resources.php`.
5. The matching rule in `Hooks` runs (for example *cell is full*).
6. `Db` (PDO prepared statements) writes inside a transaction; `Audit::log` records who did what.
7. JSON comes back; `resource.js` redraws the screen.

## 4. REST API

All responses are JSON. Errors use `{ "error": "..." }` or `{ "errors": { field: message } }` with HTTP 401, 403, 404, 409, 419 or 422.

| Method | Path | Purpose |
|---|---|---|
| GET | /auth/config | Public settings and login text |
| POST | /auth/login | Sign in (rate-limited) |
| POST | /auth/logout | Sign out |
| GET | /auth/me | Current user and permissions |
| POST | /auth/change-password | Change own password |
| GET | /meta | Navigation, roles and resource definitions |
| GET | /r/{resource} | List with search, filters, paging, CSV |
| POST | /r/{resource} | Create |
| GET | /r/{resource}/{id} | Read one |
| PUT | /r/{resource}/{id} | Update |
| POST | /r/{resource}/{id}/do/{action} | Workflow action (approve, reject, dispense ...) |
| GET | /r/{resource}/options | Drop-down options |
| GET | /dashboard | KPIs, charts, lists |
| GET | /reports/summary | Management report |
| GET | /reports/system | Detailed system report |
| GET | /admin/overview | Admin panel data |
| GET | /demo/scenarios | Demo pack (add ?run=1 to execute) |
| GET | /lab/meta, /lab/run/{id}, /lab/check | Calculators and number checker |
| GET/POST/PUT | /users... | User administration |
| GET | /audit | Audit log (search, filter, CSV) |
| GET/PUT | /settings | System settings |

Resources available: `faculties`, `departments`, `courses`, `students`, `registrations`, `results`, `fees`.

## 5. Describing a module (resources.php)

```php
'courses' => [
  'title' => 'Courses', 'table' => 'courses',
  'perm'  => ['view' => ..., 'create' => ..., 'edit' => ...],
  'fields' => [ 'name' => ['label'=>'Name','type'=>'text','rule'=>'required|string|max:60','list'=>true], ... ],
  'actions' => [ 'approve' => ['perm'=>..., 'maker_checker'=>'requested_by', 'set'=>['status'=>'approved']] ],
  'hooks' => ['validate' => 'some_rule', 'before_create' => 'prepare_row'],
]
```

To add a new module: add one block here, one table in `01_schema.sql`, permissions in `permissions.php`, a menu line in `project.php`. No new controller is needed.

## 6. Business rules (Hooks)

| Hook / function | What it does |
|---|---|
| Hooks::number / numberValid | Creates and validates matric numbers such as SCI/24/000427 using the Verhoeff check digit |
| Hooks::grade | Score to grade and points on the five-point scale |
| Hooks::gpa / classify | Units-weighted GPA and class of degree |
| Hooks::checkLoad / canRegister | Unit limit and fee rule for registration |
| Hooks::registration_validate | Status, level, fees, duplicates and unit load |
| Hooks::result_validate / result_approve | Own course only, draft-only edits, department head approval |
| Hooks::course_validate | Course code format and level match |
| Hooks::fee_validate | One fee per student per session, session format |

## 7. Permissions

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

## 8. Database

Character set `utf8mb4`, engine InnoDB, foreign keys on every link. Full data dictionary:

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

## 9. Testing

`php tests/run_tests.php` builds a temporary SQLite database from the same SQL files, starts PHP's built-in server, runs 162 checks and removes the temporary files. MySQL-specific behaviour is limited to SQL syntax; the application code uses portable PDO statements.

## 10. Configuration reference

| Key | Default | Meaning |
|---|---|---|
| app_name | University Management System | Shown in the title and login page |
| debug | false | true shows technical errors (development only) |
| demo_mode | true | Shows demo accounts and the demo pack; set false in production |
| db.host / name / user / pass | 127.0.0.1 / university_db / root / (empty) | Put real values in config.local.php |
| session.idle_timeout | 7200 | Seconds before automatic sign-out |
| security.max_failed_attempts | 5 | Wrong passwords before lock-out |
| security.lock_minutes | 15 | Lock duration |

