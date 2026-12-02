<?php
// Project text, roles, navigation and settings. Edit here to rename things.
return [
    'brand' => 'UNI MGMT',
    'footer' => 'University Management System<br>Academic case study · v1.0',
    'headline' => 'Every student registered. Every result approved twice.',
    'blurb' => 'A case study of the University of Ibadan (UI): student records, course registration, results entered by lecturers and approved by heads of department, GPA and class of degree, and school fees.',
    'bullets' => [
        ['fingerprint', 'Matric numbers protected by a Verhoeff check digit'],
        ['checkCircle', 'Lecturer enters, head of department approves'],
        ['shieldCheck', 'Course registration needs paid fees and respects the unit limit'],
        ['building', 'GPA, CGPA and class of degree calculated automatically'],
        ['calculator', 'GPA, classification and unit-load calculators for your defence'],
    ],
    'demo_password' => 'Campus@2026',
    'disclaimer' => 'Academic project - not an official University of Ibadan system. All students, staff, scores and fees are invented.',
    'tagline' => 'Academic office overview.',
    'role_info' => [
        'admin' => 'Full control: users, settings, faculties, departments, admin panel and every report.',
        'registrar' => 'Registrar / records: registers students, manages courses and course registration.',
        'hod' => 'Head of department: approves results of the department.',
        'lecturer' => 'Lecturer: enters results for his or her own courses.',
        'bursar' => 'Bursar: raises school fees and records payments.',
        'auditor' => 'Read-only: records, reports and the audit log.',
    ],
    'audit_groups' => [
        ['', 'All activity'],
        ['auth', 'Sign-ins & security'],
        ['students', 'Students'],
        ['registrations', 'Course registration'],
        ['results', 'Results'],
        ['fees', 'Fees'],
        ['user', 'User accounts'],
        ['settings', 'Settings'],
        ['report', 'Exports'],
    ],
    'search' => [
        'resource' => 'students',
        'placeholder' => 'Search students by name or matric number…',
    ],
    'settings' => [
        [
            'key' => 'org_name',
            'label' => 'Organisation name',
            'default' => 'University of Ibadan - Case Study',
            'rule' => 'required|string|min:3|max:120',
        ],
        [
            'key' => 'support_email',
            'label' => 'Support email',
            'default' => 'support@example.com',
            'rule' => 'required|email|max:150',
        ],
        [
            'key' => 'current_session',
            'label' => 'Current academic session',
            'default' => '2026/2027',
            'rule' => 'required|string|min:9|max:9',
            'help' => 'Format 2026/2027. New registrations use this session.',
        ],
        [
            'key' => 'max_units',
            'label' => 'Maximum units per semester',
            'default' => '24',
            'rule' => 'required|int|between:12,36',
            'help' => 'A student cannot register more units than this in one semester.',
        ],
    ],
    'nav' => [
        [
            'Overview',
            [
                ['dashboard', '/dashboard', 'Dashboard', 'dashboard', 'dashboard.view'],
            ],
        ],
        [
            'Students',
            [
                ['r:students', '/r/students', 'Students', 'users', 'students.view'],
                ['r:registrations', '/r/registrations', 'Course registration', 'clipboard', 'registrations.view'],
                ['r:fees', '/r/fees', 'School fees', 'card', 'fees.view'],
            ],
        ],
        [
            'Academics',
            [
                ['r:results', '/r/results', 'Results', 'check', 'results.view'],
                ['r:courses', '/r/courses', 'Courses', 'presentation', 'courses.view'],
            ],
        ],
        [
            'Structure',
            [
                ['r:faculties', '/r/faculties', 'Faculties', 'building', 'academics.view'],
                ['r:departments', '/r/departments', 'Departments', 'flag', 'academics.view'],
            ],
        ],
        [
            'Defence tools',
            [
                ['lab', '/lab', 'Lab', 'calculator', 'dashboard.view'],
                ['demo', '/demo', 'Demo pack', 'presentation', 'dashboard.view'],
            ],
        ],
        [
            'Insights',
            [
                ['reports', '/reports', 'Reports', 'chart', 'reports.view'],
                ['system-report', '/system-report', 'System report', 'clipboard', 'reports.view'],
                ['audit', '/audit', 'Audit log', 'history', 'audit.view'],
            ],
        ],
        [
            'Administration',
            [
                ['admin', '/admin', 'Admin panel', 'settings', 'settings.manage'],
                ['users', '/users', 'Users', 'key', 'users.manage'],
                ['settings', '/settings', 'Settings', 'settings', 'settings.manage'],
            ],
        ],
    ],
];
