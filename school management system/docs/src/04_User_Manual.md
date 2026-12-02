# User Manual

This manual shows every screen of the **University Management System**. All names and numbers in the pictures are invented demonstration data.

## 1. Signing in

Open the site in your browser. Type your username and password, or click one of the demo account buttons (they fill the form for you). The password for every demo account is `Campus@2026`.

![Sign-in page](screenshots/login.png)

| Account | Role | What you will see |
|---|---|---|
| admin | admin | Full control: users, settings, faculties, departments, admin panel and every report. |
| registrar | registrar | Registrar / records: registers students, manages courses and course registration. |
| hod | hod | Head of department: approves results of the department. |
| lecturer | lecturer | Lecturer: enters results for his or her own courses. |
| bursar | bursar | Bursar: raises school fees and records payments. |
| auditor | auditor | Read-only: records, reports and the audit log. |

!!! tip "First sign-in of a new account"
    New accounts receive a temporary password and must choose their own before using the system. Choose at least 8 characters.

## 2. Finding your way around

The menu on the left lists the sections your role may use. On a phone, tap the menu button (☰) at the top. The search box at the top searches students by name or matric number. The moon icon switches dark mode. Your name (top right) opens *Change password* and *Sign out*.

## 3. Students

The student register. Every student gets a matric number whose last digit is a Verhoeff check digit. CGPA is calculated from approved results.

![Students](screenshots/students.png)

**Who can open it:** admin, registrar, hod, lecturer, bursar, auditor. **Who can add or change records:** admin, registrar.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New student** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Matric number | text | filled in by the system |  |
| Surname | text | required |  |
| First name | text | required |  |
| Other names | text | optional |  |
| Gender | choice | required | male, female |
| Date of birth | date | required |  |
| Department | link to departments | required |  |
| Level | choice | required | 100, 200, 300, 400, 500, 600, 700 |
| Mode of entry | choice | required | UTME, Direct Entry, Postgraduate |
| Year of entry | number | required |  |
| CGPA | calculated | filled in by the system | Weighted by units, from approved results. |
| State of origin | choice | optional |  |
| Phone | text | optional |  |
| Email | text | optional |  |
| Status | choice | filled in by the system | active, suspended, graduated, withdrawn |

## 4. Course registration

Register a student for a course in the current session. The student must have paid at least part of the session's fees, the course level must not be above the student's level, and a semester cannot exceed the unit limit.

![Course registration](screenshots/registrations.png)

**Who can open it:** admin, registrar, hod, lecturer, auditor. **Who can add or change records:** admin, registrar.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New registration** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.
4. Workflow buttons inside the record: **Drop course** (admin, registrar).

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Student | link to students | required |  |
| Course | link to courses | required |  |
| Session | text | filled in by the system |  |
| Status | choice | filled in by the system | registered, dropped |

## 5. School fees

One fee record per student per session. Part payment (50%) is enough to register courses; the balance can be paid later. Amounts in naira (₦).

![School fees](screenshots/fees.png)

**Who can open it:** admin, registrar, bursar, auditor. **Who can add or change records:** admin, bursar.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New fee** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.
4. Workflow buttons inside the record: **Record 50% payment** (bursar); **Record full payment** (bursar); **Waive balance** (admin).

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Student | link to students | required |  |
| Session | text | required | Format 2026/2027. |
| Description | text | required |  |
| Amount due (₦) | number | required |  |
| Paid so far (₦) | number | filled in by the system |  |
| Balance (₦) | calculated | filled in by the system |  |
| Status | choice | filled in by the system | unpaid, part, paid, waived |
| Note | text | filled in by the system |  |

## 6. Results

The lecturer of a course enters each score; the grade is calculated automatically. The lecturer submits and the head of department (a different person) approves. Approved results count towards GPA.

![Results](screenshots/results.png)

**Who can open it:** admin, registrar, hod, lecturer, auditor. **Who can add or change records:** lecturer.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New result** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.
4. Workflow buttons inside the record: **Submit to HOD** (lecturer); **Approve** (admin, hod) - needs a different person than the requester; **Return to lecturer** (admin, hod).

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Registration | link to registrations | required |  |
| Score (0-100) | number | required |  |
| Grade | text | filled in by the system |  |
| Grade points | number | filled in by the system |  |
| Status | choice | filled in by the system | draft, submitted, approved |
| Entered by | link to users_label | filled in by the system |  |
| Approved by | link to users_label | filled in by the system |  |
| Approved at | date | filled in by the system |  |
| Note | text | filled in by the system |  |

