<?php
declare(strict_types=1);
/** Generic checks shared by every project: sign-in, CSRF, roles, users, settings, audit, admin panel, demo pack, lab. */
function run_common(array $roles, array $noAudit, string $labNumber): void
{
    global $BASE, $PW, $MAIN_RES;
    section('Public configuration & sign-in');
    $c = new Client($BASE);
    $r = $c->call('GET', '/auth/config');
    check('public config is readable without login', $r['status'] === 200 && !empty($r['json']['app_name']));
    check('login page text comes from the server', !empty($r['json']['login']['headline']) && $r['json']['login']['demo_password'] === $PW);
    check('config exposes no database password or hash', !str_contains($r['text'], 'password_hash') && !preg_match('/"pass"\s*:/', $r['text']));
    check('security headers are sent', str_contains(strtolower($r['headers']), 'x-content-type-options: nosniff') && str_contains(strtolower($r['headers']), 'x-frame-options: deny'));
    check('/meta needs sign-in', $c->call('GET', '/meta')['status'] === 401);
    check('/dashboard needs sign-in', $c->call('GET', '/dashboard')['status'] === 401);
    check('record list needs sign-in', $c->call('GET', '/r/' . $MAIN_RES)['status'] === 401);
    check('empty login rejected (422)', $c->call('POST', '/auth/login', ['username' => '', 'password' => ''])['status'] === 422);
    check('wrong password rejected (401)', $c->call('POST', '/auth/login', ['username' => 'admin', 'password' => 'nope'])['status'] === 401);
    check('unknown user gives the same 401 (no user enumeration)', $c->call('POST', '/auth/login', ['username' => 'ghost', 'password' => 'nope'])['status'] === 401);
    $nc = new Client($BASE);
    $nc->csrf = '';
    check('POST without CSRF token is blocked (419)', $nc->call('POST', '/auth/login', ['username' => 'admin', 'password' => $PW], [], false)['status'] === 419);
    $r = $c->login('admin');
    check('admin signs in', $r['status'] === 200 && $r['json']['user']['role'] === 'admin');
    check('permissions are returned with the user', in_array('users.manage', $r['json']['user']['permissions'], true));
    check('/auth/me works', $c->call('GET', '/auth/me')['json']['user']['username'] === 'admin');
    $m = $c->call('GET', '/meta');
    check('meta returns navigation, roles and resources', $m['status'] === 200 && count($m['json']['nav']) > 3 && count($m['json']['roles']) === count($roles) && count($m['json']['resources']) > 5);

    section('Every role can sign in and sees only its own menu');
    foreach ($roles as $role) {
        $x = new Client($BASE);
        $r = $x->login($role);
        check("{$role} can sign in", $r['status'] === 200 && $r['json']['user']['role'] === $role);
        $perms = $r['json']['user']['permissions'];
        check("{$role}: users.manage only for admin", in_array('users.manage', $perms, true) === ($role === 'admin'));
    }

    section('User management');
    $x = new Client($BASE);
    $x->login($noAudit[0]);
    check('non-admin cannot list users (403)', $x->call('GET', '/users')['status'] === 403);
    check('non-admin cannot create users (403)', $x->call('POST', '/users', ['username' => 'zz', 'full_name' => 'Zed Zed', 'email' => 'z@example.com', 'role' => $roles[1]])['status'] === 403);
    $u = $c->call('GET', '/users');
    check('admin lists users', $u['status'] === 200 && count($u['json']['items']) >= count($roles));
    check('bad role rejected', $c->call('POST', '/users', ['username' => 'newbie', 'full_name' => 'New Bie', 'email' => 'nb@example.com', 'role' => 'superman'])['status'] === 422);
    check('bad email rejected', $c->call('POST', '/users', ['username' => 'newbie', 'full_name' => 'New Bie', 'email' => 'nope', 'role' => $roles[1]])['status'] === 422);
    check('duplicate username rejected', $c->call('POST', '/users', ['username' => 'admin', 'full_name' => 'Dup Admin', 'email' => 'dup@example.com', 'role' => $roles[1]])['status'] === 422);
    $n = $c->call('POST', '/users', ['username' => 'tester1', 'full_name' => 'Tester One', 'email' => 'tester1@example.com', 'role' => $roles[count($roles) - 1]]);
    check('admin creates a user', $n['status'] === 201 && !empty($n['json']['temporary_password']));
    $tid = $n['json']['user']['id'] ?? 0; $temp = $n['json']['temporary_password'] ?? '';
    $t = new Client($BASE);
    $r = $t->login('tester1', $temp);
    check('new user signs in with the temporary password', $r['status'] === 200 && $r['json']['user']['must_change_password'] === true);
    check('must-change flag blocks other pages (403)', $t->call('GET', '/meta')['status'] === 403);
    check('weak new password rejected', $t->call('POST', '/auth/change-password', ['current_password' => $temp, 'new_password' => 'short'])['status'] === 422);
    check('password changes', $t->call('POST', '/auth/change-password', ['current_password' => $temp, 'new_password' => 'Better2026x'])['status'] === 200);
    check('after change the user can use the system', $t->call('GET', '/meta')['status'] === 200);
    check('admin edits the user', $c->call('PUT', "/users/{$tid}", ['full_name' => 'Tester Uno', 'email' => 'tester1@example.com', 'role' => $roles[1], 'is_active' => true])['status'] === 200);
    $me = $c->call('GET', '/auth/me')['json']['user']['id'];
    check('admin cannot demote themself (409)', $c->call('PUT', "/users/{$me}", ['full_name' => 'System Administrator', 'email' => 'admin@example.com', 'role' => $roles[1], 'is_active' => true])['status'] === 409);
    for ($i = 0; $i < 5; $i++) { (new Client($BASE))->call('POST', '/auth/login', ['username' => 'tester1', 'password' => 'wrong' . $i]); }
    check('account locks after 5 wrong passwords (423)', (new Client($BASE))->login('tester1', 'Better2026x')['status'] === 423);
    check('admin unlocks the account', $c->call('POST', "/users/{$tid}/unlock")['status'] === 200);
    check('unlocked user can sign in again', (new Client($BASE))->login('tester1', 'Better2026x')['status'] === 200);
    $rp = $c->call('POST', "/users/{$tid}/reset-password");
    check('admin resets a password', $rp['status'] === 200 && !empty($rp['json']['temporary_password']));
    check('deactivated users cannot sign in', $c->call('PUT', "/users/{$tid}", ['full_name' => 'Tester Uno', 'email' => 'tester1@example.com', 'role' => $roles[1], 'is_active' => false])['status'] === 200 && (new Client($BASE))->login('tester1', $rp['json']['temporary_password'])['status'] === 403);

    section('Settings');
    $s = $c->call('GET', '/settings');
    check('admin reads settings', $s['status'] === 200 && count($s['json']['schema']) >= 3);
    check('non-admin cannot read settings (403)', $x->call('GET', '/settings')['status'] === 403);
    $vals = $s['json']['settings'];
    $bad = $vals; $bad['support_email'] = 'not-an-email';
    check('invalid setting rejected', $c->call('PUT', '/settings', $bad)['status'] === 422);
    $vals['org_name'] = 'Changed Org Name';
    check('admin saves settings', $c->call('PUT', '/settings', $vals)['status'] === 200 && $c->call('GET', '/settings')['json']['settings']['org_name'] === 'Changed Org Name');

    section('Audit log');
    $a = $c->call('GET', '/audit');
    check('admin reads the audit log', $a['status'] === 200 && count($a['json']['items']) > 5);
    check('audit contains the sign-in events', (bool) array_filter($a['json']['items'], fn($i) => str_starts_with($i['action'], 'auth.')));
    check('audit filter by group works', $c->call('GET', '/audit', null, ['group' => 'user'])['json']['meta']['total'] > 0);
    check('audit search works', $c->call('GET', '/audit', null, ['q' => 'tester1'])['json']['meta']['total'] > 0);
    $csv = $c->call('GET', '/audit', null, ['format' => 'csv']);
    check('audit exports as CSV', $csv['status'] === 200 && str_contains($csv['text'], 'Action'));
    check('role without audit permission gets 403', $x->call('GET', '/audit')['status'] === 403);
    check('failed sign-ins were recorded', $c->call('GET', '/audit', null, ['q' => 'failed'])['json']['meta']['total'] > 0);

    section('Admin panel, demo pack, lab, reports');
    $o = $c->call('GET', '/admin/overview');
    check('admin overview loads', $o['status'] === 200 && isset($o['json']['system']['php'], $o['json']['users']['by_role'], $o['json']['tables']));
    check('overview lists work queues and showcase numbers', count($o['json']['queues']) >= 3 && count($o['json']['showcase']) >= 3);
    check('every showcase number passes the check-digit test', !array_filter($o['json']['showcase'], fn($i) => !$i['valid']));
    check('table counts are real numbers', $o['json']['tables'][0]['rows'] > 0);
    check('overview is admin only (403)', $x->call('GET', '/admin/overview')['status'] === 403);
    $d = $c->call('GET', '/demo/scenarios');
    check('demo pack lists scenarios', $d['status'] === 200 && count($d['json']['scenarios']) >= 12);
    $d = $c->call('GET', '/demo/scenarios', null, ['run' => 1]);
    $bad = array_filter($d['json']['scenarios'], fn($s) => $s['expected'] !== $s['actual']);
    check('EVERY demo scenario behaves exactly as predicted', $d['status'] === 200 && !$bad, json_encode(array_values($bad)));
    $l = $c->call('GET', '/lab/meta');
    check('lab loads calculators', $l['status'] === 200 && count($l['json']['calculators']) >= 2);
    foreach ($l['json']['calculators'] as $calc) {
        $q = []; foreach ($calc['fields'] as $f) { $q[$f['name']] = (string) $f['default']; }
        $r = $c->call('GET', '/lab/run/' . $calc['id'], null, $q);
        check("calculator '{$calc['id']}' returns steps", $r['status'] === 200 && count($r['json']['steps']) >= 2 && $r['json']['summary'] !== '');
    }
    check('unknown calculator is 404', $c->call('GET', '/lab/run/nothing')['status'] === 404);
    $v = $c->call('GET', '/lab/check', null, ['number' => $labNumber]);
    check('lab accepts a genuine number', $v['json']['valid'] === true);
    check('lab rejects garbage', $c->call('GET', '/lab/check', null, ['number' => 'abc'])['json']['valid'] === false);
    $sm = $c->call('GET', '/reports/summary');
    check('summary report has KPIs, charts and tables', $sm['status'] === 200 && count($sm['json']['kpis']) >= 3 && count($sm['json']['tables']) >= 2);
    $sy = $c->call('GET', '/reports/system');
    check('detailed system report has 4+ sections', $sy['status'] === 200 && count($sy['json']['tables']) >= 4);
    check('reports blocked for roles without permission', $x->call('GET', '/reports/summary')['status'] === 403);
    $dash = $c->call('GET', '/dashboard');
    check('dashboard has KPIs and charts', $dash['status'] === 200 && count($dash['json']['kpis']) === 4 && count($dash['json']['charts']) >= 2);
    check('queues endpoint works', $c->call('GET', '/queues')['status'] === 200);
    check('unknown endpoint is 404', $c->call('GET', '/nothing/here')['status'] === 404);
    check('unknown resource is 404', $c->call('GET', '/r/doesnotexist')['status'] === 404);
    $c->call('POST', '/auth/logout');
    check('after sign-out the session is closed', $c->call('GET', '/meta')['status'] === 401);
}
