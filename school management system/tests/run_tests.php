<?php
declare(strict_types=1);
/**
 * One-command test runner:   php tests/run_tests.php
 *
 *  1. builds a temporary SQLite database (with the demo data)
 *  2. starts PHP's built-in web server on port 8099
 *  3. runs tests/api_test.php against it
 *  4. stops the server and deletes the temporary files
 */
$root = realpath(__DIR__ . '/..');
$db   = sys_get_temp_dir() . '/app_test_' . getmypid() . '.sqlite';
$port = random_int(20000, 40000);

passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/build_sqlite.php') . ' ' . escapeshellarg($db) . ' --demo', $rc);
if ($rc !== 0) { exit(1); }

$env = ['APP_DB_DRIVER' => 'sqlite', 'APP_SQLITE_PATH' => $db] + getenv();
$cmd = sprintf('exec %s -S 127.0.0.1:%d -t %s', escapeshellarg(PHP_BINARY), $port, escapeshellarg($root));
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $root, $env);
if (!is_resource($proc)) { fwrite(STDERR, "Could not start the PHP test server\n"); exit(1); }

$up = false;
for ($i = 0; $i < 50 && !$up; $i++) {
    usleep(100000);
    $up = @fsockopen('127.0.0.1', $port, $e, $s, 0.2) !== false;
}
$rc = 1;
if ($up) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/api_test.php') . ' http://127.0.0.1:' . $port, $rc);
} else {
    fwrite(STDERR, "Test server did not start\n");
}
proc_terminate($proc);
proc_close($proc);
@unlink($db);
exit($rc);
