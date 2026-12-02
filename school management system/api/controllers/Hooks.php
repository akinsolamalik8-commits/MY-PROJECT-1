<?php
declare(strict_types=1);

/**
 * Business rules for the university system. The "pure" functions at the top hold the actual rules and are also used
 * by the Demo pack and the Lab, so what you demonstrate is exactly what the system enforces.
 */
final class Hooks
{
    // ------------------------------------------------------------ pure rules (no database)
    public static function number(string $code, int $year, int $serial): string
    {
        $body = sprintf('%02d%05d', $year % 100, $serial);
        return sprintf('%s/%02d/%05d%d', strtoupper($code), $year % 100, $serial, Verhoeff::checkDigit($body));
    }

    public static function numberValid(string $no): bool
    {
        return (bool) preg_match('#^[A-Z]{3}/(\d{2})/(\d{5})(\d)$#', $no, $m) && Verhoeff::isValid($m[1] . $m[2] . $m[3]);
    }

    /** 5-point scale: A 70+, B 60-69, C 50-59, D 45-49, E 40-44, F below 40. Returns [grade, points]. */
    public static function grade(int $score): array
    {
        if ($score >= 70) { return ['A', 5]; }
        if ($score >= 60) { return ['B', 4]; }
        if ($score >= 50) { return ['C', 3]; }
        if ($score >= 45) { return ['D', 2]; }
        if ($score >= 40) { return ['E', 1]; }
        return ['F', 0];
    }

    /** GPA = sum(points x units) / sum(units). $items is a list of [points, units]. */
    public static function gpa(array $items): float
    {
        $units = 0;
        $total = 0;
        foreach ($items as [$p, $u]) { $units += (int) $u; $total += (int) $p * (int) $u; }
        return $units > 0 ? round($total / $units, 2) : 0.0;
    }

    public static function classify(float $cgpa): string
    {
        if ($cgpa >= 4.5) { return 'First Class'; }
        if ($cgpa >= 3.5) { return 'Second Class Upper'; }
        if ($cgpa >= 2.4) { return 'Second Class Lower'; }
        if ($cgpa >= 1.5) { return 'Third Class'; }
        if ($cgpa >= 1.0) { return 'Pass'; }
        return 'Fail';
    }

    /** Level implied by a course code such as "CSC 101" (first digit x 100). */
    public static function courseLevel(string $code): int
    {
        return preg_match('/^[A-Z]{3} (\d)\d{2}$/', $code, $m) ? (int) $m[1] * 100 : 0;
    }

    /** Unit-load rule: returns an error text or null. */
    public static function checkLoad(int $current, int $adding, int $max): ?string
    {
        return $current + $adding > $max ? "This would make {$current} + {$adding} = " . ($current + $adding) . " units. The limit is {$max} units per semester." : null;
    }

    /** Fee rule: a student may register courses once at least part of the fees is paid (or waived). */
    public static function canRegister(string $feeStatus): bool
    {
        return in_array($feeStatus, ['part', 'paid', 'waived'], true);
    }

    private static function session(): string
    {
        return (string) Settings::get('current_session');
    }

    private static function facultyCode(int $deptId): string
    {
        return (string) Db::val('SELECT f.code FROM departments d JOIN faculties f ON f.id = d.faculty_id WHERE d.id = ?', [$deptId]);
    }

    // ------------------------------------------------------------ structure
    public static function faculty_validate(array $d, ?array $old, array $u): array
    {
        $e = [];
        if (isset($d['code'])) {
            if (!preg_match('/^[A-Za-z]{3}$/', (string) $d['code'])) { $e['code'] = 'Use exactly three letters.'; }
            elseif (Db::count('SELECT COUNT(*) FROM faculties WHERE UPPER(code) = ? AND id <> ?', [strtoupper((string) $d['code']), (int) ($old['id'] ?? 0)]) > 0) { $e['code'] = 'This code is already used by another faculty.'; }
        }
        return $e;
    }

    public static function department_validate(array $d, ?array $old, array $u): array
    {
        $e = [];
        if (isset($d['code'])) {
            if (!preg_match('/^[A-Za-z]{3}$/', (string) $d['code'])) { $e['code'] = 'Use exactly three letters.'; }
            elseif (Db::count('SELECT COUNT(*) FROM departments WHERE UPPER(code) = ? AND id <> ?', [strtoupper((string) $d['code']), (int) ($old['id'] ?? 0)]) > 0) { $e['code'] = 'This code is already used by another department.'; }
        }
        if (!empty($d['hod_id']) && Db::count("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'hod' AND is_active = 1", [(int) $d['hod_id']]) === 0) { $e['hod_id'] = 'Choose an active head of department.'; }
        return $e;
    }

