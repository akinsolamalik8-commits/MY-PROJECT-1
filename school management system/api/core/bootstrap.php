<?php
declare(strict_types=1);

/**
 * Bootstrap: autoloading, error handling, security headers, session.
 */
define('NIMS_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'controllers'] as $dir) {
        $file = NIMS_ROOT . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require NIMS_ROOT . '/core/Database.php';   // also declares the Lob helper class

date_default_timezone_set((string) Config::get('timezone', 'UTC'));
ini_set('display_errors', Config::get('debug') ? '1' : '0');
error_reporting(E_ALL);

// Turn PHP warnings into exceptions so nothing fails silently.
set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log('App error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Db::rollback();
    if (!headers_sent()) {
        $extra = [];
        if (Config::get('debug')) {
            $extra['debug'] = $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
        }
        $msg = 'Something went wrong on the server. Please try again.';
        if ($e instanceof PDOException && Config::get('debug') === false) {
            $msg = 'The database is unavailable or not set up correctly. Please contact the administrator.';
        }
        Http::error($msg, 500, $extra);
    }
});

// Security headers on every API response
if (PHP_SAPI !== 'cli') {
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
}

if (PHP_SAPI !== 'cli') {
    Auth::startSession();
}
