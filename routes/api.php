<?php

declare(strict_types=1);

use AAF\Http\Request;
use AAF\Http\Response;
use App\Controllers\Auth\UserAccountController;
use App\Controllers\Tools\ToolController;
use App\Services\AnalyticsService;

$router->get('/auth/status', static function (): Response {
    $pdoMysql = in_array('mysql', PDO::getAvailableDrivers(), true);
    return (new Response())->json([
        'authenticated' => isset($_SESSION['aaf_user_id']),
        'database_ready' => $pdoMysql,
        'password_hasher' => defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'unavailable',
    ], $pdoMysql ? 200 : 503);
});
$router->post('/auth/login', static function (Request $request) use ($container, $security): Response {
    $token = (string) $request->input('_csrf', '');
    if ($token !== '' && !$security->validateCsrf($token)) {
        return (new Response())->json(['error' => 'Invalid CSRF token'], 419);
    }
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        return (new Response())->json(['error' => 'PDO MySQL is unavailable in this runtime'], 503);
    }
    $email = strtolower(trim((string) $request->input('email', '')));
    $password = (string) $request->input('password', '');
    if ($email === '' || $password === '') {
        return (new Response())->json(['error' => 'Email and password are required'], 422);
    }
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $statement = $pdo->prepare('SELECT id,password_hash,status FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || !password_verify($password, (string) $user['password_hash']) || ($user['status'] ?? 'active') !== 'active') {
            return (new Response())->json(['error' => 'Invalid credentials'], 401);
        }
        $_SESSION['aaf_user_id'] = (int) $user['id'];
        session_regenerate_id(true);
        return (new Response())->json(['status' => 'authenticated']);
    } catch (\Throwable $e) {
        return (new Response())->json(['error' => 'Authentication temporarily unavailable'], 503);
    }
});
$router->post('/auth/register', static function (Request $request) use ($container, $security): Response {
    $token = (string) $request->input('_csrf', '');
    if ($token !== '' && !$security->validateCsrf($token)) return (new Response())->json(['error' => 'Invalid CSRF token'], 419);
    $name = trim((string) $request->input('name', ''));
    $email = strtolower(trim((string) $request->input('email', '')));
    $password = (string) $request->input('password', '');
    if ($name === '' || strlen($name) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 12) {
        return (new Response())->json(['error' => 'Valid name, email, and 12-character password are required'], 422);
    }
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $statement = $pdo->prepare('INSERT INTO users (name,email,password_hash,status) VALUES (?, ?, ?, ?)');
        $statement->execute([$name, $email, password_hash($password, PASSWORD_ARGON2ID), 'active']);
        $_SESSION['aaf_user_id'] = (int) $pdo->lastInsertId();
        session_regenerate_id(true);
        return (new Response())->json(['status' => 'registered']);
    } catch (\Throwable $e) {
        return (new Response())->json(['error' => 'Registration temporarily unavailable'], 409);
    }
});
$router->post('/auth/logout', static function (): Response {
    unset($_SESSION['aaf_user_id']);
    session_regenerate_id(true);
    return (new Response())->json(['status' => 'logged_out']);
});
$router->get('/auth/2fa/setup', static function () use ($container): Response {
    if (isset($_SESSION['aaf_user_id'])) {
        return (new Response())->json(['error' => 'User account 2FA setup requires an authenticated account'], 401);
    }
    $secret = $container->get(\AAF\Security\TwoFactorManager::class)->generateSecret();
    $_SESSION['aaf_phase2_2fa_secret'] = $secret;
    return (new Response())->json(['secret' => $secret]);
});
$router->get('/auth/sessions', static function (): Response {
    if (!isset($_SESSION['aaf_user_id'])) {
        return (new Response())->json(['error' => 'Unauthenticated'], 401);
    }
    return (new Response())->json(['sessions' => []]);
});
$router->get('/account/profile', static function () use ($container): Response {
    $controller = new UserAccountController($container->get(\AAF\Database\Connection::class), $container->get(\AAF\Security\SessionManager::class), $container->get(\AAF\Security\TwoFactorManager::class));
    return $controller->profile(Request::fromGlobals());
});
$router->get('/account/sessions', static function () use ($container): Response {
    $controller = new UserAccountController($container->get(\AAF\Database\Connection::class), $container->get(\AAF\Security\SessionManager::class), $container->get(\AAF\Security\TwoFactorManager::class));
    return $controller->sessions(Request::fromGlobals());
});
$router->get('/tools', static fn(): Response => (new ToolController())->directory(Request::fromGlobals()));
$router->post('/tools/execute', static fn(): Response => (new ToolController())->execute(Request::fromGlobals()));
$router->post('/tools/favorite', static fn(): Response => (new ToolController())->favorite(Request::fromGlobals()));
$router->get('/tools/stats', static fn(): Response => (new ToolController())->stats(Request::fromGlobals()));
$router->get('/api/tools', static fn(): Response => (new ToolController())->directory(Request::fromGlobals()));
$router->post('/api/tools/execute', static fn(): Response => (new ToolController())->execute(Request::fromGlobals()));
$router->get('/analytics/export.json', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'application/json')->body((new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportJson());
});
$router->get('/analytics/export.csv', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'text/csv; charset=utf-8')->body((new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportCsv());
});
$router->get('/addons/sample-seo-audit-pro/status', static fn(): Response => (new Response())->json(['addon' => 'sample-seo-audit-pro', 'status' => 'active']));
