<?php
declare(strict_types=1);
/** Dumps facts about this project (as JSON) for the documentation generator. Usage: php tools/export_docinfo.php */
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/docinfo_' . getmypid() . '.sqlite';
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/build_sqlite.php') . ' ' . escapeshellarg($tmp) . ' --demo > /dev/null');
putenv('APP_DB_DRIVER=sqlite'); putenv('APP_SQLITE_PATH=' . $tmp);
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/api/core/bootstrap.php';
$pdo = Db::pdo();
$tables = [];
foreach (Db::all("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $t) {
    $cols = array_map(static fn($c) => ['name' => $c['name'], 'type' => $c['type'], 'pk' => (int) $c['pk']], $pdo->query("PRAGMA table_info({$t['name']})")->fetchAll(PDO::FETCH_ASSOC));
    $tables[$t['name']] = ['columns' => $cols, 'rows' => Db::count("SELECT COUNT(*) FROM {$t['name']}")];
}
echo json_encode([
    'project' => Project::all(), 'permissions' => Project::permissions(), 'resources' => require $root . '/api/config/resources.php', 'tables' => $tables,
    'scenarios' => Provider::scenarios(true), 'dashboard' => Provider::dashboard(), 'summary' => Provider::summary(), 'lab' => Provider::labMeta(), 'showcase' => Provider::showcase(),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
@unlink($tmp);
