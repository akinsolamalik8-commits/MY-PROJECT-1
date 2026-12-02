<?php
declare(strict_types=1);
/**
 * Builds database/02_base_data.sql and database/03_demo_data.sql.
 *   php tools/generate_demo_data.php
 * It runs against a throw-away SQLite copy of the schema, then writes MySQL-ready INSERT statements.
 * All people, numbers, drugs and money are INVENTED.
 */
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/gen_' . getmypid() . '.sqlite';
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/build_sqlite.php') . ' ' . escapeshellarg($tmp), $rc);
if ($rc !== 0) { exit(1); }
putenv('APP_DB_DRIVER=sqlite');
putenv('APP_SQLITE_PATH=' . $tmp);
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/api/core/bootstrap.php';
mt_srand(2026);

const ANCHOR = '2026-11-27';
const PASSWORD = 'Campus@2026';
$anchor = new DateTimeImmutable(ANCHOR);
$day = static fn(int $offset): string => $anchor->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');
$pick = static fn(array $a) => $a[mt_rand(0, count($a) - 1)];
$now = ANCHOR . ' 09:00:00';

function dump(string $table, string $where, string $file, string $title, bool $append = false): void
{
    $rows = Db::all("SELECT * FROM {$table}" . ($where ? " WHERE {$where}" : '') . ' ORDER BY ' . ($table === 'settings' ? 'setting_key' : 'id'));
    $out = $append ? '' : '';
    if (!$rows) { return; }
    $cols = array_keys($rows[0]);
    $out .= "-- {$title}\n";
    foreach (array_chunk($rows, 40) as $chunk) {
        $vals = [];
        foreach ($chunk as $r) {
            $vals[] = '(' . implode(', ', array_map(static function ($v) {
                if ($v === null) { return 'NULL'; }
                if (is_int($v) || is_float($v)) { return (string) $v; }
                return "'" . str_replace(['\\', "'"], ['\\\\', "''"], (string) $v) . "'";
            }, array_values($r))) . ')';
        }
        $out .= "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES\n  " . implode(",\n  ", $vals) . ";\n";
    }
    file_put_contents($file, $out . "\n", FILE_APPEND);
}

// ---------------------------------------------------------------- BASE DATA
foreach (Project::get('settings') as $s) { Db::insert('settings', ['setting_key' => $s['key'], 'setting_value' => $s['default']]); }
$F = [['Arts','ART','Prof. Adebola Oyewole'],['Science','SCI','Prof. Kemi Adeleke'],['Technology','TEC','Prof. Tunji Ajayi'],['Social Sciences','SOC','Prof. Ngozi Anyanwu'],['Education','EDU','Prof. Samuel Ogundipe'],['Law','LAW','Prof. Hauwa Abdullahi'],['Agriculture','AGR','Prof. Peter Okeke'],['Basic Medical Sciences','BMS','Prof. Yetunde Bakare'],['Clinical Sciences','CLS','Prof. Ibrahim Garba'],['Public Health','PUH','Prof. Chioma Nwachukwu'],['Pharmacy','PHA','Prof. Funmi Ilori'],['Veterinary Medicine','VET','Prof. Dayo Olaniyan']];
$fid = [];
foreach ($F as [$n, $c, $dean]) { $fid[$c] = Db::insert('faculties', ['name' => $n, 'code' => $c, 'dean' => $dean, 'status' => 'active', 'created_at' => $day(-300) . ' 09:00:00']); }
$D = [['ART','History','HIS'],['ART','English','ENG'],['SCI','Computer Science','CSC'],['SCI','Mathematics','MTH'],['SCI','Physics','PHY'],['SCI','Chemistry','CHM'],['TEC','Civil Engineering','CVE'],['TEC','Electrical and Electronic Engineering','EEE'],['TEC','Mechanical Engineering','MEE'],
      ['SOC','Economics','ECO'],['SOC','Political Science','POS'],['SOC','Sociology','SOC'],['EDU','Educational Management','EDM'],['EDU','Adult Education','ADE'],['LAW','Law','LAW'],['AGR','Agricultural Economics','AEC'],['AGR','Animal Science','ANS'],
      ['BMS','Anatomy','ANA'],['BMS','Physiology','PHS'],['CLS','Medicine and Surgery','MED'],['PUH','Epidemiology and Medical Statistics','EPI'],['PHA','Pharmacology','PCL'],['VET','Veterinary Medicine','VMD']];