## 7. Courses

Courses offered. The first digit of the code is the level (CSC 101 is a 100-level course). Only the assigned lecturer can enter results.

![Courses](screenshots/courses.png)

**Who can open it:** admin, registrar, hod, lecturer, bursar, auditor. **Who can add or change records:** admin, registrar.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New course** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Department | link to departments | required |  |
| Course code | text | required | Three letters, a space and three digits, e.g. CSC 101. |
| Title | text | required |  |
| Units | number | required |  |
| Level | choice | required | 100, 200, 300, 400, 500, 600, 700 |
| Semester | choice | required | first, second |
| Lecturer | link to lecturers | optional |  |
| Status | choice | required | active, retired |

## 8. Faculties

The faculties of the case-study university (a selection). The 3-letter code starts every matric number of the faculty's students.

![Faculties](screenshots/faculties.png)

**Who can open it:** admin, registrar, hod, lecturer, bursar, auditor. **Who can add or change records:** admin.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New faculty** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Faculty | text | required |  |
| 3-letter code | text | required |  |
| Dean | text | optional |  |
| Students | calculated | filled in by the system |  |
| Status | choice | required | active, inactive |

## 9. Departments

Departments of each faculty. The head of department approves the results of the department's courses.

![Departments](screenshots/departments.png)

**Who can open it:** admin, registrar, hod, lecturer, bursar, auditor. **Who can add or change records:** admin.

**How to use it**

1. Use the search box and drop-downs to narrow the list; click a row (or *Open*) to see the full record.
2. Click **New department** to add one. Fields marked * are required; the system shows a message under any field that is wrong.
3. Click **Edit** inside a record to change it.

**Fields**

| Field | Kind | Rule | Notes / allowed values |
|---|---|---|---|
| Faculty | link to faculties | required |  |
| Department | text | required |  |
| 3-letter code | text | required | Used in course codes, e.g. CSC 101. |
| Head of department | link to hods | optional |  |
| Status | choice | required | active, inactive |

## 10. Dashboard

The first screen after sign-in: students, registrations, results awaiting approval, fee collection, charts and work lists. Click any figure to open the matching list.

![Dashboard](screenshots/dashboard.png)

## 11. Reports

Faculties at a glance, grade distribution, class of degree and fee collection, calculated live. *Print / Save PDF* produces a clean printout.

![Reports](screenshots/reports.png)

## 12. Detailed system report

A longer report with workflow counts and an honest list of limits.

![Detailed system report](screenshots/sysreport.png)

## 13. Lab

GPA calculator, class-of-degree calculator, unit-load check and a matric-number checker that shows the Verhoeff working step by step.

![Lab](screenshots/lab.png)

## 14. Demo pack

Click *Run all scenarios now*: the system answers every scenario and compares the answer with the prediction.

![Demo pack](screenshots/demo.png)

## 15. Admin panel

System health, work queues, user overview, showcase numbers, recent activity and table sizes.

![Admin panel](screenshots/admin.png)

## 16. Users

Create users, change roles, reset passwords and unlock accounts (administrator only).

![Users](screenshots/users.png)

## 17. Audit log

Every important action with who, when and from which address. Filter by group, search, export CSV.

![Audit log](screenshots/audit.png)

## 18. Settings

Organisation name, support e-mail, current academic session and the maximum units per semester.

![Settings](screenshots/settings.png)

## 19. Using the system on a phone

Every screen adapts to small screens: tables become cards and forms become one column.

![Phone view](screenshots/m_dash.png)

## 20. Troubleshooting

| Problem | What to do |
|---|---|
| Invalid username or password | Check caps-lock. After 5 wrong tries the account locks for 15 minutes; an administrator can unlock it. |
| “You do not have permission” | Your role is not allowed to do that. Ask an administrator. |
| A field shows a red message | Read the message - it says exactly what rule failed. |
| Session expired | Sign in again (automatic sign-out after 2 hours of inactivity). |

