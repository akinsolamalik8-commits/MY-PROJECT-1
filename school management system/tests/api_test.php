<?php
declare(strict_types=1);
/**
 * AUTOMATED TEST-SUITE - University Management System (University of Ibadan case study)
 *   php tests/run_tests.php
 */
$PW = 'Campus@2026'; $MAIN_RES = 'students';
require __DIR__ . '/harness.php';
require __DIR__ . '/common_tests.php';

$roles = ['admin', 'registrar', 'hod', 'lecturer', 'bursar', 'auditor'];
$demo = new Client($BASE); $demo->login('auditor');
$first = $demo->call('GET', '/r/students', null, ['per' => 1])['json']['items'][0]['matric_no'];
run_common($roles, ['lecturer'], $first);

function login(string $role): Client { global $BASE; $c = new Client($BASE); $c->login($role); return $c; }
$admin = login('admin'); $reg = login('registrar'); $hod = login('hod'); $hod2 = login('hod2'); $lec = login('lecturer'); $lec2 = login('lecturer2'); $bur = login('bursar'); $aud = login('auditor');
$tag = strtr(substr(md5((string) microtime(true)), 0, 5), '0123456789', 'ghijklmnop');
function Hv(string $no): bool
{
    if (!preg_match('#^[A-Z]{3}/(\d{2})/(\d{5})(\d)$#', $no, $m)) { return false; }
    $tab = [[0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],[3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],[5,9,8,7,6,0,4,3,2,1],[6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],[9,8,7,6,5,4,3,2,1,0]];
    $p = [[0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],[8,9,1,6,0,4,3,5,2,7],[9,4,5,3,1,2,6,8,7,0],[4,2,8,6,5,7,3,9,0,1],[2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]];
    $c = 0; $rev = strrev($m[1] . $m[2] . $m[3]);
    for ($k = 0; $k < strlen($rev); $k++) { $c = $tab[$c][$p[$k % 8][(int) $rev[$k]]]; }
    return $c === 0;
}

$csc = $aud->call('GET', '/r/departments', null, ['q' => 'Computer'])['json']['items'][0]['id'];
$c101 = $aud->call('GET', '/r/courses', null, ['q' => 'CSC 101'])['json']['items'][0];
$c201 = $aud->call('GET', '/r/courses', null, ['q' => 'CSC 201'])['json']['items'][0];
$c102 = $aud->call('GET', '/r/courses', null, ['q' => 'CSC 102'])['json']['items'][0];
$lecId = $lec->call('GET', '/auth/me')['json']['user']['id'];
$hodId = $hod->call('GET', '/auth/me')['json']['user']['id'];
$SES = '2026/2027';

section('Faculties, departments and courses');
check('12 faculties are loaded', $aud->call('GET', '/r/faculties', null, ['per' => 50])['json']['total'] === 12);
check('23 departments are loaded', $aud->call('GET', '/r/departments', null, ['per' => 50])['json']['total'] === 23);
check('registrar cannot create a faculty (403)', $reg->call('POST', '/r/faculties', ['name' => 'Test', 'code' => 'TST', 'status' => 'active'])['status'] === 403);
check('duplicate faculty code refused', $admin->call('POST', '/r/faculties', ['name' => 'Another Science', 'code' => 'sci', 'status' => 'active'])['status'] === 422);
check('faculty shows the number of students', isset($aud->call('GET', '/r/faculties', null, ['q' => 'Science'])['json']['items'][0]['students']));
check('duplicate department code refused', $admin->call('POST', '/r/departments', ['faculty_id' => 1, 'name' => 'Another CS', 'code' => 'csc', 'status' => 'active'])['status'] === 422);
check('a lecturer cannot be made head of department', $admin->call('POST', '/r/departments', ['faculty_id' => 1, 'name' => 'Odd Dept', 'code' => 'ODD', 'hod_id' => $lecId, 'status' => 'active'])['status'] === 422);
$nc = fn(array $o = []) => $GLOBALS['reg']->call('POST', '/r/courses', $o + ['department_id' => $GLOBALS['csc'], 'code' => 'TST 101', 'title' => 'Test course', 'units' => 3, 'level' => '100', 'semester' => 'first', 'status' => 'active']);
check('registrar creates a course', $nc()['status'] === 201);
check('duplicate course code refused', $nc()['status'] === 422);
check('course code must be three letters, a space and three digits', $nc(['code' => 'TS 1'])['status'] === 422);
check('the first digit of the code must match the level', $nc(['code' => 'TST 201', 'level' => '100'])['status'] === 422);
check('lecturer cannot create courses (403)', $lec->call('POST', '/r/courses', ['department_id' => $csc, 'code' => 'TST 301', 'title' => 'X', 'units' => 3, 'level' => '300', 'semester' => 'first', 'status' => 'active'])['status'] === 403);
check('course units must be between 1 and 6', $nc(['code' => 'TST 102', 'units' => 9])['status'] === 422);

