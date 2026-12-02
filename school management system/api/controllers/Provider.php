<?php
declare(strict_types=1);

/** Figures for the dashboard, reports, admin panel, demo pack and lab (university project). */
final class Provider
{
    private static function n(string $sql, array $p = []): int
    {
        return Db::count($sql, $p);
    }

    private static function grouped(string $sql, array $p = []): array
    {
        return array_map(static fn($r) => ['label' => (string) $r['label'], 'count' => (int) $r['c']], Db::all($sql, $p));
    }

    private static function ses(): string
    {
        return (string) Settings::get('current_session');
    }

    private static function naira(float $v): string
    {
        return '₦' . number_format($v, 0);
    }

    public static function tables(): array
    {
        return ['users', 'faculties', 'departments', 'courses', 'students', 'registrations', 'results', 'fees', 'audit_logs'];
    }

    private static function cgpaOf(int $studentId): float
    {
        $rows = Db::all("SELECT r.points, c.units FROM results r JOIN registrations g ON g.id = r.registration_id JOIN courses c ON c.id = g.course_id WHERE g.student_id = ? AND r.status = 'approved'", [$studentId]);
        return Hooks::gpa(array_map(static fn($r) => [(int) $r['points'], (int) $r['units']], $rows));
    }

    /** Class-of-degree counts across active students who have approved results. */
    private static function classes(): array
    {
        $c = [];
        foreach (Db::all("SELECT DISTINCT g.student_id FROM results r JOIN registrations g ON g.id = r.registration_id JOIN students s ON s.id = g.student_id WHERE r.status = 'approved' AND s.status = 'active'") as $r) {
            $k = Hooks::classify(self::cgpaOf((int) $r['student_id']));
            $c[$k] = ($c[$k] ?? 0) + 1;
        }
        $order = ['First Class', 'Second Class Upper', 'Second Class Lower', 'Third Class', 'Pass', 'Fail'];
        $out = [];
        foreach ($order as $k) { if (isset($c[$k])) { $out[] = ['label' => $k, 'count' => $c[$k]]; } }
        return $out;
    }

    public static function dashboard(): array
    {
        $ses = self::ses();
        $due = (float) Db::val('SELECT COALESCE(SUM(amount), 0) FROM fees WHERE session = ?', [$ses]);
        $paid = (float) Db::val('SELECT COALESCE(SUM(amount_paid), 0) FROM fees WHERE session = ?', [$ses]);
        $wait = Db::all("SELECT r.id, r.score, c.code, s.surname FROM results r JOIN registrations g ON g.id = r.registration_id JOIN courses c ON c.id = g.course_id JOIN students s ON s.id = g.student_id WHERE r.status = 'submitted' ORDER BY r.id DESC LIMIT 5");
        $debt = Db::all("SELECT s.matric_no, s.surname, s.first_name FROM students s WHERE s.status = 'active' AND NOT EXISTS (SELECT 1 FROM fees f WHERE f.student_id = s.id AND f.session = ? AND f.status IN ('part','paid','waived')) ORDER BY s.id DESC LIMIT 5", [$ses]);
        return [
            'kpis' => [
                ['label' => 'Active students', 'value' => self::n("SELECT COUNT(*) FROM students WHERE status = 'active'"), 'icon' => 'users', 'href' => '/r/students', 'sub' => self::n('SELECT COUNT(*) FROM students') . ' on the register'],
                ['label' => "Registrations {$ses}", 'value' => self::n("SELECT COUNT(*) FROM registrations WHERE session = ? AND status = 'registered'", [$ses]), 'icon' => 'clipboard', 'href' => '/r/registrations', 'sub' => self::n('SELECT COUNT(*) FROM courses') . ' courses offered'],
                ['label' => 'Results awaiting approval', 'value' => self::n("SELECT COUNT(*) FROM results WHERE status = 'submitted'"), 'icon' => 'check', 'href' => '/r/results', 'sub' => self::n("SELECT COUNT(*) FROM results WHERE status = 'draft'") . ' still in draft'],
                ['label' => 'Fees collected', 'value' => $due > 0 ? round($paid * 100 / $due, 1) . '%' : '0%', 'icon' => 'card', 'href' => '/r/fees', 'sub' => self::naira($paid) . ' of ' . self::naira($due)],
            ],
            'charts' => [
                ['title' => 'Students by faculty', 'type' => 'hbars', 'data' => self::grouped("SELECT f.name AS label, COUNT(*) c FROM students s JOIN departments d ON d.id = s.department_id JOIN faculties f ON f.id = d.faculty_id WHERE s.status = 'active' GROUP BY f.id, f.name ORDER BY c DESC LIMIT 6")],
                ['title' => 'Students by level', 'type' => 'donut', 'center' => 'Students', 'data' => self::grouped("SELECT level || ' level' AS label, COUNT(*) c FROM students WHERE status = 'active' GROUP BY level ORDER BY level")],
                ['title' => 'Fees ' . $ses, 'type' => 'donut', 'center' => 'Students', 'data' => array_map(static fn($r) => ['label' => ucfirst($r['label']), 'count' => $r['count']], self::grouped('SELECT status AS label, COUNT(*) c FROM fees WHERE session = ? GROUP BY status ORDER BY c DESC', [$ses]))],
            ],
            'lists' => [
                ['title' => 'Results waiting for the head of department', 'href' => '/r/results', 'empty' => 'No result is waiting.', 'items' => array_map(static fn($r) => ['title' => $r['code'] . ' · ' . $r['surname'], 'sub' => 'Score ' . $r['score']], $wait)],
                ['title' => 'Active students with no fees paid', 'href' => '/r/fees', 'empty' => 'Every active student has paid at least part.', 'items' => array_map(static fn($r) => ['title' => $r['surname'] . ' ' . $r['first_name'], 'sub' => $r['matric_no']], $debt)],
            ],
        ];
    }

