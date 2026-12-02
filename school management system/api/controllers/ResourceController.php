<?php
declare(strict_types=1);

/**
 * Generic, configuration-driven CRUD engine.
 * Every business table is described once in api/config/resources.php (fields, rules, permissions, actions).
 * This controller turns that description into list / read / create / update / action / photo endpoints.
 */
final class ResourceController
{
    private static function defs(): array
    {
        static $d = null;
        return $d ??= require NIMS_ROOT . '/config/resources.php';
    }

    private static function def(string $res): array
    {
        return self::defs()[$res] ?? Http::notFound('Resource');
    }

    /** Field list including auto-added defaults. */
    private static function fields(array $def): array
    {
        return $def['fields'];
    }

    private static function formFields(array $def): array
    {
        return array_filter($def['fields'], static fn($f) => empty($f['readonly']));
    }

    /** Public description of all resources for the browser. */
    public static function meta(): array
    {
        $out = [];
        foreach (self::defs() as $name => $d) {
            $fields = [];
            foreach ($d['fields'] as $fname => $f) {
                $fields[] = [
                    'name' => $fname, 'label' => $f['label'] ?? ucfirst(str_replace('_', ' ', $fname)), 'type' => $f['type'] ?? 'text',
                    'options' => $f['options'] ?? null, 'ref' => $f['ref'] ?? null, 'readonly' => !empty($f['readonly']),
                    'required' => str_contains((string) ($f['rule'] ?? ''), 'required'), 'help' => $f['help'] ?? null,
                    'list' => !empty($f['list']), 'filter' => !empty($f['filter']), 'form_hidden' => !empty($f['form_hidden']),
                    'detail_hidden' => !empty($f['detail_hidden']), 'badge' => !empty($f['badge']),
                ];
            }
            $actions = [];
            foreach ($d['actions'] ?? [] as $aname => $a) {
                $actions[] = ['name' => $aname, 'label' => $a['label'], 'perm' => $a['perm'], 'when' => $a['when'] ?? null, 'prompt' => $a['prompt'] ?? null,
                              'tone' => $a['tone'] ?? 'default', 'confirm' => $a['confirm'] ?? null, 'fields' => $a['fields'] ?? null];
            }
            $out[$name] = [
                'title' => $d['title'], 'single' => $d['single'], 'perm' => $d['perm'], 'fields' => $fields, 'label' => $d['label'],
                'badge' => $d['badge'] ?? null, 'photo' => !empty($d['photo']), 'actions' => $actions, 'related' => $d['related'] ?? [],
                'intro' => $d['intro'] ?? null,
            ];
        }
        return $out;
    }

    private static function joins(array $def, string $res): array
    {
        $sel = ['t.*'];
        $joins = [];
        foreach ($def['fields'] as $fname => $f) {
            if (!empty($f['computed'])) {
                $sel[] = "({$f['computed']}) AS {$fname}";
                continue;
            }
            if (($f['type'] ?? '') === 'ref') {
                $rd = self::def($f['ref']);
                $cols = $rd['label'];
                $parts = array_map(static fn($c) => "j_{$fname}.{$c} AS {$fname}__{$c}", $cols);
                $sel = array_merge($sel, $parts);
                $joins[] = "LEFT JOIN {$rd['table']} j_{$fname} ON j_{$fname}.id = t.{$fname}";
            }
        }
        return [implode(', ', $sel), implode(' ', $joins)];
    }

    private static function shape(array $def, array $r): array
    {
        $o = ['id' => (int) $r['id']];
        foreach ($def['fields'] as $fname => $f) {
            $v = $r[$fname] ?? null;
            $t = $f['type'] ?? 'text';
            if ($t === 'ref') {
                $o[$fname] = $v === null ? null : (int) $v;
                $rd = self::def($f['ref']);
                $bits = [];
                foreach ($rd['label'] as $c) {
                    $bits[] = (string) ($r["{$fname}__{$c}"] ?? '');
                }
                $o[$fname . '_label'] = $v === null ? null : trim(implode(' ', $bits));
            } elseif ($t === 'number') {
                $o[$fname] = $v === null ? null : (str_contains((string) $v, '.') ? (float) $v : (int) $v);
            } elseif ($t === 'bool') {
                $o[$fname] = (int) $v === 1;
            } else {
                $o[$fname] = $v;
            }
        }
        $o['created_at'] = $r['created_at'] ?? null;
        if (!empty($def['photo'])) {
            $o['has_photo'] = Db::count('SELECT COUNT(*) FROM photos WHERE entity = ? AND entity_id = ?', [$def['table'], (int) $r['id']]) > 0;
        }
        $o['_label'] = trim(implode(' ', array_map(static fn($c) => (string) ($r[$c] ?? ''), $def['label'])));
        return $o;
    }

