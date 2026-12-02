<?php
declare(strict_types=1);
/**
 * INSTALLATION CHECKER  -  run from the project folder:
 *
 *     php tools/check_install.php
 *
 * It tells you, in plain words, whether PHP, the extensions, the database
 * connection and the database tables are ready for the application.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this file from the command line.'); }

define('NIMS_ROOT', dirname(__DIR__) . '/api');
require NIMS_ROOT . '/core/Config.php';

$ok = true;
$line = function (bool $pass, string $label, string $help = '') use (&$ok) {
    if (!$pass) { $ok = false; }
    echo ($pass ? "  [ OK ]  " : "  [FAIL]  ") . $label . "\n";
    if (!$pass && $help !== '') { echo "          -> $help\n"; }
};

echo "\nUniversity Management System - University of Ibadan (Case Study) - installation check\n====================\n\n";
$line(version_compare(PHP_VERSION, '8.1.0', '>='), 'PHP version ' . PHP_VERSION . ' (8.1 or newer needed)', 'Install PHP 8.1+ (XAMPP 8.1 or newer).');
foreach (['pdo', 'pdo_mysql', 'mbstring', 'json', 'gd', 'fileinfo'] as $ext) {
    $line(extension_loaded($ext), "PHP extension: $ext", "Enable extension=$ext in php.ini and restart Apache.");
}
$local = NIMS_ROOT . '/config/config.local.php';
$line(is_file($local), 'config.local.php exists', 'Copy api/config/config.local.sample.php to api/config/config.local.php and enter your database details.');

$db = Config::get('db');
echo "\n  Database settings in use: host={$db['host']} port={$db['port']} name={$db['name']} user={$db['user']}\n\n";
try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int) $db['port'], $db['name']), $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $line(true, 'Connected to MySQL (server ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ')');
    $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['users', 'faculties', 'departments', 'courses', 'students', 'registrations', 'results', 'fees', 'photos', 'audit_logs', 'settings', 'rate_limits'] as $t) {
        $line(in_array($t, $have, true), "Table: $t", 'Import database/01_schema.sql in phpMyAdmin.');
    }
    if (in_array('users', $have, true)) {
        $line((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0, 'At least one user exists', 'Import database/02_base_data.sql.');
        $line((int) $pdo->query('SELECT COUNT(*) FROM faculties')->fetchColumn() > 0, 'Base data is loaded', 'Import database/02_base_data.sql.');
    }
} catch (Throwable $e) {
    $line(false, 'Database connection', $e->getMessage());
}
echo "\n" . ($ok ? "RESULT: everything looks good. Open the site in your browser.\n" : "RESULT: please fix the [FAIL] lines above and run this check again.\n") . "\n";
exit($ok ? 0 : 1);
