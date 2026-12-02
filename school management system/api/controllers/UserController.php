<?php
declare(strict_types=1);

/** Staff account administration (administrator only). */
final class UserController
{
    private static function shape(array $r): array
    {
        return [
            'id'            => (int) $r['id'],
            'username'      => $r['username'],
            'full_name'     => $r['full_name'],
            'email'         => $r['email'],
            'role'          => $r['role'],
            'is_active'     => (int) $r['is_active'] === 1,
            'must_change_password' => (int) $r['must_change_password'] === 1,
            'locked'        => !empty($r['locked_until']) && strtotime((string) $r['locked_until']) > time(),
            'last_login_at' => $r['last_login_at'],
            'created_at'    => $r['created_at'],
        ];
    }

    private static function find(int $id): array
    {
        return Db::one('SELECT * FROM users WHERE id = ?', [$id]) ?? Http::notFound('User');
    }

    private static function activeAdmins(?int $excluding = null): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1";
        $p   = [];
        if ($excluding) {
            $sql .= ' AND id <> ?';
            $p[] = $excluding;
        }
        return Db::count($sql, $p);
    }

    /** GET /users */
    public static function index(): never
    {
        Auth::require('users.manage');
        $rows = Db::all('SELECT * FROM users ORDER BY is_active DESC, role, full_name');
        Http::ok(['items' => array_map([self::class, 'shape'], $rows)]);
    }

    /** POST /users */
    public static function create(): never
    {
        $u  = Auth::require('users.manage');
        $in = Http::body();
        [$d, $errors] = Validator::check($in, [
            'username'  => 'required|string|min:3|max:50',
            'full_name' => 'required|string|min:3|max:120',
            'email'     => 'required|email|max:150',
            'role'      => 'required|in:' . implode(',', Auth::roles()),
        ]);
        if (!isset($errors['username']) && !preg_match('/^[A-Za-z0-9._-]+$/', (string) $d['username'])) {
            $errors['username'] = 'Use letters, numbers, dot, dash and underscore only.';
        }
        if (!isset($errors['username']) && Db::count('SELECT COUNT(*) FROM users WHERE LOWER(username) = ?', [strtolower((string) $d['username'])]) > 0) {
            $errors['username'] = 'This username is already taken.';
        }
        if (!isset($errors['email']) && Db::count('SELECT COUNT(*) FROM users WHERE LOWER(email) = ?', [(string) $d['email']]) > 0) {
            $errors['email'] = 'This email address is already used by another account.';
        }
        if ($errors) {
            Http::validation($errors);
        }
        $temp = Auth::randomPassword();
        $now  = Db::now();
        $id   = Db::insert('users', [
            'username'             => strtolower((string) $d['username']),
            'full_name'            => $d['full_name'],
            'email'                => $d['email'],
            'password_hash'        => password_hash($temp, PASSWORD_BCRYPT),
            'role'                 => $d['role'],
            'is_active'            => 1,
            'must_change_password' => 1,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        Audit::log('user.create', 'user', $id, ['username' => $d['username'], 'role' => $d['role']], $u);
        Http::ok(['user' => self::shape(self::find($id)), 'temporary_password' => $temp], 201);
    }

    /** PUT /users/{id} */
    public static function update(int $id): never
    {
        $u   = Auth::require('users.manage');
        $row = self::find($id);
        $in  = Http::body();
        [$d, $errors] = Validator::check($in, [
            'full_name' => 'required|string|min:3|max:120',
            'email'     => 'required|email|max:150',
            'role'      => 'required|in:' . implode(',', Auth::roles()),
        ]);
        $active = !empty($in['is_active']);
        if (!isset($errors['email']) && Db::count('SELECT COUNT(*) FROM users WHERE LOWER(email) = ? AND id <> ?', [(string) $d['email'], $id]) > 0) {
            $errors['email'] = 'This email address is already used by another account.';
        }
        if ($errors) {
            Http::validation($errors);
        }
        if ($id === $u['id'] && ($d['role'] !== $row['role'] || !$active)) {
            Http::error('You cannot change your own role or deactivate your own account.', 409);
        }
        $losingAdmin = $row['role'] === 'admin' && (int) $row['is_active'] === 1 && ($d['role'] !== 'admin' || !$active);
        if ($losingAdmin && self::activeAdmins($id) === 0) {
            Http::error('At least one active administrator must remain.', 409);
        }
        $new = ['full_name' => $d['full_name'], 'email' => $d['email'], 'role' => $d['role'], 'is_active' => $active ? 1 : 0];
        $changes = Audit::diff($row, $new);
        Db::update('users', $new + ['updated_at' => Db::now()], 'id = ?', [$id]);
        Audit::log('user.update', 'user', $id, ['username' => $row['username'], 'changes' => $changes], $u);
        Http::ok(['user' => self::shape(self::find($id))]);
    }

    /** POST /users/{id}/reset-password */
    public static function resetPassword(int $id): never
    {
        $u   = Auth::require('users.manage');
        $row = self::find($id);
        $temp = Auth::randomPassword();
        Db::update('users', [
            'password_hash' => password_hash($temp, PASSWORD_BCRYPT), 'must_change_password' => 1,
            'failed_attempts' => 0, 'locked_until' => null, 'updated_at' => Db::now(),
        ], 'id = ?', [$id]);
        Audit::log('user.reset_password', 'user', $id, ['username' => $row['username']], $u);
        Http::ok(['user' => self::shape(self::find($id)), 'temporary_password' => $temp]);
    }

    /** POST /users/{id}/unlock */
    public static function unlock(int $id): never
    {
        $u   = Auth::require('users.manage');
        $row = self::find($id);
        Db::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'updated_at' => Db::now()], 'id = ?', [$id]);
        Audit::log('user.unlock', 'user', $id, ['username' => $row['username']], $u);
        Http::ok(['user' => self::shape(self::find($id))]);
    }
}
