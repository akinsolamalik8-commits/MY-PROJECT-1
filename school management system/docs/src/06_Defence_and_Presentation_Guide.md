# Defence and Presentation Guide

Use this guide to prepare for your project defence. Everything here has been run against the delivered system.

## 1. Five-minute opening script

*Good morning. My project is a University Management System using the University of Ibadan as case study. The problem: when academic records are kept by hand, matric numbers are mistyped, students register too many units or courses above their level, scores are changed after approval and the same person can enter and approve a result. My system gives every student a matric number protected by a check digit, allows registration only with paid fees and within the unit limit, lets the course lecturer enter scores and the head of department approve them, and calculates GPA and class of degree automatically. It uses PHP, JavaScript and MySQL, and an automated test suite proves the rules. Let me show you.*

## 2. Demo order (10 minutes)

1. Sign in as **registrar**: register a student and show the generated matric number.
2. Sign in as **bursar**: raise the student's fee and record a 50% payment; then, as registrar, register courses and try a course above the student's level.
3. Try to push a student above 24 units and show the refusal; try a student with unpaid fees.
4. Open **Demo pack** and press *Run all scenarios* - show every scenario as predicted.
5. Sign in as **lecturer**: enter a score of 69 and show the grade B; submit it. Sign in as **hod**: approve it (the lecturer cannot).
6. Open **Lab**: GPA of 70:3, 60:3, 50:3 and a matric number with one digit changed.
7. Open **Dashboard** and **Reports** for fee collection, grade distribution and class of degree.

## 3. Verification numbers (real results from the system)

Open **Demo pack** and click *Run all scenarios now*. The system itself checks each prediction.

| Group | Scenario | Type this | Expected | System answered |
|---|---|---|---|---|
| Matric numbers | Genuine matric number | SCI/26/000015 | accepted | accepted |
| Matric numbers | One digit mistyped | SCI/26/000016 | blocked | blocked |
| Matric numbers | Two neighbouring digits swapped | SCI/26/000105 | blocked | blocked |
| Grading | Score of 69 | 69 | B | B |
| Grading | Score of 70 | 70 | A | A |
| Grading | Score of 39 | 39 | F | F |
| GPA and class | Three courses: 70, 60 and 50 (3 units each) | 70:3, 60:3, 50:3 | 4 | 4 |
| GPA and class | CGPA of 4.50 | 4.50 | First Class | First Class |
| GPA and class | CGPA of 2.39 | 2.39 | Third Class | Third Class |
| Unit load | 21 units already, adding a 4-unit course | 21 + 4, limit 24 | blocked | blocked |
| Unit load | 21 units already, adding a 3-unit course | 21 + 3, limit 24 | accepted | accepted |
| Fees | Student whose fees are unpaid | unpaid | blocked | blocked |
| Fees | Student who paid part of the fees | part | accepted | accepted |

## 4. Showcase records

| Name | Number | Detail | Check digit |
|---|---|---|---|
| Nnamdi Amina | SCI/26/000015 | student · level 100 | valid |
| Okonkwo Kelechi | SCI/26/000027 | student · level 100 | valid |
| Eze Segun | SCI/25/000013 | student · level 200 | valid |
| Ogunleye Yakubu | SCI/25/000021 | student · level 200 | valid |
| Bello Titilayo | SCI/24/000017 | student · level 300 | valid |
| Ojo Folake | SCI/24/000029 | student · level 300 | valid |

## 5. Likely questions and good answers

**Q1. Why Verhoeff and not a simple sum?**

A simple checksum misses many swaps. Verhoeff detects every single-digit error and every swap of neighbouring digits.

**Q2. What is maker-checker?**

One person prepares and a different person approves. Here the lecturer enters a result and the head of department approves it; the system refuses if they are the same person.

**Q3. How is GPA calculated?**

Hooks::gpa multiplies each course's grade points by its units, adds them up and divides by the total units. Only approved results are used.

**Q4. What stops a lecturer entering results for another lecturer's course?**

Hooks::result_validate compares the course's assigned lecturer with the signed-in user.

**Q5. Why can a student not register a 300-level course in 100 level?**

Hooks::registration_validate compares the course level with the student's level.

**Q6. Is this the real University of Ibadan system?**

No. It is an academic prototype with invented data and a simplified fee structure.

## 6. Be honest about the limits

- All data are invented; the system is not connected to, or approved by, the University of Ibadan.
- The fee structure is simplified (one fee record per student per session) and no online payment is included.
- There is no student portal: students do not sign in. Staff roles are admin, registrar, head of department, lecturer, bursar and auditor.
- Tests ran on an SQLite copy of the schema because MySQL was not available in the build environment; the SQL files use standard MySQL syntax and should be imported and checked on your own MySQL.
- GitHub Pages cannot run PHP or MySQL; it can only host the offline demo file.

## 7. Last-minute checklist

- [ ] Database imported, `tools/check_install.php` shows all green
- [ ] Signed in once as every demo role
- [ ] Demo pack ran with all scenarios as predicted
- [ ] Phone-width view tested
- [ ] A backup of the database exported
- [ ] You can explain: roles, one workflow, one business rule, and the audit log
