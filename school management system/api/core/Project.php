<?php
declare(strict_types=1);

/** Reads api/config/project.php (name, roles, navigation, login text ...). */
final class Project
{
    public static function all(): array
    {
        static $p = null;
        return $p ??= require NIMS_ROOT . '/config/project.php';
    }

    public static function get(string $k, mixed $d = null): mixed
    {
        return self::all()[$k] ?? $d;
    }

    public static function permissions(): array
    {
        static $p = null;
        return $p ??= require NIMS_ROOT . '/config/permissions.php';
    }

    /** What the login page needs (no secrets). */
    public static function login(): array
    {
        $p = self::all();
        return [
            'brand' => $p['brand'], 'headline' => $p['headline'], 'blurb' => $p['blurb'], 'bullets' => $p['bullets'],
            'demo_users' => array_keys($p['role_info']), 'demo_password' => $p['demo_password'], 'disclaimer' => $p['disclaimer'],
            'tagline' => $p['tagline'] ?? '',
        ];
    }
}