    private static function rules(array $def, bool $forUpdate = false): array
    {
        $rules = [];
        foreach (self::formFields($def) as $fname => $f) {
            $t = $f['type'] ?? 'text';
            $rule = $f['rule'] ?? '';
            if ($rule === '') {
                $rule = match ($t) {
                    'number' => 'numeric', 'date' => 'date', 'select' => 'in:' . implode(',', $f['options'] ?? []),
                    'ref' => 'int', 'bool' => '', default => 'string|max:255',
                };
            }
            $rules[$fname] = $rule;
        }
        return $rules;
    }

    private static function readInput(array $def, array $in, bool $partial = false): array
    {
        $rules = self::rules($def);
        if ($partial) {
            foreach ($rules as $k => $r) {
                if (!array_key_exists($k, $in)) {
                    $rules[$k] = trim(str_replace('required', '', $r), '|');
                    $rules[$k] = preg_replace('/\|{2,}/', '|', $rules[$k]);
                }
            }
        }
        [$data, $errors] = Validator::check($in, $rules);
        foreach (self::formFields($def) as $fname => $f) {
            $t = $f['type'] ?? 'text';
            if ($t === 'bool') {
                $data[$fname] = !empty($in[$fname]) ? 1 : 0;
                unset($errors[$fname]);
            }
            if ($t === 'ref' && !isset($errors[$fname]) && ($data[$fname] ?? null) !== null) {
                $rd = self::def($f['ref']);
                if (!Db::one("SELECT id FROM {$rd['table']} WHERE id = ?", [(int) $data[$fname]])) {
                    $errors[$fname] = 'Choose a valid option.';
                }
            }
        }
        return [$data, $errors];
    }

    private static function perm(array $def, string $kind): array
    {
        return Auth::require($def['perm'][$kind] ?? $def['perm']['view']);
    }

    private static function hook(array $def, string $name): ?callable
    {
        $m = $def['hooks'][$name] ?? null;
        return $m ? [Hooks::class, $m] : null;
    }