section('Students and matric numbers');
$mk = fn(array $o = []) => $GLOBALS['reg']->call('POST', '/r/students', $o + ['surname' => 'Okoro' . $GLOBALS['tag'], 'first_name' => 'Chidi', 'gender' => 'male', 'date_of_birth' => '2008-05-05', 'department_id' => $GLOBALS['csc'], 'level' => '100', 'entry_mode' => 'UTME', 'entry_year' => 2026]);
$sA = $mk();
check('registrar registers a student', $sA['status'] === 201 && $sA['json']['item']['status'] === 'active');
$A = $sA['json']['item']['id']; $noA = $sA['json']['item']['matric_no'];
check('matric number carries the faculty code and a valid check digit', str_starts_with($noA, 'SCI/26/') && Hv($noA));
check('matric number cannot be forced through the API', $reg->call('PUT', "/r/students/{$A}", ['matric_no' => 'HACK/00/000000'])['json']['item']['matric_no'] === $noA);
check('lecturer cannot register students (403)', $lec->call('POST', '/r/students', ['surname' => 'No', 'first_name' => 'Way'])['status'] === 403);
check('bursar cannot register students (403)', $bur->call('POST', '/r/students', ['surname' => 'No', 'first_name' => 'Way'])['status'] === 403);
check('year of entry in the future refused', $mk(['entry_year' => 2031])['status'] === 422);
check('a student younger than 15 at entry refused', $mk(['date_of_birth' => '2020-01-01'])['status'] === 422);
check('digits in a name are refused', $mk(['surname' => 'Okoro123'])['status'] === 422);
check('search by matric number works', $aud->call('GET', '/r/students', null, ['q' => $noA])['json']['total'] === 1);
check('a new student has no CGPA yet', in_array($aud->call('GET', "/r/students/{$A}")['json']['item']['cgpa'], [null, 0, '0', 0.0], true));

section('School fees');
$fee = fn(int $sid, array $o = []) => $GLOBALS['bur']->call('POST', '/r/fees', $o + ['student_id' => $sid, 'session' => $GLOBALS['SES'], 'description' => 'Tuition and charges', 'amount' => 180000]);
$fA = $fee($A);
check('bursar raises a fee record', $fA['status'] === 201 && $fA['json']['item']['status'] === 'unpaid');
check('a second fee for the same session refused', $fee($A)['status'] === 422);
check('fee session must follow the format (2026/2028 refused)', $fee($A, ['session' => '2026/2028'])['status'] === 422);
check('registrar cannot raise fees (403)', $reg->call('POST', '/r/fees', ['student_id' => $A, 'session' => '2027/2028', 'description' => 'X', 'amount' => 1000])['status'] === 403);
check('registrar cannot record payment (403)', $reg->call('POST', "/r/fees/{$fA['json']['item']['id']}/do/pay_part")['status'] === 403);

section('Course registration rules');
$rg = fn(int $sid, int $cid) => $GLOBALS['reg']->call('POST', '/r/registrations', ['student_id' => $sid, 'course_id' => $cid]);
check('registration is refused while the fees are unpaid', $rg($A, (int) $c101['id'])['status'] === 422);
$pp = $bur->call('POST', "/r/fees/{$fA['json']['item']['id']}/do/pay_part");
check('bursar records a 50% payment', $pp['status'] === 200 && $pp['json']['item']['status'] === 'part' && (float) $pp['json']['item']['amount_paid'] === 90000.0);
check('the balance is calculated', (float) $bur->call('GET', "/r/fees/{$fA['json']['item']['id']}")['json']['item']['balance'] === 90000.0);
check('a 50% payment cannot be recorded twice (409)', $bur->call('POST', "/r/fees/{$fA['json']['item']['id']}/do/pay_part")['status'] === 409);
$r1 = $rg($A, (int) $c101['id']);
check('part payment is enough to register', $r1['status'] === 201 && $r1['json']['item']['session'] === $SES && $r1['json']['item']['status'] === 'registered');
check('the same course twice is refused', $rg($A, (int) $c101['id'])['status'] === 422);
check('a 200-level course is refused for a 100-level student', $rg($A, (int) $c201['id'])['status'] === 422);
check('lecturer cannot register students for courses (403)', $lec->call('POST', '/r/registrations', ['student_id' => $A, 'course_id' => $c102['id']])['status'] === 403);
$r2 = $rg($A, (int) $c102['id']);
check('a second-semester course is accepted', $r2['status'] === 201);
check('the session cannot be forced through the API', $reg->call('POST', '/r/registrations', ['student_id' => $A, 'course_id' => $c102['id'], 'session' => '1999/2000'])['status'] === 422);

