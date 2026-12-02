<?php
declare(strict_types=1);

/**
 * API front controller.
 * Every request looks like:   api/index.php?r=/r/records/12&page=2
 * (the "?r=" form works on every web server without extra configuration).
 */
require __DIR__ . '/core/bootstrap.php';

$router = new Router();

// ---- authentication
$router->add('GET',  '/auth/config',          [AuthController::class, 'config']);
$router->add('GET',  '/auth/me',              [AuthController::class, 'me']);
$router->add('POST', '/auth/login',           [AuthController::class, 'login']);
$router->add('POST', '/auth/logout',          [AuthController::class, 'logout']);
$router->add('POST', '/auth/change-password', [AuthController::class, 'changePassword']);

// ---- lookups & settings
$router->add('GET',  '/meta',                 [MetaController::class, 'meta']);
$router->add('GET',  '/settings',             [MetaController::class, 'settings']);
$router->add('PUT',  '/settings',             [MetaController::class, 'saveSettings']);

// ---- dashboard, reports, admin, demo pack, lab
$router->add('GET',  '/dashboard',            [GenericController::class, 'dashboard']);
$router->add('GET',  '/queues',               [GenericController::class, 'queues']);
$router->add('GET',  '/reports/summary',      [GenericController::class, 'summary']);
$router->add('GET',  '/reports/system',       [GenericController::class, 'system']);
$router->add('GET',  '/admin/overview',       [GenericController::class, 'overview']);
$router->add('GET',  '/demo/scenarios',       [GenericController::class, 'scenarios']);
$router->add('GET',  '/lab/meta',             [GenericController::class, 'labMeta']);
$router->add('GET',  '/lab/check',            [GenericController::class, 'labCheck']);
$router->add('GET',  '/lab/run/(\w+)',        [GenericController::class, 'labRun']);

// ---- business records (one generic engine, described in config/resources.php)
$router->add('GET',  '/r/(\w+)',                      [ResourceController::class, 'index']);
$router->add('POST', '/r/(\w+)',                      [ResourceController::class, 'create']);
$router->add('GET',  '/r/(\w+)/options',              [ResourceController::class, 'options']);
$router->add('GET',  '/r/(\w+)/(\d+)',                [ResourceController::class, 'show']);
$router->add('PUT',  '/r/(\w+)/(\d+)',                [ResourceController::class, 'update']);
$router->add('GET',  '/r/(\w+)/(\d+)/photo',          [ResourceController::class, 'photo']);
$router->add('POST', '/r/(\w+)/(\d+)/do/(\w+)',       [ResourceController::class, 'action']);

// ---- audit & users
$router->add('GET',  '/audit',                      [AuditController::class, 'index']);
$router->add('GET',  '/users',                      [UserController::class, 'index']);
$router->add('POST', '/users',                      [UserController::class, 'create']);
$router->add('PUT',  '/users/(\d+)',                [UserController::class, 'update']);
$router->add('POST', '/users/(\d+)/reset-password', [UserController::class, 'resetPassword']);
$router->add('POST', '/users/(\d+)/unlock',         [UserController::class, 'unlock']);

$method = Http::method();
if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
    Auth::verifyCsrf();            // every state-changing request must prove it came from our own pages
}
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = '/' . ltrim((string) ($_GET['r'] ?? ''), '/');
$path = rtrim($path, '/') ?: '/';
$router->dispatch($method === 'HEAD' ? 'GET' : $method, $path);