$did = []; $dfac = [];
foreach ($D as [$fc, $n, $c]) { $did[$c] = Db::insert('departments', ['faculty_id' => $fid[$fc], 'name' => $n, 'code' => $c, 'hod_id' => null, 'status' => 'active', 'created_at' => $day(-300) . ' 09:00:00']); $dfac[$c] = $fc; }
Db::insert('users', ['username' => 'admin', 'full_name' => 'System Administrator', 'email' => 'admin@example.com', 'password_hash' => password_hash(PASSWORD, PASSWORD_BCRYPT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 1, 'failed_attempts' => 0, 'created_at' => $now, 'updated_at' => $now]);
$base = $root . '/database/02_base_data.sql';
file_put_contents($base, "-- =====================================================================\n--  File 2 of 3 : BASE DATA (needed to run the system)\n--  Settings, 12 faculties, 23 departments of the case study, and the 'admin' account.\n--  First sign-in: admin / " . PASSWORD . "  (you will be asked to choose a new password)\n-- =====================================================================\nSET NAMES utf8mb4;\n\n");
dump('settings', '', $base, 'System settings');
dump('faculties', '', $base, 'Faculties');
dump('departments', '', $base, 'Departments');
dump('users', '', $base, 'Administrator account');

// ---------------------------------------------------------------- DEMO DATA
$hash = password_hash(PASSWORD, PASSWORD_BCRYPT);
$staffU = ['registrar' => 'Mrs. Bukola Adegoke', 'hod' => 'Prof. Oluwaseun Adewale', 'hod2' => 'Prof. Rasheed Balogun', 'lecturer' => 'Dr. Chinedu Okafor', 'lecturer2' => 'Dr. Aisha Bello', 'lecturer3' => 'Dr. Femi Ogunleye', 'bursar' => 'Mr. Tunde Salami', 'auditor' => 'Ibrahim Lawal'];
Db::update('users', ['must_change_password' => 0, 'last_login_at' => $day(-1) . ' 08:12:00'], 'username = ?', ['admin']);
$U = ['admin' => (int) Db::val("SELECT id FROM users WHERE username = 'admin'")];
foreach ($staffU as $uname => $full) {
    $role = rtrim($uname, '23');
    $U[$uname] = Db::insert('users', ['username' => $uname, 'full_name' => $full, 'email' => $uname . '@example.com', 'password_hash' => $hash, 'role' => $role, 'is_active' => 1, 'must_change_password' => 0, 'failed_attempts' => 0,
        'last_login_at' => $day(-mt_rand(0, 5)) . ' 0' . mt_rand(7, 9) . ':' . mt_rand(10, 59) . ':00', 'created_at' => $now, 'updated_at' => $now]);
}
Db::update('departments', ['hod_id' => $U['hod']], 'id = ?', [$did['CSC']]);
Db::update('departments', ['hod_id' => $U['hod2']], 'id = ?', [$did['ECO']]);
$lecOf = ['CSC' => 'lecturer', 'MTH' => 'lecturer2', 'PHY' => 'lecturer2', 'CHM' => 'lecturer2', 'ECO' => 'lecturer3', 'POS' => 'lecturer3', 'SOC' => 'lecturer3'];
$hodOf = ['CSC' => 'hod', 'ECO' => 'hod2'];

$titles = ['Introduction to %s', 'Principles of %s', 'Intermediate %s I', 'Intermediate %s II', 'Advanced %s I', 'Advanced %s II'];
$cid = []; $cinfo = [];
foreach ($D as [$fc, $dn, $dc]) {
    $short = strlen($dn) > 28 ? $dc : $dn;
    for ($i = 0; $i < 6; $i++) {
        $lvl = [100, 100, 200, 200, 300, 300][$i];
        $code = $dc . ' ' . sprintf('%d%02d', $lvl / 100, 1 + ($i % 2));
        $units = [3, 3, 3, 2, 4, 3][($i + strlen($dc)) % 6];
        $id = Db::insert('courses', ['department_id' => $did[$dc], 'code' => $code, 'title' => sprintf($titles[$i], $short), 'units' => $units, 'level' => $lvl, 'semester' => $i % 2 === 0 ? 'first' : 'second',
            'lecturer_id' => isset($lecOf[$dc]) ? $U[$lecOf[$dc]] : null, 'status' => 'active', 'created_at' => $day(-300) . ' 09:00:00']);
        $cid[$dc][] = $id; $cinfo[$id] = ['dept' => $dc, 'level' => $lvl, 'units' => $units, 'sem' => $i % 2 === 0 ? 'first' : 'second'];
    }
}

$sur = ['Adeyemi','Okafor','Bello','Ibrahim','Eze','Balogun','Nwosu','Abubakar','Ogunleye','Danjuma','Okonkwo','Musa','Adebayo','Chukwu','Yusuf','Afolabi','Obi','Garba','Lawal','Ojo','Umar','Nnamdi','Salami','Ekwueme','Suleiman','Akpan','Williams','Oyelaran','Ahmed','Onyema','Bassey','Idris','Fashola','Ndubuisi'];
$male = ['Chinedu','Tunde','Musa','Emeka','Ibrahim','Segun','Ahmed','Kelechi','Sani','Bayo','Uche','Yakubu','Femi','Obinna','Aliyu','Dayo','Ifeanyi','Garba','Kunle','Sule','Tobi','Nasir','Chidi','Kehinde'];
$female = ['Amina','Ngozi','Folake','Hauwa','Chioma','Blessing','Zainab','Ifeoma','Titilayo','Halima','Funke','Adaeze','Bisola','Temitope','Aisha','Nneka'];
$states = ['Oyo','Lagos','Ogun','Osun','Ondo','Ekiti','Kwara','Kano','Enugu','Anambra','Delta','Rivers','Edo','Kaduna','Imo','Abia'];
$weights = ['CSC' => 34, 'ECO' => 22, 'MTH' => 12, 'PHY' => 8, 'CHM' => 8, 'LAW' => 8, 'POS' => 6, 'SOC' => 6, 'EEE' => 6, 'CVE' => 6, 'ENG' => 5, 'HIS' => 4, 'AEC' => 4, 'MED' => 4];
$pool = [];
foreach ($weights as $dc => $w) { for ($i = 0; $i < $w; $i++) { $pool[] = $dc; } }
$serial = []; $stu = [];
$feeBase = ['SCI' => 180000, 'TEC' => 220000, 'SOC' => 150000, 'ART' => 140000, 'LAW' => 200000, 'AGR' => 170000, 'MED' => 250000, 'CLS' => 250000];
$SES = '2026/2027'; $PREV = '2025/2026';
foreach ($pool as $n => $dc) {
    $level = [100, 100, 200, 200, 300, 300, 400][$n % 7];
    $entry = 2026 - ($level / 100 - 1);
    $fc = $dfac[$dc]; $key = $fc . '/' . $entry;
    $serial[$key] = ($serial[$key] ?? 0) + 1;
    $sex = mt_rand(0, 1) ? 'male' : 'female';
    $sn = $pick($sur); $fn = $sex === 'male' ? $pick($male) : $pick($female);
    $dob = ($entry - mt_rand(17, 22)) . '-' . sprintf('%02d-%02d', mt_rand(1, 12), mt_rand(1, 28));
    $status = $level === 400 && mt_rand(1, 100) <= 6 ? 'withdrawn' : (mt_rand(1, 100) <= 3 ? 'suspended' : 'active');
    $id = Db::insert('students', ['matric_no' => Hooks::number($fc, $entry, $serial[$key]), 'surname' => $sn, 'first_name' => $fn, 'other_names' => null, 'gender' => $sex, 'date_of_birth' => $dob, 'department_id' => $did[$dc], 'level' => $level,
        'entry_mode' => $level === 200 && mt_rand(1, 100) <= 20 ? 'Direct Entry' : 'UTME', 'entry_year' => $entry, 'state_of_origin' => $pick($states), 'phone' => '080' . mt_rand(10000000, 99999999), 'email' => strtolower($fn . '.' . $sn . $n) . '@example.com',
        'status' => $status, 'created_by' => $U['registrar'], 'created_at' => $day(-mt_rand(10, 400)) . ' 10:00:00', 'updated_at' => null]);
    $stu[$id] = ['dc' => $dc, 'level' => $level, 'status' => $status, 'fc' => $fc];
    $amt = ($feeBase[$fc] ?? 160000) + ($level >= 300 ? 10000 : 0);
    $r = mt_rand(1, 100);
    $fs = $r <= 60 ? 'paid' : ($r <= 85 ? 'part' : 'unpaid');
    Db::insert('fees', ['student_id' => $id, 'session' => $SES, 'description' => 'Tuition and charges', 'amount' => $amt, 'amount_paid' => $fs === 'paid' ? $amt : ($fs === 'part' ? $amt / 2 : 0), 'status' => $fs, 'note' => null, 'created_by' => $U['bursar'], 'created_at' => $day(-40) . ' 11:00:00']);
    $stu[$id]['fee'] = $fs;
    if ($level >= 200) { Db::insert('fees', ['student_id' => $id, 'session' => $PREV, 'description' => 'Tuition and charges', 'amount' => $amt - 10000, 'amount_paid' => $amt - 10000, 'status' => 'paid', 'note' => null, 'created_by' => $U['bursar'], 'created_at' => $day(-400) . ' 11:00:00']); }
}
$score = static function () { $s = (int) round(58 + (mt_rand(-100, 100) + mt_rand(-100, 100)) / 100 * 22); return max(18, min(98, $s)); };
$entered = static fn(string $dc) => $U[$lecOf[$dc] ?? 'lecturer3'];
$approver = static fn(string $dc) => $U[$hodOf[$dc] ?? 'admin'];
foreach ($stu as $sid => $s) {
    $dc = $s['dc'];
    // previous session: approved results for courses below the current level
    if ($s['level'] >= 200) {
        foreach ($cid[$dc] as $c) {
            if ($cinfo[$c]['level'] >= $s['level'] - 0 || $cinfo[$c]['level'] > $s['level'] - 100) { continue; }
            $rid = Db::insert('registrations', ['student_id' => $sid, 'course_id' => $c, 'session' => $PREV, 'status' => 'registered', 'created_by' => $U['registrar'], 'created_at' => $day(-380) . ' 10:00:00']);
            $sc = $score(); [$g, $p] = Hooks::grade($sc);
            Db::insert('results', ['registration_id' => $rid, 'score' => $sc, 'grade' => $g, 'points' => $p, 'status' => 'approved', 'entered_by' => $entered($dc), 'approved_by' => $approver($dc), 'approved_at' => $day(-300) . ' 14:00:00', 'note' => null, 'created_at' => $day(-320) . ' 09:00:00', 'updated_at' => null]);
        }
    }
    // current session registrations
    if ($s['status'] === 'active' && $s['fee'] !== 'unpaid' && $s['level'] <= 300) {
        foreach ($cid[$dc] as $c) {
            if ($cinfo[$c]['level'] > $s['level']) { continue; }
            $dropped = mt_rand(1, 100) <= 4;
            Db::insert('registrations', ['student_id' => $sid, 'course_id' => $c, 'session' => $SES, 'status' => $dropped ? 'dropped' : 'registered', 'created_by' => $U['registrar'], 'created_at' => $day(-mt_rand(15, 30)) . ' 10:00:00']);
        }
    }
}
// a few current-session results (CSC and Economics only, first semester)
foreach (Db::all("SELECT g.id, c.code, d.code AS dc FROM registrations g JOIN courses c ON c.id = g.course_id JOIN departments d ON d.id = c.department_id WHERE g.session = '{$SES}' AND g.status = 'registered' AND d.code IN ('CSC','ECO') AND c.semester = 'first' ORDER BY g.id") as $i => $r) {
    if ($i % 4 !== 0) { continue; }
    $sc = $score(); [$g, $p] = Hooks::grade($sc);
    $mode = ['draft', 'draft', 'submitted', 'approved'][($i / 4) % 4];
    Db::insert('results', ['registration_id' => $r['id'], 'score' => $sc, 'grade' => $g, 'points' => $p, 'status' => $mode, 'entered_by' => $entered($r['dc']), 'approved_by' => $mode === 'approved' ? $approver($r['dc']) : null, 'approved_at' => $mode === 'approved' ? $day(-2) . ' 15:00:00' : null, 'note' => null, 'created_at' => $day(-6) . ' 09:00:00', 'updated_at' => null]);
}

$acts = [['students.create', 'students', 'registrar'], ['registrations.create', 'registrations', 'registrar'], ['results.create', 'results', 'lecturer'], ['results.submit', 'results', 'lecturer'], ['results.approve', 'results', 'hod'], ['fees.pay_full', 'fees', 'bursar'], ['auth.login', null, 'admin'], ['fees.pay_part', 'fees', 'bursar']];
for ($k = 0; $k < 24; $k++) {
    $a = $acts[$k % count($acts)];
    Db::insert('audit_logs', ['user_id' => $U[$a[2]], 'username' => $a[2], 'action' => $a[0], 'entity_type' => $a[1], 'entity_id' => $a[1] ? mt_rand(1, 20) : null, 'details' => json_encode(['name' => 'Demo entry']), 'ip_address' => '102.89.' . mt_rand(1, 250) . '.' . mt_rand(1, 250), 'created_at' => $day(-mt_rand(0, 6)) . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 17), mt_rand(0, 59))]);
}
$f = $root . '/database/03_demo_data.sql';
file_put_contents($f, "-- =====================================================================\n--  File 3 of 3 : DEMO DATA (optional, for demonstrations and your defence)\n--  Everything here is INVENTED: students, staff, courses, scores and fees.\n--  Demo accounts (password for all: " . PASSWORD . "):\n--    admin, registrar, hod, hod2, lecturer, lecturer2, lecturer3, bursar, auditor\n-- =====================================================================\nSET NAMES utf8mb4;\n\nUPDATE users SET must_change_password = 0, last_login_at = '" . $day(-1) . " 08:12:00' WHERE username = 'admin';\n\n");
dump('users', "username <> 'admin'", $f, 'Demo staff accounts');
file_put_contents($f, "-- Heads of department\nUPDATE departments SET hod_id = (SELECT id FROM users WHERE username = 'hod') WHERE code = 'CSC';\nUPDATE departments SET hod_id = (SELECT id FROM users WHERE username = 'hod2') WHERE code = 'ECO';\n\n", FILE_APPEND);
foreach (['courses', 'students', 'fees', 'registrations', 'results', 'audit_logs'] as $t) { dump($t, '', $f, ucfirst(str_replace('_', ' ', $t))); }
echo "Demo data written: " . Db::count('SELECT COUNT(*) FROM students') . " students, " . Db::count('SELECT COUNT(*) FROM registrations') . " registrations, " . Db::count('SELECT COUNT(*) FROM results') . " results\n";
@unlink($tmp);
