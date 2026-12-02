<?php
/**
 * University Management System - University of Ibadan (Case Study) - configuration (safe defaults).
 *
 * IMPORTANT FOR GITHUB:
 *   Never type your real database password in this file, because this file is committed to GitHub.
 *   Copy  config.local.sample.php  to  config.local.php  and put your real values there.
 *   config.local.php is listed in .gitignore so it is never uploaded.
 */
$config = [
    'app_name'  => 'University Management System - University of Ibadan (Case Study)',
    'debug'     => false,          // true = show detailed error messages (development only)
    'demo_mode' => true,           // true = show demo accounts + demo pack. Set false in production.
    'timezone'  => 'Africa/Lagos',

    'db' => [
        'driver'      => 'mysql',  // 'mysql' for real use. 'sqlite' is only used by the automated test-suite.
        'host'        => '127.0.0.1',
        'port'        => 3306,
        'name'        => 'university_db',
        'user'        => 'root',
        'pass'        => '',
        'charset'     => 'utf8mb4',
        'sqlite_path' => null,
    ],

    'session' => [
        'name'         => 'CAMPUSSESSID',
        'idle_timeout' => 7200,    // seconds of inactivity before automatic sign-out (2 hours)
    ],

    'security' => [
        'max_failed_attempts' => 5,   // wrong passwords before the account is temporarily locked
        'lock_minutes'        => 15,
        'min_password_length' => 8,
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, (array) require $local);
}

// Environment overrides (used by the automated tests and by container deployments)
if (($v = getenv('APP_DB_DRIVER')) !== false && $v !== '')  { $config['db']['driver'] = $v; }
if (($v = getenv('APP_SQLITE_PATH')) !== false && $v !== '') { $config['db']['sqlite_path'] = $v; }
if (($v = getenv('APP_DB_HOST')) !== false && $v !== '')    { $config['db']['host'] = $v; }
if (($v = getenv('APP_DB_NAME')) !== false && $v !== '')    { $config['db']['name'] = $v; }
if (($v = getenv('APP_DB_USER')) !== false && $v !== '')    { $config['db']['user'] = $v; }
if (($v = getenv('APP_DB_PASS')) !== false)                 { $config['db']['pass'] = $v; }

return $config;