    public static function queues(): array
    {
        $ses = self::ses();
        return [
            ['label' => 'Results awaiting approval', 'value' => self::n("SELECT COUNT(*) FROM results WHERE status = 'submitted'"), 'icon' => 'check', 'href' => '/r/results', 'nav' => 'r:results'],
            ['label' => 'Results still in draft', 'value' => self::n("SELECT COUNT(*) FROM results WHERE status = 'draft'"), 'icon' => 'alert', 'href' => '/r/results'],
            ['label' => 'Unpaid fees this session', 'value' => self::n("SELECT COUNT(*) FROM fees WHERE session = ? AND status = 'unpaid'", [$ses]), 'icon' => 'card', 'href' => '/r/fees', 'nav' => 'r:fees'],
            ['label' => 'Courses with no lecturer', 'value' => self::n("SELECT COUNT(*) FROM courses WHERE lecturer_id IS NULL AND status = 'active'"), 'icon' => 'presentation', 'href' => '/r/courses'],
            ['label' => 'Departments with no head', 'value' => self::n("SELECT COUNT(*) FROM departments WHERE hod_id IS NULL AND status = 'active'"), 'icon' => 'flag', 'href' => '/r/departments'],
        ];
    }

    public static function showcase(): array
    {
        return array_map(static fn($r) => ['name' => $r['surname'] . ' ' . $r['first_name'], 'number' => $r['matric_no'], 'detail' => 'student · level ' . $r['level'], 'resource' => 'students', 'valid' => Hooks::numberValid($r['matric_no'])],
            Db::all('SELECT matric_no, surname, first_name, level FROM students ORDER BY id LIMIT 6'));
    }

