<?php
declare(strict_types=1);

/**
 * Dashboard, reports, admin panel, demo pack and lab. All figures come from the project's
 * Provider class (api/controllers/Provider.php) so this file is identical in every project.
 */
final class GenericController
{
    public static function dashboard(): never
    {
        Auth::require('dashboard.view');
        Http::ok(Provider::dashboard());
    }

    public static function queues(): never
    {
        Auth::requireLogin();
        Http::ok(['items' => Provider::queues()]);
    }

    public static function summary(): never
    {
        Auth::require('reports.view');
        $d = Provider::summary();
        $d['generated_at'] = Db::now();
        Http::ok($d);
    }

    public static function system(): never
    {
        Auth::require('reports.view');
        $d = Provider::system();
        $d['generated_at'] = Db::now();
        Http::ok($d);
    }

    public static function overview(): never
    {
        Auth::require('settings.manage');
        $driver = (string) Config::get('db.driver');
        $byRole = [];
        foreach (Db::all('SELECT role, COUNT(*) c FROM users GROUP BY role ORDER BY role') as $r) {
            $byRole[$r['role']] = (int) $r['c'];
        }
        $tables = [];
        foreach (Provider::tables() as $t) {
            $tables[] = ['table' => $t, 'rows' => Db::count("SELECT COUNT(*) FROM {$t}")];
        }
        $since = date('Y-m-d H:i:s', time() - 86400);
        $since7 = date('Y-m-d H:i:s', time() - 7 * 86400);
        Http::ok([
            'system' => [
                'app' => Config::get('app_name'), 'php' => PHP_VERSION, 'driver' => $driver === 'sqlite' ? 'SQLite (test mode)' : 'MySQL / MariaDB',
                'server_time' => Db::now(), 'demo_mode' => (bool) Config::get('demo_mode'),
                'pdo_mysql' => extension_loaded('pdo_mysql'), 'gd' => extension_loaded('gd'), 'mbstring' => extension_loaded('mbstring'),
            ],
            'users' => [
                'total' => Db::count('SELECT COUNT(*) FROM users'), 'active' => Db::count('SELECT COUNT(*) FROM users WHERE is_active = 1'),
                'locked' => Db::count('SELECT COUNT(*) FROM users WHERE locked_until IS NOT NULL AND locked_until > ?', [Db::now()]),
                'must_change' => Db::count('SELECT COUNT(*) FROM users WHERE must_change_password = 1'), 'by_role' => $byRole,
                'recent_logins' => Db::all('SELECT username, full_name, role, last_login_at FROM users WHERE last_login_at IS NOT NULL ORDER BY last_login_at DESC LIMIT 5'),
            ],
            'queues'   => Provider::queues(),
            'showcase' => Provider::showcase(),
            'tables'   => $tables,
            'activity' => [
                'audit_24h' => Db::count('SELECT COUNT(*) FROM audit_logs WHERE created_at >= ?', [$since]),
                'failed_logins_7d' => Db::count("SELECT COUNT(*) FROM audit_logs WHERE action = 'auth.login_failed' AND created_at >= ?", [$since7]),
                'recent' => Db::all('SELECT action, username, created_at FROM audit_logs ORDER BY id DESC LIMIT 8'),
            ],
        ]);
    }

    public static function scenarios(): never
    {
        Auth::require('dashboard.view');
        if (!Config::get('demo_mode')) {
            Http::error('The demo pack is only available while demo_mode is on.', 404);
        }
        Http::ok(['scenarios' => Provider::scenarios(Http::queryString('run') === '1')]);
    }

    public static function labMeta(): never
    {
        Auth::require('dashboard.view');
        Http::ok(Provider::labMeta());
    }

    public static function labRun(string $id): never
    {
        Auth::require('dashboard.view');
        $in = [];
        foreach ($_GET as $k => $v) {
            if ($k !== 'r' && is_string($v)) {
                $in[$k] = $v;
            }
        }
        $r = Provider::labRun($id, $in);
        $r === null ? Http::notFound('Calculator') : Http::ok($r);
    }

    public static function labCheck(): never
    {
        Auth::require('dashboard.view');
        Http::ok(Provider::labCheck(Http::queryString('number')));
    }
}
