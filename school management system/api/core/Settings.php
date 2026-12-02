<?php
declare(strict_types=1);

/** System settings stored in the database (editable by the administrator). Defaults come from config/project.php. */
final class Settings
{
    public static function defaults(): array
    {
        $out = [];
        foreach (Project::get('settings') as $s) {
            $out[$s['key']] = (string) $s['default'];
        }
        return $out;
    }

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $out = self::defaults();
            try {
                foreach (Db::all('SELECT setting_key, setting_value FROM settings') as $row) {
                    if (array_key_exists($row['setting_key'], $out)) {
                        $out[$row['setting_key']] = (string) $row['setting_value'];
                    }
                }
            } catch (Throwable $e) {
                // table missing before installation - fall back to defaults
            }
            self::$cache = $out;
        }
        return self::$cache;
    }

    public static function get(string $key): string
    {
        return self::all()[$key] ?? '';
    }

    public static function set(string $key, string $value): void
    {
        $exists = Db::count('SELECT COUNT(*) FROM settings WHERE setting_key = ?', [$key]) > 0;
        if ($exists) {
            Db::run('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$value, $key]);
        } else {
            Db::insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
        self::$cache = null;
    }
}