    public static function summary(): array
    {
        $d = self::dashboard();
        $d['lists'] = [];
        $ses = self::ses();
        $d['tables'] = [
            ['title' => 'Faculties at a glance', 'head' => ['Faculty', 'Departments', 'Courses', 'Students'],
             'rows' => array_map(static fn($f) => [$f['name'],
                 self::n('SELECT COUNT(*) FROM departments WHERE faculty_id = ?', [$f['id']]),
                 self::n('SELECT COUNT(*) FROM courses c JOIN departments d ON d.id = c.department_id WHERE d.faculty_id = ?', [$f['id']]),
                 self::n('SELECT COUNT(*) FROM students s JOIN departments d ON d.id = s.department_id WHERE d.faculty_id = ?', [$f['id']])], Db::all('SELECT id, name FROM faculties ORDER BY name'))],
            ['title' => 'Grade distribution (approved results)', 'head' => ['Grade', 'Results'], 'rows' => array_map(static fn($r) => [$r['label'], $r['count']], self::grouped("SELECT grade AS label, COUNT(*) c FROM results WHERE status = 'approved' GROUP BY grade ORDER BY grade"))],
            ['title' => 'Class of degree (by current CGPA)', 'head' => ['Class', 'Students'], 'rows' => array_map(static fn($r) => [$r['label'], $r['count']], self::classes())],
            ['title' => "School fees {$ses}", 'head' => ['Status', 'Students', 'Amount due', 'Amount paid'],
             'rows' => array_map(static fn($r) => [ucfirst($r['status']), (int) $r['c'], self::naira((float) $r['due']), self::naira((float) $r['paid'])], Db::all('SELECT status, COUNT(*) c, SUM(amount) due, SUM(amount_paid) paid FROM fees WHERE session = ? GROUP BY status ORDER BY status', [$ses]))],
        ];
        return $d;
    }

    public static function system(): array
    {
        $d = self::summary();
        $d['lists'] = [];
        $d['tables'][] = ['title' => 'Workflow counts', 'head' => ['Measure', 'Count'], 'rows' => [
            ['Results draft / submitted / approved', self::n("SELECT COUNT(*) FROM results WHERE status='draft'") . ' / ' . self::n("SELECT COUNT(*) FROM results WHERE status='submitted'") . ' / ' . self::n("SELECT COUNT(*) FROM results WHERE status='approved'")],
            ['Students active / suspended / graduated / withdrawn', self::n("SELECT COUNT(*) FROM students WHERE status='active'") . ' / ' . self::n("SELECT COUNT(*) FROM students WHERE status='suspended'") . ' / ' . self::n("SELECT COUNT(*) FROM students WHERE status='graduated'") . ' / ' . self::n("SELECT COUNT(*) FROM students WHERE status='withdrawn'")],
            ['Registrations registered / dropped', self::n("SELECT COUNT(*) FROM registrations WHERE status='registered'") . ' / ' . self::n("SELECT COUNT(*) FROM registrations WHERE status='dropped'")],
            ['Average units per active registration', round((float) Db::val("SELECT COALESCE(SUM(c.units),0) * 1.0 / NULLIF(COUNT(*),0) FROM registrations g JOIN courses c ON c.id = g.course_id WHERE g.status = 'registered'"), 2)],
        ]];
        $d['tables'][] = ['title' => 'Honest limits of this prototype', 'head' => ['Item', 'Note'], 'rows' => [
            ['Data', 'Every student, staff member, score and fee is invented for the academic demonstration.'], ['Official system', 'Not connected to, or approved by, the University of Ibadan.'],
            ['Scope', 'A selection of faculties, simplified fees and no student portal, timetable or hostel module.'], ['Hosting', 'Needs PHP + MySQL. GitHub Pages can show only the offline demo file.']]];
        return $d;
    }