    public static function course_validate(array $d, ?array $old, array $u): array
    {
        $e = [];
        $m = array_merge($old ?? [], $d);
        if (isset($d['code'])) {
            $code = strtoupper(trim((string) $d['code']));
            if (!preg_match('/^[A-Z]{3} \d{3}$/', $code)) { $e['code'] = 'Use three letters, a space and three digits, e.g. CSC 101.'; }
            elseif (Db::count('SELECT COUNT(*) FROM courses WHERE UPPER(code) = ? AND id <> ?', [$code, (int) ($old['id'] ?? 0)]) > 0) { $e['code'] = 'This course code already exists.'; }
            elseif (self::courseLevel($code) !== (int) $m['level']) { $e['level'] = 'The first digit of the code (' . $code[4] . ') means level ' . self::courseLevel($code) . ', which does not match the level chosen.'; }
        }
        if (!empty($m['lecturer_id']) && Db::count("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'lecturer' AND is_active = 1", [(int) $m['lecturer_id']]) === 0) { $e['lecturer_id'] = 'Choose an active lecturer.'; }
        return $e;
    }

    // ------------------------------------------------------------ students
    public static function student_validate(array $d, ?array $old, array $u): array
    {
        $e = [];
        $m = array_merge($old ?? [], $d);
        if (isset($m['entry_year']) && (int) $m['entry_year'] > (int) date('Y') + 1) { $e['entry_year'] = 'The year of entry cannot be in the future.'; }
        if (!empty($m['date_of_birth']) && isset($m['entry_year']) && (int) substr((string) $m['date_of_birth'], 0, 4) > (int) $m['entry_year'] - 15) { $e['date_of_birth'] = 'A student must be at least 15 years old in the year of entry.'; }
        if ($old && isset($d['department_id']) && (int) $d['department_id'] !== (int) $old['department_id'] && Db::count('SELECT COUNT(*) FROM registrations WHERE student_id = ?', [(int) $old['id']]) > 0) {
            $e['department_id'] = 'A student who has registered courses cannot change department.';
        }
        return $e;
    }

    public static function student_before_create(array $d, array $u, array $in): array
    {
        $code = self::facultyCode((int) $d['department_id']);
        $yy = (int) $d['entry_year'];
        $serial = Db::count('SELECT COUNT(*) FROM students WHERE matric_no LIKE ?', [$code . '/' . sprintf('%02d', $yy % 100) . '/%']) + 1;
        do {
            $no = self::number($code, $yy, $serial++);
        } while (Db::count('SELECT COUNT(*) FROM students WHERE matric_no = ?', [$no]) > 0);
        $d['matric_no'] = $no;
        $d['status'] = 'active';
        $d['surname'] = mb_convert_case((string) $d['surname'], MB_CASE_TITLE);
        return $d;
    }

    // ------------------------------------------------------------ registration
    public static function registration_validate(array $d, ?array $old, array $u): array
    {
        if ($old) { return ['student_id' => 'A registration cannot be edited. Drop the course and register again.']; }
        $s = Db::one('SELECT * FROM students WHERE id = ?', [(int) ($d['student_id'] ?? 0)]);
        $c = Db::one('SELECT * FROM courses WHERE id = ?', [(int) ($d['course_id'] ?? 0)]);
        if (!$s) { return ['student_id' => 'Choose a student.']; }
        if (!$c) { return ['course_id' => 'Choose a course.']; }
        $e = [];
        $ses = self::session();
        if ($s['status'] !== 'active') { $e['student_id'] = 'Only an active student can register courses (this student is ' . $s['status'] . ').'; }
        if ((int) $c['level'] > (int) $s['level']) { $e['course_id'] = 'This is a ' . $c['level'] . '-level course. The student is in ' . $s['level'] . ' level.'; }
        $fee = Db::val('SELECT status FROM fees WHERE student_id = ? AND session = ?', [(int) $s['id'], $ses]);
        if (!$fee || !self::canRegister((string) $fee)) { $e['student_id'] = "No school fees paid for {$ses}. Part payment is needed before registering courses."; }
        if (Db::count('SELECT COUNT(*) FROM registrations WHERE student_id = ? AND course_id = ? AND session = ? AND status = ?', [(int) $s['id'], (int) $c['id'], $ses, 'registered']) > 0) { $e['course_id'] = "Already registered for this course in {$ses}."; }
        else {
            $now = Db::count("SELECT COALESCE(SUM(c.units),0) FROM registrations g JOIN courses c ON c.id = g.course_id WHERE g.student_id = ? AND g.session = ? AND g.status = 'registered' AND c.semester = ?", [(int) $s['id'], $ses, $c['semester']]);
            if ($p = self::checkLoad($now, (int) $c['units'], (int) Settings::get('max_units'))) { $e['course_id'] = $p; }
        }
        return $e;
    }

