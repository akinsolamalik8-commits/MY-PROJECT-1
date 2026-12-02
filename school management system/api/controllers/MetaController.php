<?php
declare(strict_types=1);

/** Browser bootstrap data (navigation, resources, roles) and the settings screen. */
final class MetaController
{
    /** GET /meta */
    public static function meta(): never
    {
        $u = Auth::requireLogin();
        $p = Project::all();
        Http::ok([
            'roles'        => array_keys($p['role_info']),
            'role_info'    => $p['role_info'],
            'settings'     => Settings::all(),
            'nav'          => $p['nav'],
            'resources'    => ResourceController::meta(),
            'brand'        => $p['brand'],
            'footer'       => $p['footer'],
            'search'       => $p['search'] ?? null,
            'audit_groups' => $p['audit_groups'],
            'user_role'    => $u['role'],
        ]);
    }

    /** GET /settings (admin) */
    public static function settings(): never
    {
        Auth::require('settings.manage');
        Http::ok(['settings' => Settings::all(), 'schema' => Project::get('settings')]);
    }

    /** PUT /settings */
    public static function saveSettings(): never
    {
        $u = Auth::require('settings.manage');
        $rules = [];
        foreach (Project::get('settings') as $s) {
            $rules[$s['key']] = $s['rule'];
        }
        [$data, $errors] = Validator::check(Http::body(), $rules);
        if ($errors) {
            Http::validation($errors);
        }
        $changes = Audit::diff(Settings::all(), array_map('strval', $data));
        foreach ($data as $k => $v) {
            Settings::set($k, (string) $v);
        }
        Audit::log('settings.update', 'settings', null, ['changes' => $changes], $u);
        Http::ok(['settings' => Settings::all()]);
    }
}