    /** GET /r/{res} */
    public static function index(string $res): never
    {
        $def = self::def($res);
        $u = self::perm($def, 'view');
        [$sel, $joins] = self::joins($def, $res);
        $where = [];
        $p = [];
        $q = str_replace(['%', '_', '\\'], '', Http::queryString('q'));
        if ($q !== '') {
            $ors = [];
            foreach ($def['search'] as $c) {
                $ors[] = "t.{$c} LIKE ?";
                $p[] = "%$q%";
            }
            $where[] = '(' . implode(' OR ', $ors) . ')';
        }
        foreach ($def['fields'] as $fname => $f) {
            if (!empty($f['filter']) || ($f['type'] ?? '') === 'ref' || ($f['type'] ?? '') === 'select') {
                $v = Http::queryString($fname);
                if ($v !== '') {
                    $where[] = "t.{$fname} = ?";
                    $p[] = $v;
                }
            }
        }
        if (!empty($def['scope'])) {
            $s = call_user_func([Hooks::class, $def['scope']], $u);
            if ($s) {
                $where[] = $s[0];
                $p = array_merge($p, $s[1]);
            }
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = Db::count("SELECT COUNT(*) FROM {$def['table']} t{$w}", $p);
        $order = $def['order'] ?? 't.id DESC';
        if (Http::queryString('format') === 'csv') {
            Auth::require('reports.view');
            $rows = Db::all("SELECT {$sel} FROM {$def['table']} t {$joins}{$w} ORDER BY {$order} LIMIT 5000", $p);
            $head = ['ID'];
            foreach ($def['fields'] as $f) {
                $head[] = $f['label'] ?? '';
            }
            $out = [];
            foreach ($rows as $r) {
                $s = self::shape($def, $r);
                $line = [$s['id']];
                foreach ($def['fields'] as $fname => $f) {
                    $line[] = ($f['type'] ?? '') === 'ref' ? ($s[$fname . '_label'] ?? '') : ($s[$fname] ?? '');
                }
                $out[] = $line;
            }
            Audit::log('report.export', $res, null, ['rows' => count($out)], $u);
            Http::csv($res . '-' . date('Ymd') . '.csv', $head, $out);
        }
        $per = Http::queryInt('per', 12, 1, 100);
        $page = Http::queryInt('page', 1);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($page, $pages);
        $rows = Db::all("SELECT {$sel} FROM {$def['table']} t {$joins}{$w} ORDER BY {$order} LIMIT {$per} OFFSET " . (($page - 1) * $per), $p);
        Http::ok(['items' => array_map(fn($r) => self::shape($def, $r), $rows), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per, 'per_page' => $per]);
    }

    /** GET /r/{res}/options  - id + label pairs for drop-downs */
    public static function options(string $res): never
    {
        $def = self::def($res);
        Auth::requireLogin();
        $cols = array_merge(['id'], $def['label']);
        $extra = $def['option_where'] ?? '';
        $rows = Db::all('SELECT ' . implode(', ', $cols) . " FROM {$def['table']} " . ($extra ? "WHERE {$extra} " : '') . 'ORDER BY ' . $def['label'][0] . ' LIMIT 1000');
        Http::ok(['items' => array_map(static fn($r) => ['id' => (int) $r['id'], 'label' => trim(implode(' ', array_map(static fn($c) => (string) $r[$c], $def['label'])))], $rows)]);
    }

    private static function load(array $def, string $res, int $id): array
    {
        [$sel, $joins] = self::joins($def, $res);
        $r = Db::one("SELECT {$sel} FROM {$def['table']} t {$joins} WHERE t.id = ?", [$id]);
        return $r ?? Http::notFound($def['single']);
    }

    /** GET /r/{res}/{id} */
    public static function show(string $res, int $id): never
    {
        $def = self::def($res);
        self::perm($def, 'view');
        Http::ok(['item' => self::shape($def, self::load($def, $res, $id))]);
    }

    /** POST /r/{res} */
    public static function create(string $res): never
    {
        $def = self::def($res);
        $u = self::perm($def, 'create');
        $in = Http::body();
        [$data, $errors] = self::readInput($def, $in);
        if (!$errors && ($h = self::hook($def, 'validate'))) {
            $errors = $h($data, null, $u) ?: [];
        }
        if ($errors) {
            Http::validation($errors);
        }
        foreach ($def['defaults'] ?? [] as $k => $v) {
            $data[$k] = $data[$k] ?? $v;
        }
        $data['created_at'] = Db::now();
        if (!empty($def['created_by'])) {
            $data['created_by'] = $u['id'];
        }
        if ($h = self::hook($def, 'before_create')) {
            $data = $h($data, $u, $in);
        }
        $photo = null;
        if (!empty($def['photo']) && !empty($in['photo'])) {
            $pp = Photo::fromDataUrl((string) $in['photo']);
            if (is_string($pp)) {
                Http::validation(['photo' => $pp]);
            }
            $photo = $pp;
        }
        Db::begin();
        $id = Db::insert($def['table'], $data);
        if ($photo) {
            Photo::save($def['table'], $id, $photo[0], $photo[1]);
        }
        if ($h = self::hook($def, 'after_create')) {
            $h($id, $data, $u);
        }
        Db::commit();
        Audit::log($res . '.create', $res, $id, ['name' => self::labelOf($def, $data)], $u);
        Http::ok(['item' => self::shape($def, self::load($def, $res, $id))], 201);
    }

    private static function labelOf(array $def, array $row): string
    {
        return trim(implode(' ', array_map(static fn($c) => (string) ($row[$c] ?? ''), $def['label'])));
    }

    /** PUT /r/{res}/{id} */
    public static function update(string $res, int $id): never
    {
        $def = self::def($res);
        $u = self::perm($def, 'edit');
        $old = self::load($def, $res, $id);
        $in = Http::body();
        [$data, $errors] = self::readInput($def, $in, true);
        foreach ($data as $k => $v) {   // fields not sent stay untouched
            if (!array_key_exists($k, $in)) {
                unset($data[$k]);
            }
        }
        if (!$errors && ($h = self::hook($def, 'validate'))) {
            $errors = $h($data, $old, $u) ?: [];
        }
        if ($errors) {
            Http::validation($errors);
        }
        $data['updated_at'] = $def['has_updated_at'] ?? false ? Db::now() : null;
        if ($data['updated_at'] === null) {
            unset($data['updated_at']);
        }
        if ($h = self::hook($def, 'before_update')) {
            $data = $h($data, $old, $u);
        }
        $changes = [];
        foreach ($data as $k => $v) {
            if (array_key_exists($k, $old) && (string) $old[$k] !== (string) $v) {
                $changes[$k] = [$old[$k], $v];
            }
        }
        if (!empty($def['photo']) && !empty($in['photo'])) {
            $pp = Photo::fromDataUrl((string) $in['photo']);
            if (is_string($pp)) {
                Http::validation(['photo' => $pp]);
            }
            Photo::save($def['table'], $id, $pp[0], $pp[1]);
            $changes['photo'] = ['', 'replaced'];
        }
        if ($data) {
            Db::update($def['table'], $data, 'id = ?', [$id]);
        }
        Audit::log($res . '.update', $res, $id, ['name' => self::labelOf($def, $old), 'changes' => $changes], $u);
        Http::ok(['item' => self::shape($def, self::load($def, $res, $id))]);
    }

    /** POST /r/{res}/{id}/do/{action} */
    public static function action(string $res, int $id, string $name): never
    {
        $def = self::def($res);
        $a = $def['actions'][$name] ?? Http::notFound('Action');
        $u = Auth::require($a['perm']);
        $row = self::load($def, $res, $id);
        foreach ($a['when'] ?? [] as $field => $allowed) {
            if (!in_array((string) $row[$field], (array) $allowed, true)) {
                Http::error("This action is not available while {$field} is '{$row[$field]}'.", 409);
            }
        }
        if (!empty($a['maker_checker']) && (int) ($row[$a['maker_checker']] ?? 0) === (int) $u['id']) {
            Http::error('Segregation of duties: you cannot approve your own request. Another officer must do this.', 403);
        }
        $in = Http::body();
        $note = trim((string) ($in['note'] ?? ''));
        if (!empty($a['prompt']) && mb_strlen($note) < 5) {
            Http::validation(['note' => 'Please give a reason of at least 5 characters.']);
        }
        $upd = $a['set'] ?? [];
        Db::begin();
        if (!empty($a['handler'])) {
            $r = call_user_func([Hooks::class, $a['handler']], $row, $in, $u) ?: [];
            $upd = array_merge($upd, $r);
        }
        foreach ($upd as $k => $v) {
            if ($v === '@now') {
                $upd[$k] = Db::now();
            } elseif ($v === '@user') {
                $upd[$k] = $u['id'];
            }
        }
        if (!empty($a['note_field']) && $note !== '') {
            $upd[$a['note_field']] = $note;
        }
        if ($upd) {
            Db::update($def['table'], $upd, 'id = ?', [$id]);
        }
        Db::commit();
        Audit::log($res . '.' . $name, $res, $id, ['name' => self::labelOf($def, $row), 'reason' => $note ?: null], $u);
        Http::ok(['item' => self::shape($def, self::load($def, $res, $id))]);
    }

    /** GET /r/{res}/{id}/photo */
    public static function photo(string $res, int $id): never
    {
        $def = self::def($res);
        self::perm($def, 'view');
        $p = Photo::load($def['table'], $id);
        if (!$p) {
            Http::notFound('Photo');
        }
        Http::image($p[0], $p[1]);
    }
}
