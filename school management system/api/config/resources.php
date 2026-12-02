<?php
/**
 * Every business table is described ONCE here: its fields, validation rules, who may see / create / edit it,
 * and its workflow buttons. The generic engine (ResourceController) turns this into the API and the screens.
 */
$T = fn(string $l, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'text', 'rule' => $rule] + $x;
$A = fn(string $l, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'textarea', 'rule' => $rule] + $x;
$D = fn(string $l, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'date', 'rule' => $rule] + $x;
$N = fn(string $l, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'number', 'rule' => $rule] + $x;
$S = fn(string $l, array $o, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'select', 'options' => $o, 'rule' => ($rule === '' ? '' : $rule . '|') . 'in:' . implode(',', $o)] + $x;
$R = fn(string $l, string $ref, string $rule = '', array $x = []) => ['label' => $l, 'type' => 'ref', 'ref' => $ref, 'rule' => $rule] + $x;
$RO = ['readonly' => true];

$states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT Abuja','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
$levels = ['100', '200', '300', '400', '500', '600', '700'];
$CG = "SELECT ROUND(SUM(r.points * c.units) * 1.0 / NULLIF(SUM(c.units), 0), 2) FROM results r JOIN registrations g ON g.id = r.registration_id JOIN courses c ON c.id = g.course_id WHERE g.student_id = t.id AND r.status = 'approved'";

