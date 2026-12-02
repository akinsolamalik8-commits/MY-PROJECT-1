<?php
declare(strict_types=1);

final class AuditController
{
    public static function shape(array $r): array
    {
        $details = null;
        if (!empty($r['details'])) {
            $decoded = json_decode((string) $r['details'], true);
            $details = is_array($decoded) ? $decoded : null;
        }
        return [
            'id'          => (int) $r['id'],
            'username'    => $r['username'] ?? null,
            'action'      => $r['action'],
            'entity_type' => $r['entity_type'] ?? null,
            'entity_id'   => isset($r['entity_id']) ? (int) $r['entity_id'] : null,
            'details'     => $details,
            'ip_address'  => $r['ip_address'] ?? null,
            'created_at'  => $r['created_at'],
        ];
    }

    /** GET /audit */
    public static function index(): never
    {
        $u = Auth::require('audit.view');
        $where  = [];
        $params = [];

        $q = str_replace(['%', '_', '\\'], '', Http::queryString('q'));
        if ($q !== '') {
            $where[] = '(username LIKE ? OR action LIKE ? OR details LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $group = Http::queryString('group');
        if (preg_match('/^[a-z_]{2,20}$/', $group)) {
            $where[]  = 'action LIKE ?';
            $params[] = $group . '.%';
        }
        if (Validator::parseDate(Http::queryString('from'))) {
            $where[]  = 'created_at >= ?';
            $params[] = Http::queryString('from') . ' 00:00:00';
        }
        if (Validator::parseDate(Http::queryString('to'))) {
            $where[]  = 'created_at <= ?';
            $params[] = Http::queryString('to') . ' 23:59:59';
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        if (Http::queryString('format') === 'csv') {
            $rows = Db::all('SELECT created_at, username, action, entity_type, entity_id, details, ip_address FROM audit_logs' . $w . ' ORDER BY id DESC LIMIT 20000', $params);
            Audit::log('report.export', null, null, ['report' => 'audit', 'rows' => count($rows)], $u);
            Http::csv('audit-log-' . date('Ymd-His') . '.csv', ['Date', 'User', 'Action', 'Entity', 'Entity ID', 'Details', 'IP address'], $rows);
        }

        $page    = Http::queryInt('page', 1);
        $perPage = Http::queryInt('per_page', 20, 5, 100);
        $total   = Db::count('SELECT COUNT(*) FROM audit_logs' . $w, $params);
        $rows    = Db::all('SELECT * FROM audit_logs' . $w . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        Http::ok([
            'items' => array_map([self::class, 'shape'], $rows),
            'meta'  => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage))],
        ]);
    }
}
