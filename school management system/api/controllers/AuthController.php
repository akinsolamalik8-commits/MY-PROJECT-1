<?php
declare(strict_types=1);

final class AuthController
{
    /** GET /auth/config - public. Also hands the browser a CSRF token before login. */
    public static function config(): never
    {
        $s = Settings::all();
        Http::ok([
            'app_name'  => Config::get('app_name'),
            'demo_mode' => (bool) Config::get('demo_mode'),
            'org_name'  => $s['org_name'],
            
            
            'tagline'   => Project::get('tagline', ''),
            'login'     => Project::login(),
            'csrf'      => Auth::csrf(),
        ]);
    }

    /** GET /auth/me */
    public static function me(): never
    {
        $u = Auth::requireLogin(true);
        Http::ok(['user' => Auth::publicUser($u), 'csrf' => Auth::csrf(), 'settings' => Settings::all()]);
    }

    /** POST /auth/login */
    public static function login(): never
    {
        $in       = Http::body();
        $username = strtolower(trim((string) ($in['username'] ?? '')));
        $password = (string) ($in['password'] ?? '');
        if ($username === '' || $password === '') {
            Http::validation(['username' => $username === '' ? 'Enter your username.' : '', 'password' => $password === '' ? 'Enter your password.' : '']);
        }

        // Slow down automated guessing from one address
        if (!RateLimit::hit('login:' . Http::ip(), 30, 600)) {
            Audit::log('auth.throttled', null, null, [], null, $username);
            Http::error('Too many sign-in attempts. Please wait a few minutes and try again.', 429);
        }

        $u = Db::one('SELECT * FROM users WHERE LOWER(username) = ?', [$username]);

        // Constant-ish timing: always run a password hash comparison
        $dummy = '$2y$10$syye/GLvxLh8dZdEppN3eeakTCOLO0NhzYcqA.nrLmp/N2gJ7t7dG';
        if (!$u) {
            password_verify($password, $dummy);
            Audit::log('auth.login_failed', null, null, ['reason' => 'unknown user'], null, substr($username, 0, 50));
            Http::error('Invalid username or password.', 401);
        }

        if ($u['locked_until'] && strtotime((string) $u['locked_until']) > time()) {
            $mins = (int) ceil((strtotime((string) $u['locked_until']) - time()) / 60);
            Audit::log('auth.login_blocked', 'user', (int) $u['id'], ['reason' => 'locked'], null, $u['username']);
            Http::error("This account is temporarily locked. Try again in {$mins} minute(s).", 423);
        }

        if (!password_verify($password, $u['password_hash'])) {
            $fails = (int) $u['failed_attempts'] + 1;
            $max   = (int) Config::get('security.max_failed_attempts', 5);
            $upd   = ['failed_attempts' => $fails, 'updated_at' => Db::now()];
            if ($fails >= $max) {
                $upd['locked_until']    = date('Y-m-d H:i:s', time() + 60 * (int) Config::get('security.lock_minutes', 15));
                $upd['failed_attempts'] = 0;
            }
            Db::update('users', $upd, 'id = ?', [(int) $u['id']]);
            Audit::log('auth.login_failed', 'user', (int) $u['id'], ['attempt' => $fails], null, $u['username']);
            Http::error('Invalid username or password.', 401);
        }

        if ((int) $u['is_active'] !== 1) {
            Audit::log('auth.login_blocked', 'user', (int) $u['id'], ['reason' => 'disabled'], null, $u['username']);
            Http::error('This account has been disabled. Contact the administrator.', 403);
        }

        Db::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => Db::now()], 'id = ?', [(int) $u['id']]);
        Auth::login($u);
        $fresh = Auth::user();
        Audit::log('auth.login', 'user', (int) $u['id'], [], $fresh);
        Http::ok(['user' => Auth::publicUser($fresh), 'csrf' => Auth::csrf(), 'settings' => Settings::all()]);
    }

    /** POST /auth/logout */
    public static function logout(): never
    {
        $u = Auth::user();
        if ($u) {
            Audit::log('auth.logout', 'user', $u['id'], [], $u);
        }
        Auth::logout();
        Auth::startSession();
        Http::ok(['csrf' => Auth::csrf()]);
    }

    /** POST /auth/change-password */
    public static function changePassword(): never
    {
        $u  = Auth::requireLogin(true);
        $in = Http::body();
        $current = (string) ($in['current_password'] ?? '');
        $new     = (string) ($in['new_password'] ?? '');

        $row = Db::one('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            Http::validation(['current_password' => 'Your current password is not correct.']);
        }
        if ($problem = Auth::passwordProblem($new)) {
            Http::validation(['new_password' => $problem]);
        }
        if ($new === $current) {
            Http::validation(['new_password' => 'Choose a password different from the current one.']);
        }
        Db::update('users', [
            'password_hash'        => password_hash($new, PASSWORD_BCRYPT),
            'must_change_password' => 0,
            'updated_at'           => Db::now(),
        ], 'id = ?', [$u['id']]);
        Audit::log('auth.password_changed', 'user', $u['id'], [], $u);
        Http::ok(['message' => 'Password changed successfully.']);
    }
}
