<?php
declare(strict_types=1);

/**
 * Authentication, sessions, CSRF protection and role-based permissions.
 */
final class Auth
{
    /** permission => roles that hold it (defined in api/config/permissions.php) */
    public static function perms(): array
    {
        return Project::permissions();
    }

    /** every role name used by this project */
    public static function roles(): array
    {
        return array_keys(Project::get('role_info'));
    }

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg    = Config::get('session');
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name($cfg['name']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > (int) $cfg['idle_timeout']) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = $now;
    }

    public static function permissionsFor(string $role): array
    {
        $out = [];
        foreach (self::perms() as $perm => $roles) {
            if (in_array($role, $roles, true)) {
                $out[] = $perm;
            }
        }
        return $out;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['uid'] ?? null;
        if ($id) {
            $u = Db::one(
                'SELECT id, username, full_name, email, role, is_active, must_change_password, last_login_at FROM users WHERE id = ?',
                [(int) $id]
            );
            if ($u && (int) $u['is_active'] === 1) {
                $u['id'] = (int) $u['id'];
                $u['must_change_password'] = (int) $u['must_change_password'];
                self::$user = $u;
            } else {
                unset($_SESSION['uid']);
            }
        }
        return self::$user;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);           // prevents session-fixation attacks
        $_SESSION['uid']  = (int) $user['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$loaded = false;
        self::$user   = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], true);
        }
        session_destroy();
        self::$loaded = false;
        self::$user   = null;
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf'];
    }

    /** All state-changing requests must carry the session's CSRF token in a header. */
    public static function verifyCsrf(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || $sent === '' || !hash_equals(self::csrf(), $sent)) {
            Http::error('Your session has expired or the request was blocked. Please refresh the page.', 419);
        }
    }

    public static function requireLogin(bool $allowPasswordChange = false): array
    {
        $u = self::user();
        if (!$u) {
            Http::error('Please sign in to continue.', 401);
        }
        if ($u['must_change_password'] === 1 && !$allowPasswordChange) {
            Http::error('You must change your temporary password before continuing.', 403, ['code' => 'password_change_required']);
        }
        return $u;
    }

    public static function can(string $permission, ?array $user = null): bool
    {
        $user ??= self::user();
        return $user !== null && in_array($user['role'], self::perms()[$permission] ?? [], true);
    }

    public static function require(string $permission): array
    {
        $u = self::requireLogin();
        if (!self::can($permission, $u)) {
            Http::error('You do not have permission to perform this action.', 403);
        }
        return $u;
    }

    public static function publicUser(array $u): array
    {
        return [
            'id'                   => (int) $u['id'],
            'username'             => $u['username'],
            'full_name'            => $u['full_name'],
            'email'                => $u['email'],
            'role'                 => $u['role'],
            'must_change_password' => (int) $u['must_change_password'] === 1,
            'last_login_at'        => $u['last_login_at'] ?? null,
            'permissions'          => self::permissionsFor($u['role']),
        ];
    }

    /** Password policy shared by "change password", "create user" and "reset password". */
    public static function passwordProblem(string $password): ?string
    {
        $min = (int) Config::get('security.min_password_length', 8);
        if (mb_strlen($password) < $min) {
            return "The password must be at least {$min} characters long.";
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'The password must contain at least one letter and one number.';
        }
        return null;
    }

    public static function randomPassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnpqrstuvwxyz';
        $digit = '23456789';
        $sym   = '@#$%&*';
        $pick  = static fn(string $s): string => $s[random_int(0, strlen($s) - 1)];
        $chars = [$pick($upper), $pick($upper), $pick($lower), $pick($lower), $pick($lower), $pick($lower), $pick($digit), $pick($digit), $pick($digit), $pick($sym)];
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }
}