    public static function scenarios(bool $run): array
    {
        $first = Db::one('SELECT matric_no FROM students ORDER BY id LIMIT 1');
        $no = $first['matric_no'] ?? 'SCI/24/000013';
        preg_match('#^([A-Z]{3})/(\d{2})/(\d{5})(\d)$#', $no, $m);
        $typo = $m ? $m[1] . '/' . $m[2] . '/' . $m[3] . (($m[4] + 1) % 10) : 'SCI/24/000014';
        $swap = $m ? $m[1] . '/' . $m[2] . '/' . substr($m[3], 0, 3) . $m[3][4] . $m[3][3] . $m[4] : 'SCI/24/000031';
        if ($m && $swap === $no) { $swap = $m[1] . '/' . $m[2] . '/' . $m[3][1] . $m[3][0] . substr($m[3], 2) . $m[4]; }
        $S = [];
        $add = static function (string $group, string $title, string $input, string $why, string $expected, callable $fn, ?string $copy = null) use (&$S, $run) {
            $actual = $run ? (string) $fn() : '';
            $S[] = ['group' => $group, 'title' => $title, 'input' => $input, 'why' => $why, 'expected' => $expected, 'expected_label' => $expected, 'actual' => $actual, 'actual_label' => $actual, 'copy' => $copy ?? $input];
        };
        $yn = static fn(bool $b) => $b ? 'accepted' : 'blocked';
        $add('Matric numbers', 'Genuine matric number', $no, 'The last digit is the Verhoeff check digit of the year + serial digits.', 'accepted', fn() => $yn(Hooks::numberValid($no)));
        $add('Matric numbers', 'One digit mistyped', $typo, 'Verhoeff catches every single-digit error.', 'blocked', fn() => $yn(Hooks::numberValid($typo)));
        $add('Matric numbers', 'Two neighbouring digits swapped', $swap, 'Verhoeff catches every swap of adjacent digits.', 'blocked', fn() => $yn(Hooks::numberValid($swap)));
        $add('Grading', 'Score of 69', '69', '60-69 is a B (4 points), not an A.', 'B', fn() => Hooks::grade(69)[0], '69');
        $add('Grading', 'Score of 70', '70', '70 and above is an A (5 points).', 'A', fn() => Hooks::grade(70)[0], '70');
        $add('Grading', 'Score of 39', '39', 'Below 40 is an F (0 points).', 'F', fn() => Hooks::grade(39)[0], '39');
        $add('GPA and class', 'Three courses: 70, 60 and 50 (3 units each)', '70:3, 60:3, 50:3', '(5×3 + 4×3 + 3×3) ÷ 9 = 4.00.', '4', fn() => (string) Hooks::gpa([[5, 3], [4, 3], [3, 3]]), '70:3, 60:3, 50:3');
        $add('GPA and class', 'CGPA of 4.50', '4.50', '4.50 and above is First Class.', 'First Class', fn() => Hooks::classify(4.5), '4.50');
        $add('GPA and class', 'CGPA of 2.39', '2.39', 'Below 2.40 is Third Class.', 'Third Class', fn() => Hooks::classify(2.39), '2.39');
        $add('Unit load', '21 units already, adding a 4-unit course', '21 + 4, limit 24', 'The semester limit is 24 units.', 'blocked', fn() => $yn(Hooks::checkLoad(21, 4, 24) === null), '21');
        $add('Unit load', '21 units already, adding a 3-unit course', '21 + 3, limit 24', 'Exactly 24 is allowed.', 'accepted', fn() => $yn(Hooks::checkLoad(21, 3, 24) === null), '21');
        $add('Fees', 'Student whose fees are unpaid', 'unpaid', 'Part payment is needed before registering courses.', 'blocked', fn() => $yn(Hooks::canRegister('unpaid')), 'unpaid');
        $add('Fees', 'Student who paid part of the fees', 'part', 'Part payment is enough.', 'accepted', fn() => $yn(Hooks::canRegister('part')), 'part');
        return $S;
    }

    public static function labMeta(): array
    {
        return [
            'title' => 'University Lab', 'intro' => 'Try the grading, GPA and registration rules. Every calculation uses the same code as the real screens.',
            'calculators' => [
                ['id' => 'gpa', 'title' => 'GPA calculator', 'description' => 'Enter each course as score:units, separated by commas. The 5-point scale is applied and weighted by units.', 'fields' => [
                    ['name' => 'courses', 'label' => 'Scores and units (score:units, ...)', 'type' => 'text', 'default' => '70:3, 60:3, 50:3']]],
                ['id' => 'classify', 'title' => 'Class of degree', 'description' => 'First 4.50-5.00, Second Upper 3.50-4.49, Second Lower 2.40-3.49, Third 1.50-2.39, Pass 1.00-1.49.', 'fields' => [
                    ['name' => 'cgpa', 'label' => 'CGPA (0 to 5)', 'type' => 'number', 'default' => 4.5]]],
                ['id' => 'load', 'title' => 'Unit-load check', 'description' => 'Units already registered in the semester + the new course must not exceed the limit.', 'fields' => [
                    ['name' => 'current', 'label' => 'Units already registered', 'type' => 'number', 'default' => 21], ['name' => 'adding', 'label' => 'Units of the new course', 'type' => 'number', 'default' => 4], ['name' => 'max', 'label' => 'Limit per semester', 'type' => 'number', 'default' => 24]]],
            ],
            'check_title' => 'Matric number check',
            'check' => ['help' => 'Matric numbers look like SCI/24/000427: faculty code, year of entry, serial, and a final Verhoeff check digit.', 'placeholder' => 'e.g. SCI/24/000427',
                        'samples' => array_map(static fn($s) => ['label' => $s['number'], 'value' => $s['number']], array_slice(self::showcase(), 0, 3))],
        ];
    }