return [
 'faculties' => [
   'title' => 'Faculties', 'single' => 'Faculty', 'table' => 'faculties', 'perm' => ['view' => 'academics.view', 'create' => 'academics.manage', 'edit' => 'academics.manage'],
   'intro' => 'The faculties of the case-study university (a selection). The 3-letter code starts every matric number of the faculty\'s students.',
   'label' => ['name'], 'search' => ['name', 'code'], 'order' => 't.name', 'badge' => 'status',
   'fields' => [
     'name' => $T('Faculty', 'required|string|max:100', ['list' => true]), 'code' => $T('3-letter code', 'required|string|min:3|max:3', ['list' => true]), 'dean' => $T('Dean', 'string|max:100'),
     'students' => $N('Students', '', ['readonly' => true, 'list' => true, 'computed' => "SELECT COUNT(*) FROM students s JOIN departments d ON d.id = s.department_id WHERE d.faculty_id = t.id"]),
     'status' => $S('Status', ['active', 'inactive'], 'required', ['list' => true]),
   ],
   'related' => [['resource' => 'departments', 'fk' => 'faculty_id', 'title' => 'Departments']], 'hooks' => ['validate' => 'faculty_validate'], 'defaults' => ['status' => 'active'],
 ],
 'hods' => [
   'title' => 'Heads of department', 'single' => 'HOD', 'table' => 'users', 'perm' => ['view' => 'academics.view', 'create' => 'users.manage', 'edit' => 'users.manage'],
   'label' => ['full_name'], 'search' => ['full_name'], 'fields' => ['full_name' => ['label' => 'Head of department', 'type' => 'text']], 'hidden' => true, 'option_where' => "role = 'hod' AND is_active = 1",
 ],
 'lecturers' => [
   'title' => 'Lecturers', 'single' => 'Lecturer', 'table' => 'users', 'perm' => ['view' => 'courses.view', 'create' => 'users.manage', 'edit' => 'users.manage'],
   'label' => ['full_name'], 'search' => ['full_name'], 'fields' => ['full_name' => ['label' => 'Lecturer', 'type' => 'text']], 'hidden' => true, 'option_where' => "role = 'lecturer' AND is_active = 1",
 ],
 'users_label' => [
   'title' => 'Users', 'single' => 'User', 'table' => 'users', 'perm' => ['view' => 'users.manage', 'create' => 'users.manage', 'edit' => 'users.manage'],
   'label' => ['full_name'], 'search' => ['full_name'], 'fields' => ['full_name' => ['label' => 'Name', 'type' => 'text']], 'hidden' => true,
 ],
 'departments' => [
   'title' => 'Departments', 'single' => 'Department', 'table' => 'departments', 'perm' => ['view' => 'academics.view', 'create' => 'academics.manage', 'edit' => 'academics.manage'],
   'intro' => 'Departments of each faculty. The head of department approves the results of the department\'s courses.',
   'label' => ['code', 'name'], 'search' => ['name', 'code'], 'order' => 't.name', 'badge' => 'status',
   'fields' => [
     'faculty_id' => $R('Faculty', 'faculties', 'required|int', ['list' => true]), 'name' => $T('Department', 'required|string|max:100', ['list' => true]), 'code' => $T('3-letter code', 'required|string|min:3|max:3', ['list' => true, 'help' => 'Used in course codes, e.g. CSC 101.']),
     'hod_id' => $R('Head of department', 'hods', 'int', ['list' => true]), 'status' => $S('Status', ['active', 'inactive'], 'required', ['list' => true]),
   ],
   'related' => [['resource' => 'courses', 'fk' => 'department_id', 'title' => 'Courses'], ['resource' => 'students', 'fk' => 'department_id', 'title' => 'Students']],
   'hooks' => ['validate' => 'department_validate'], 'defaults' => ['status' => 'active'], 'option_where' => "status = 'active'",
 ],
 'courses' => [
   'title' => 'Courses', 'single' => 'Course', 'table' => 'courses', 'perm' => ['view' => 'courses.view', 'create' => 'courses.manage', 'edit' => 'courses.manage'],
   'intro' => 'Courses offered. The first digit of the code is the level (CSC 101 is a 100-level course). Only the assigned lecturer can enter results.',
   'label' => ['code', 'title'], 'search' => ['code', 'title'], 'order' => 't.code', 'badge' => 'status',
   'fields' => [
     'department_id' => $R('Department', 'departments', 'required|int', ['list' => true]), 'code' => $T('Course code', 'required|string|max:8', ['list' => true, 'help' => 'Three letters, a space and three digits, e.g. CSC 101.']), 'title' => $T('Title', 'required|string|max:140', ['list' => true]),
     'units' => $N('Units', 'required|int|between:1,6', ['list' => true]), 'level' => $S('Level', $levels, 'required', ['list' => true]), 'semester' => $S('Semester', ['first', 'second'], 'required', ['list' => true]),
     'lecturer_id' => $R('Lecturer', 'lecturers', 'int', ['list' => true]), 'status' => $S('Status', ['active', 'retired'], 'required'),
   ],
   'related' => [['resource' => 'registrations', 'fk' => 'course_id', 'title' => 'Registrations']],
   'hooks' => ['validate' => 'course_validate'], 'defaults' => ['status' => 'active', 'units' => '3'], 'option_where' => "status = 'active'",
 ],
 'students' => [
   'title' => 'Students', 'single' => 'Student', 'table' => 'students', 'photo' => true, 'created_by' => true, 'has_updated_at' => true,
   'perm' => ['view' => 'students.view', 'create' => 'students.create', 'edit' => 'students.edit'],
   'intro' => 'The student register. Every student gets a matric number whose last digit is a Verhoeff check digit. CGPA is calculated from approved results.',
   'label' => ['matric_no', 'surname', 'first_name'], 'search' => ['matric_no', 'surname', 'first_name', 'phone'], 'order' => 't.id DESC', 'badge' => 'status',
   'fields' => [
     'matric_no' => $T('Matric number', '', ['readonly' => true, 'list' => true]), 'surname' => $T('Surname', 'required|name|max:60', ['list' => true]), 'first_name' => $T('First name', 'required|name|max:60', ['list' => true]), 'other_names' => $T('Other names', 'name|max:60'),
     'gender' => $S('Gender', ['male', 'female'], 'required'), 'date_of_birth' => $D('Date of birth', 'required|dob'),
     'department_id' => $R('Department', 'departments', 'required|int', ['list' => true]), 'level' => $S('Level', $levels, 'required', ['list' => true]),
     'entry_mode' => $S('Mode of entry', ['UTME', 'Direct Entry', 'Postgraduate'], 'required'), 'entry_year' => $N('Year of entry', 'required|int|between:2000,2100'),
     'cgpa' => $N('CGPA', '', ['readonly' => true, 'list' => true, 'computed' => $CG, 'help' => 'Weighted by units, from approved results.']),
     'state_of_origin' => $S('State of origin', $states), 'phone' => $T('Phone', 'phone'), 'email' => $T('Email', 'email|max:150'),
     'status' => $S('Status', ['active', 'suspended', 'graduated', 'withdrawn'], '', ['readonly' => true]),
   ],
   'related' => [['resource' => 'registrations', 'fk' => 'student_id', 'title' => 'Course registrations'], ['resource' => 'fees', 'fk' => 'student_id', 'title' => 'School fees']],
   'hooks' => ['validate' => 'student_validate', 'before_create' => 'student_before_create'], 'defaults' => ['entry_mode' => 'UTME', 'level' => '100'],
 ],
 'registrations' => [
   'title' => 'Course registration', 'single' => 'Registration', 'table' => 'registrations', 'created_by' => true,
   'perm' => ['view' => 'registrations.view', 'create' => 'registrations.manage', 'edit' => 'registrations.manage'],
   'intro' => 'Register a student for a course in the current session. The student must have paid at least part of the session\'s fees, the course level must not be above the student\'s level, and a semester cannot exceed the unit limit.',
   'label' => ['session'], 'search' => ['session'], 'order' => 't.id DESC', 'badge' => 'status',
   'fields' => [
     'student_id' => $R('Student', 'students', 'required|int', ['list' => true]), 'course_id' => $R('Course', 'courses', 'required|int', ['list' => true]),
     'session' => $T('Session', '', ['readonly' => true, 'list' => true]), 'status' => $S('Status', ['registered', 'dropped'], '', ['readonly' => true, 'list' => true, 'badge' => true]),
   ],
   'hooks' => ['validate' => 'registration_validate', 'before_create' => 'registration_before_create'], 'defaults' => ['status' => 'registered'],
   'actions' => ['drop' => ['label' => 'Drop course', 'perm' => 'registrations.manage', 'when' => ['status' => ['registered']], 'tone' => 'danger', 'confirm' => 'Drop this course?', 'handler' => 'registration_drop', 'set' => ['status' => 'dropped']]],
 ],
 'results' => [
   'title' => 'Results', 'single' => 'Result', 'table' => 'results',
   'perm' => ['view' => 'results.view', 'create' => 'results.enter', 'edit' => 'results.enter'],
   'intro' => 'The lecturer of a course enters each score; the grade is calculated automatically. The lecturer submits and the head of department (a different person) approves. Approved results count towards GPA.',
   'label' => ['grade'], 'search' => [], 'order' => 't.id DESC', 'badge' => 'status',
   'fields' => [
     'registration_id' => $R('Registration', 'registrations', 'required|int', ['list' => true]), 'score' => $N('Score (0-100)', 'required|int|between:0,100', ['list' => true]),
     'grade' => $T('Grade', '', ['readonly' => true, 'list' => true]), 'points' => $N('Grade points', '', ['readonly' => true]),
     'status' => $S('Status', ['draft', 'submitted', 'approved'], '', ['readonly' => true, 'list' => true, 'badge' => true]),
     'entered_by' => $R('Entered by', 'users_label', '', ['readonly' => true]), 'approved_by' => $R('Approved by', 'users_label', '', ['readonly' => true]), 'approved_at' => $D('Approved at', '', ['readonly' => true]), 'note' => $T('Note', '', ['readonly' => true]),
   ],
   'hooks' => ['validate' => 'result_validate', 'before_create' => 'result_before_create', 'before_update' => 'result_before_update'], 'defaults' => ['status' => 'draft'],
   'actions' => [
     'submit' => ['label' => 'Submit to HOD', 'perm' => 'results.enter', 'when' => ['status' => ['draft']], 'confirm' => 'Submit this score for approval?', 'set' => ['status' => 'submitted']],
     'approve' => ['label' => 'Approve', 'perm' => 'results.approve', 'when' => ['status' => ['submitted']], 'maker_checker' => 'entered_by', 'confirm' => 'Approve this result?', 'handler' => 'result_approve', 'set' => ['status' => 'approved', 'approved_by' => '@user', 'approved_at' => '@now']],
     'return' => ['label' => 'Return to lecturer', 'perm' => 'results.approve', 'when' => ['status' => ['submitted']], 'tone' => 'danger', 'prompt' => 'Reason for returning', 'note_field' => 'note', 'handler' => 'result_approve', 'set' => ['status' => 'draft']],
   ],
 ],
 'fees' => [
   'title' => 'School fees', 'single' => 'Fee', 'table' => 'fees', 'created_by' => true,
   'perm' => ['view' => 'fees.view', 'create' => 'fees.create', 'edit' => 'fees.create'],
   'intro' => 'One fee record per student per session. Part payment (50%) is enough to register courses; the balance can be paid later. Amounts in naira (₦).',
   'label' => ['session', 'description'], 'search' => ['session', 'description'], 'order' => 't.id DESC', 'badge' => 'status',
   'fields' => [
     'student_id' => $R('Student', 'students', 'required|int', ['list' => true]), 'session' => $T('Session', 'required|string|min:9|max:9', ['list' => true, 'help' => 'Format 2026/2027.']), 'description' => $T('Description', 'required|string|max:120', ['list' => true]),
     'amount' => $N('Amount due (₦)', 'required|numeric', ['list' => true]), 'amount_paid' => $N('Paid so far (₦)', '', ['readonly' => true, 'list' => true]),
     'balance' => $N('Balance (₦)', '', ['readonly' => true, 'computed' => 't.amount - t.amount_paid']),
     'status' => $S('Status', ['unpaid', 'part', 'paid', 'waived'], '', ['readonly' => true, 'list' => true, 'badge' => true]), 'note' => $T('Note', '', ['readonly' => true]),
   ],
   'hooks' => ['validate' => 'fee_validate', 'before_create' => 'fee_before_create'], 'defaults' => ['status' => 'unpaid'],
   'actions' => [
     'pay_part' => ['label' => 'Record 50% payment', 'perm' => 'fees.pay', 'when' => ['status' => ['unpaid']], 'handler' => 'fee_pay_part', 'set' => ['status' => 'part']],
     'pay_full' => ['label' => 'Record full payment', 'perm' => 'fees.pay', 'when' => ['status' => ['unpaid', 'part']], 'handler' => 'fee_pay_full', 'set' => ['status' => 'paid']],
     'waive' => ['label' => 'Waive balance', 'perm' => 'fees.waive', 'when' => ['status' => ['unpaid', 'part']], 'tone' => 'danger', 'prompt' => 'Reason for waiving', 'note_field' => 'note', 'set' => ['status' => 'waived']],
   ],
 ],
];