section('Unit-load limit');
$sB = $mk(['first_name' => 'Bola']); $B = $sB['json']['item']['id'];
$fB = $fee($B); $bur->call('POST', "/r/fees/{$fB['json']['item']['id']}/do/pay_full");
$ids = [];
foreach (['TST 111', 'TST 112', 'TST 113', 'TST 114'] as $code) { $ids[] = $nc(['code' => $code, 'units' => 6])['json']['item']['id'] ?? 0; }
$over = $nc(['code' => 'TST 115', 'units' => 1])['json']['item']['id'] ?? 0;
foreach ($ids as $i => $cid) { check('course ' . ($i + 1) . ' of 4 (6 units) is accepted', $rg($B, (int) $cid)['status'] === 201); }
check('a 25th unit is refused (24-unit limit)', $rg($B, (int) $over)['status'] === 422);
check('the refusal explains the sum', str_contains(json_encode($rg($B, (int) $over)['json']), '24 + 1'));

section('Results workflow (lecturer enters, head of department approves)');
$res = fn(Client $c, array $o = []) => $c->call('POST', '/r/results', $o + ['registration_id' => $GLOBALS['r1']['json']['item']['id'], 'score' => 69]);
check('registrar cannot enter results (403)', $res($reg)['status'] === 403);
check('a lecturer cannot enter a result for another lecturer\'s course (422)', $res($lec2)['status'] === 422);
check('a score above 100 is refused', $res($lec, ['score' => 101])['status'] === 422);
$x = $res($lec);
check('the lecturer enters a score of 69', $x['status'] === 201 && $x['json']['item']['status'] === 'draft');
check('69 is graded B with 4 points', $x['json']['item']['grade'] === 'B' && (int) $x['json']['item']['points'] === 4);
$rid = $x['json']['item']['id'];
check('a second result for the same registration refused', $res($lec)['status'] === 422);
$ed = $lec->call('PUT', "/r/results/{$rid}", ['score' => 72]);
check('a draft can be edited and is re-graded (72 = A)', $ed['status'] === 200 && $ed['json']['item']['grade'] === 'A' && (int) $ed['json']['item']['points'] === 5);
check('a draft cannot be approved (409)', $hod->call('POST', "/r/results/{$rid}/do/approve")['status'] === 409);
$sb = $lec->call('POST', "/r/results/{$rid}/do/submit");
check('the lecturer submits the result', $sb['status'] === 200 && $sb['json']['item']['status'] === 'submitted');
check('a submitted result is locked', $lec->call('PUT', "/r/results/{$rid}", ['score' => 90])['status'] === 422);
check('the lecturer cannot approve his own result (403)', $lec->call('POST', "/r/results/{$rid}/do/approve")['status'] === 403);
check('the head of ANOTHER department cannot approve (403)', $hod2->call('POST', "/r/results/{$rid}/do/approve")['status'] === 403);
check('returning needs a reason', $hod->call('POST', "/r/results/{$rid}/do/return")['status'] === 422);
$rt = $hod->call('POST', "/r/results/{$rid}/do/return", ['note' => 'Please recheck the script.']);
check('the head returns the result to the lecturer', $rt['status'] === 200 && $rt['json']['item']['status'] === 'draft');
$lec->call('POST', "/r/results/{$rid}/do/submit");
$ap = $hod->call('POST', "/r/results/{$rid}/do/approve");
check('the head of department approves', $ap['status'] === 200 && $ap['json']['item']['status'] === 'approved' && (int) $ap['json']['item']['approved_by'] === $hodId);
check('approving twice is refused (409)', $hod->call('POST', "/r/results/{$rid}/do/approve")['status'] === 409);
check('an approved result cannot be edited', $lec->call('PUT', "/r/results/{$rid}", ['score' => 40])['status'] === 422);
check('a course with a result cannot be dropped (409)', $reg->call('POST', "/r/registrations/{$r1['json']['item']['id']}/do/drop")['status'] === 409);
check('CGPA is calculated from approved results (one A = 5.00)', (float) $aud->call('GET', "/r/students/{$A}")['json']['item']['cgpa'] === 5.0);
$dr = $reg->call('POST', "/r/registrations/{$r2['json']['item']['id']}/do/drop");
check('a course without a result can be dropped', $dr['status'] === 200 && $dr['json']['item']['status'] === 'dropped');
check('dropping twice is refused (409)', $reg->call('POST', "/r/registrations/{$r2['json']['item']['id']}/do/drop")['status'] === 409);