    public static function labRun(string $id, array $in): ?array
    {
        if ($id === 'gpa') {
            $raw = trim((string) ($in['courses'] ?? ''));
            $items = [];
            $steps = [];
            foreach (array_filter(array_map('trim', explode(',', $raw))) as $part) {
                if (!preg_match('/^(\d{1,3}):(\d{1,2})$/', $part, $m) || (int) $m[1] > 100 || (int) $m[2] < 1) { Http::validation(['courses' => "\"{$part}\" is not valid. Use score:units with a score from 0 to 100, e.g. 70:3."]); }
                [$g, $p] = Hooks::grade((int) $m[1]);
                $items[] = [$p, (int) $m[2]];
                $steps[] = ['label' => "Score {$m[1]} ({$m[2]} units)", 'working' => "Grade {$g} = {$p} points; {$p} × {$m[2]}", 'result' => (string) ($p * (int) $m[2])];
            }
            if (!$items) { Http::validation(['courses' => 'Enter at least one course, e.g. 70:3.']); }
            $units = array_sum(array_map(static fn($i) => $i[1], $items));
            $total = array_sum(array_map(static fn($i) => $i[0] * $i[1], $items));
            $gpa = Hooks::gpa($items);
            $steps[] = ['label' => 'GPA', 'working' => "{$total} ÷ {$units} units", 'result' => number_format($gpa, 2)];
            return ['steps' => $steps, 'summary' => 'GPA ' . number_format($gpa, 2) . ' - ' . Hooks::classify($gpa)];
        }
        if ($id === 'classify') {
            $c = (float) ($in['cgpa'] ?? -1);
            if ($c < 0 || $c > 5) { Http::validation(['cgpa' => 'The CGPA must be between 0 and 5.']); }
            $k = Hooks::classify($c);
            return ['steps' => [['label' => 'CGPA entered', 'working' => 'between 0.00 and 5.00', 'result' => number_format($c, 2)], ['label' => 'Class of degree', 'working' => 'compared with the class boundaries', 'result' => $k]], 'summary' => $k];
        }
        if ($id === 'load') {
            $cur = (int) ($in['current'] ?? -1); $add = (int) ($in['adding'] ?? 0); $max = (int) ($in['max'] ?? 0);
            if ($cur < 0 || $add < 1 || $max < 1) { Http::validation(['adding' => 'Enter valid unit numbers (the new course needs at least 1 unit).']); }
            $p = Hooks::checkLoad($cur, $add, $max);
            return ['steps' => [['label' => 'Total units', 'working' => "{$cur} + {$add}", 'result' => (string) ($cur + $add)], ['label' => 'Against the limit', 'working' => "limit {$max}", 'result' => $p ? 'blocked' : 'accepted']], 'summary' => $p ?? 'Allowed'];
        }
        return null;
    }

    public static function labCheck(string $no): array
    {
        $no = strtoupper(trim($no));
        if (!preg_match('#^([A-Z]{3})/(\d{2})/(\d{5})(\d)$#', $no, $m)) {
            return ['valid' => false, 'message' => 'Wrong format. Expected FAC/YY/SSSSSC, for example SCI/24/000427.', 'steps' => []];
        }
        $body = $m[2] . $m[3];
        $valid = Verhoeff::isValid($body . $m[4]);
        $expect = Verhoeff::checkDigit($body);
        return ['valid' => $valid, 'message' => $valid ? "The check digit {$m[4]} matches the digits {$body}." : "The check digit should be {$expect} for the digits {$body}, but the number ends in {$m[4]}.", 'steps' => Verhoeff::trace($body)];
    }
}