    public static function registration_before_create(array $d, array $u, array $in): array
    {
        $d['session'] = self::session();
        $d['status'] = 'registered';
        // a dropped row for the same course/session would clash with the unique key: reuse it
        $old = Db::one("SELECT id FROM registrations WHERE student_id = ? AND course_id = ? AND session = ? AND status = 'dropped'", [(int) $d['student_id'], (int) $d['course_id'], $d['session']]);
        if ($old) { Db::run('DELETE FROM registrations WHERE id = ?', [(int) $old['id']]); }
        return $d;
    }

    public static function registration_drop(array $row, array $in, array $u): array
    {
        if (Db::count('SELECT COUNT(*) FROM results WHERE registration_id = ?', [(int) $row['id']]) > 0) { Http::error('A course with a result cannot be dropped.', 409); }
        return [];
    }

    // ------------------------------------------------------------ results
    private static function course_of_reg(int $regId): ?array
    {
        return Db::one('SELECT g.id AS reg_id, g.status AS reg_status, g.session, c.id AS course_id, c.lecturer_id, c.department_id, d.hod_id FROM registrations g JOIN courses c ON c.id = g.course_id JOIN departments d ON d.id = c.department_id WHERE g.id = ?', [$regId]);
    }

    public static function result_validate(array $d, ?array $old, array $u): array
    {
        $m = array_merge($old ?? [], $d);
        $r = self::course_of_reg((int) ($m['registration_id'] ?? 0));
        if (!$r) { return ['registration_id' => 'Choose a registration.']; }
        $e = [];
        if ($old && $old['status'] !== 'draft') { return ['score' => 'Only a draft result can be edited. Ask the head of department to return it.']; }
        if ($old && (int) $old['registration_id'] !== (int) $m['registration_id']) { $e['registration_id'] = 'The registration of a result cannot be changed.'; }
        if ($r['reg_status'] !== 'registered') { $e['registration_id'] = 'This registration was dropped.'; }
        if ($u['role'] === 'lecturer' && (int) $r['lecturer_id'] !== (int) $u['id']) { $e['registration_id'] = 'You are not the lecturer of this course.'; }
        if (!$old && Db::count('SELECT COUNT(*) FROM results WHERE registration_id = ?', [(int) $m['registration_id']]) > 0) { $e['registration_id'] = 'A result already exists for this registration.'; }
        return $e;
    }

    public static function result_before_create(array $d, array $u, array $in): array
    {
        [$d['grade'], $d['points']] = self::grade((int) $d['score']);
        $d['status'] = 'draft';
        $d['entered_by'] = $u['id'];
        return $d;
    }

    public static function result_before_update(array $d, array $old, array $u): array
    {
        if (isset($d['score'])) { [$d['grade'], $d['points']] = self::grade((int) $d['score']); }
        return $d;
    }

    public static function result_approve(array $row, array $in, array $u): array
    {
        $r = self::course_of_reg((int) $row['registration_id']);
        if ($u['role'] === 'hod' && (int) ($r['hod_id'] ?? 0) !== (int) $u['id']) { Http::error('You are not the head of the department that owns this course.', 403); }
        return [];
    }

    // ------------------------------------------------------------ fees
    public static function fee_validate(array $d, ?array $old, array $u): array
    {
        $m = array_merge($old ?? [], $d);
        $e = [];
        if ($old && $old['status'] !== 'unpaid') { return ['amount' => 'Only an unpaid fee can be edited.']; }
        if (isset($d['amount']) && (float) $d['amount'] <= 0) { $e['amount'] = 'The amount must be greater than zero.'; }
        if (!$old && isset($m['student_id'], $m['session']) && Db::count('SELECT COUNT(*) FROM fees WHERE student_id = ? AND session = ?', [(int) $m['student_id'], (string) $m['session']]) > 0) { $e['session'] = 'This student already has a fee record for this session.'; }
        if (isset($d['session']) && !preg_match('#^(\d{4})/(\d{4})$#', (string) $d['session'], $x)) { $e['session'] = 'Use the format 2026/2027.'; }
        elseif (isset($x) && (int) $x[2] !== (int) $x[1] + 1) { $e['session'] = 'The second year must follow the first (e.g. 2026/2027).'; }
        return $e;
    }

    public static function fee_before_create(array $d, array $u, array $in): array
    {
        $d['status'] = 'unpaid';
        $d['amount_paid'] = 0;
        return $d;
    }

    public static function fee_pay_part(array $row, array $in, array $u): array
    {
        return ['amount_paid' => round((float) $row['amount'] / 2, 2)];
    }

    public static function fee_pay_full(array $row, array $in, array $u): array
    {
        return ['amount_paid' => (float) $row['amount']];
    }
}