section('Fee payment and waiver');
check('full payment sets the amount paid and the status', $bur->call('GET', "/r/fees/{$fB['json']['item']['id']}")['json']['item']['status'] === 'paid');
$sC = $mk(['first_name' => 'Chuka']); $C = $sC['json']['item']['id'];
$fC = $fee($C);
check('waiving needs a reason', $admin->call('POST', "/r/fees/{$fC['json']['item']['id']}/do/waive")['status'] === 422);
check('the bursar cannot waive fees (403)', $bur->call('POST', "/r/fees/{$fC['json']['item']['id']}/do/waive", ['note' => 'Scholarship award.'])['status'] === 403);
$wv = $admin->call('POST', "/r/fees/{$fC['json']['item']['id']}/do/waive", ['note' => 'Scholarship award.']);
check('admin waives the fee with a reason', $wv['status'] === 200 && $wv['json']['item']['status'] === 'waived');
check('a student with waived fees may register', $rg($C, (int) $c101['id'])['status'] === 201);
check('a paid fee cannot be edited', $bur->call('PUT', "/r/fees/{$fB['json']['item']['id']}", ['amount' => 1])['status'] === 422);

section('Dashboard, reports, demo & lab');
$dash = $aud->call('GET', '/dashboard')['json'];
check('dashboard has four KPIs', count($dash['kpis']) === 4);
check('dashboard shows the fee collection percentage', str_contains((string) $dash['kpis'][3]['value'], '%'));
check('system report includes workflow counts and limits', count($aud->call('GET', '/reports/system')['json']['tables']) >= 6);
$sc = $admin->call('GET', '/demo/scenarios', null, ['run' => 1]);
check('demo pack scenarios all behave as expected', $sc['status'] === 200 && !array_filter($sc['json']['scenarios'] ?? $sc['json']['items'] ?? [], fn($s) => ($s['actual'] ?? '') !== $s['expected']));
check('GPA calculator: 70:3, 60:3, 50:3 = 4.00', str_contains($admin->call('GET', '/lab/run/gpa', null, ['courses' => '70:3, 60:3, 50:3'])['json']['summary'], 'GPA 4.00'));
check('GPA calculator rejects bad input', $admin->call('GET', '/lab/run/gpa', null, ['courses' => '90:x'])['status'] === 422);
check('class calculator: 4.50 is First Class', str_contains($admin->call('GET', '/lab/run/classify', null, ['cgpa' => 4.5])['json']['summary'], 'First Class'));
check('class calculator rejects a CGPA above 5', $admin->call('GET', '/lab/run/classify', null, ['cgpa' => 7])['status'] === 422);
check('unit-load calculator: 21 + 4 is blocked', str_contains($admin->call('GET', '/lab/run/load', null, ['current' => 21, 'adding' => 4, 'max' => 24])['json']['summary'], '25 units') || str_contains($admin->call('GET', '/lab/run/load', null, ['current' => 21, 'adding' => 4, 'max' => 24])['json']['summary'], '21 + 4'));
check('SQL injection text in search is harmless', $aud->call('GET', '/r/students', null, ['q' => "' OR 1=1 --"])['json']['total'] === 0);
check('writes are recorded in the audit log', $admin->call('GET', '/audit', null, ['q' => 'approve'])['json']['meta']['total'] > 0);
check('result approval appears in the audit trail with the actor', (bool) array_filter($admin->call('GET', '/audit', null, ['group' => 'results'])['json']['items'], fn($i) => $i['username'] === 'hod'));
summary();
