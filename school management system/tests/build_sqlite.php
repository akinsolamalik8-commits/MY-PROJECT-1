<?php
declare(strict_types=1);
/**
 * TEST HELPER - builds a throw-away SQLite database from the MySQL .sql files so the whole
 * API can be tested on a machine that has no MySQL server.
 *   php tests/build_sqlite.php /path/to/test.sqlite [--demo]
 * (Production always uses MySQL - this converter exists only for automated testing.)
 */
$target = $argv[1] ?? null;
if (!$target) { fwrite(STDERR, "usage: php tests/build_sqlite.php <file.sqlite> [--demo]\n"); exit(2); }
$withDemo = in_array('--demo', $argv, true);
$dir = __DIR__ . '/../database';

$schema = (string) file_get_contents($dir . '/01_schema.sql');
$schema = preg_replace('/^--.*$/m', '', $schema);
$schema = str_replace('SET NAMES utf8mb4;', '', $schema);
$schema = str_replace('INT UNSIGNED NOT NULL AUTO_INCREMENT', 'INTEGER PRIMARY KEY AUTOINCREMENT', $schema);
$schema = preg_replace('/^\s*PRIMARY KEY \(id\),?\s*$/m', '', $schema);
$schema = preg_replace('/ENUM\([^)]*\)/', 'TEXT', $schema);
$schema = str_replace(' UNSIGNED', '', $schema);
$schema = preg_replace('/^\s*UNIQUE KEY \w+ \(([^)]*)\)/m', '  UNIQUE ($1)', $schema);
$schema = preg_replace('/^\s*KEY \w+ \([^)]*\),?\s*$/m', '', $schema);
$schema = preg_replace('/\)\s*ENGINE=[^;]*;/', ');', $schema);
$schema = preg_replace('/,(\s*\n\s*)\)/', '$1)', $schema);

@unlink($target);
$pdo = new PDO('sqlite:' . $target);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec($schema);
foreach (array_filter(['02_base_data.sql', $withDemo ? '03_demo_data.sql' : null]) as $f) {
    if (!is_file($dir . '/' . $f) || trim((string) file_get_contents($dir . '/' . $f)) === '') { continue; }
    $sql = str_replace('SET NAMES utf8mb4;', '', (string) file_get_contents($dir . '/' . $f));
    $pdo->exec($sql);
}
$n = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
echo "SQLite test database ready: $target ($n users)\n";
