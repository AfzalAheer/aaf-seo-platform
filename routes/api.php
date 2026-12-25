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
    if (!$security->validateCsrf((string) $request->input('_csrf', ''))) return (new Response())->json(['error' => 'Invalid CSRF token'], 419);
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) return (new Response())->json(['error' => 'PDO MySQL is unavailable in this runtime'], 503);
    $email = strtolower(trim((string) $request->input('email', '')));
    $password = (string) $request->input('password', '');
    if ($email === '' || $password === '') return (new Response())->json(['error' => 'Email and password are required'], 422);
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $stmt = $pdo->prepare('SELECT id,password_hash,status,two_factor_enabled FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || !password_verify($password, (string) $user['password_hash']) || ($user['status'] ?? '') !== 'active') return (new Response())->json(['error' => 'Invalid credentials'], 401);
        $existingUserId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($existingUserId > 0) $container->get(\AAF\Security\SessionManager::class)->revokeCurrent($existingUserId, session_id());
        unset($_SESSION['aaf_user_id']);
        session_regenerate_id(true);
        if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
            $_SESSION['aaf_pending_login_user_id'] = (int) $user['id'];
            $_SESSION['aaf_pending_login_at'] = time();
            $_SESSION['aaf_pending_2fa_attempts'] = 0;
            return (new Response())->json(['status' => 'two_factor_required'], 202);
        }
        $_SESSION['aaf_user_id'] = (int) $user['id'];
        $container->get(\AAF\Security\SessionManager::class)->track((int) $user['id'], session_id(), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255));
        return (new Response())->json(['status' => 'authenticated']);
    } catch (\Throwable) {
        return (new Response())->json(['error' => 'Authentication temporarily unavailable'], 503);
    }
});
$router->post('/auth/register', static function (Request $request) use ($container, $security): Response {
    $token = (string) $request->input('_csrf', '');
    if (!$security->validateCsrf($token)) return (new Response())->json(['error' => 'Invalid CSRF token'], 419);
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
        session_regenerate_id(true);
        $_SESSION['aaf_user_id'] = (int) $pdo->lastInsertId();
        $container->get(\AAF\Security\SessionManager::class)->track((int) $_SESSION['aaf_user_id'], session_id(), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255));
        return (new Response())->json(['status' => 'registered']);
    } catch (\Throwable $e) {
        return (new Response())->json(['error' => 'Registration temporarily unavailable'], 409);
    }
});
$router->post('/auth/logout', static function () use ($container): Response {
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId > 0) $container->get(\AAF\Security\SessionManager::class)->revokeCurrent($userId, session_id());
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$params['path'] ?: '/','domain'=>$params['domain'],'secure'=>(bool)$params['secure'],'httponly'=>(bool)$params['httponly'],'samesite'=>$params['samesite'] ?? 'Lax']);
    }
    session_destroy();
    return (new Response())->json(['status' => 'logged_out']);
});
$router->get('/auth/2fa/setup', static function () use ($container): Response {
    if ((int) ($_SESSION['aaf_user_id'] ?? 0) < 1) return (new Response())->json(['error' => 'Unauthenticated'], 401);
    $secret = $container->get(\AAF\Security\TwoFactorManager::class)->generateSecret();
    $_SESSION['aaf_pending_2fa_secret'] = $secret;
    return (new Response())->json(['secret' => $secret]);
});
$router->post('/auth/2fa/verify', static function (Request $request) use ($container, $security): Response {
    if (!$security->validateCsrf((string) $request->input('_csrf', ''))) return (new Response())->json(['error' => 'Invalid CSRF token'], 419);
    $userId = (int) ($_SESSION['aaf_pending_login_user_id'] ?? 0);
    $startedAt = (int) ($_SESSION['aaf_pending_login_at'] ?? 0);
    if ($userId < 1 || $startedAt < time() - 300) {
        unset($_SESSION['aaf_pending_login_user_id'], $_SESSION['aaf_pending_login_at'], $_SESSION['aaf_pending_2fa_attempts']);
        return (new Response())->json(['error' => 'Login challenge expired; sign in again'], 401);
    }
    if ((int) ($_SESSION['aaf_pending_2fa_attempts'] ?? 0) >= 5) {
        unset($_SESSION['aaf_pending_login_user_id'], $_SESSION['aaf_pending_login_at'], $_SESSION['aaf_pending_2fa_attempts']);
        return (new Response())->json(['error' => 'Too many verification attempts; sign in again'], 429);
    }
    $pdo = null;
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT two_factor_secret,two_factor_recovery_codes,status FROM users WHERE id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || ($user['status'] ?? '') !== 'active') {
            $pdo->commit();
            return (new Response())->json(['error' => 'Invalid verification code'], 401);
        }
        $code = strtoupper(trim((string) $request->input('code', '')));
        $valid = $container->get(\AAF\Security\TwoFactorManager::class)->verify((string) ($user['two_factor_secret'] ?? ''), $code);
        $hashes = json_decode((string) ($user['two_factor_recovery_codes'] ?? '[]'), true);
        if (!$valid && is_array($hashes)) {
            foreach ($hashes as $i => $hash) {
                if (is_string($hash) && password_verify($code, $hash)) {
                    $valid = true;
                    unset($hashes[$i]);
                    $pdo->prepare('UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?')->execute([json_encode(array_values($hashes), JSON_THROW_ON_ERROR), $userId]);
                    break;
                }
            }
        }
        if (!$valid) {
            $pdo->commit();
            $_SESSION['aaf_pending_2fa_attempts'] = (int) ($_SESSION['aaf_pending_2fa_attempts'] ?? 0) + 1;
            if ($_SESSION['aaf_pending_2fa_attempts'] >= 5) unset($_SESSION['aaf_pending_login_user_id'], $_SESSION['aaf_pending_login_at'], $_SESSION['aaf_pending_2fa_attempts']);
            return (new Response())->json(['error' => 'Invalid verification code'], 401);
        }
        session_regenerate_id(true);
        $container->get(\AAF\Security\SessionManager::class)->track($userId, session_id(), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255));
        $pdo->commit();
        $_SESSION['aaf_user_id'] = $userId;
        unset($_SESSION['aaf_pending_login_user_id'], $_SESSION['aaf_pending_login_at'], $_SESSION['aaf_pending_2fa_attempts']);
        return (new Response())->json(['status' => 'authenticated']);
    } catch (\Throwable) {
        if ($pdo instanceof \PDO && $pdo->inTransaction()) $pdo->rollBack();
        unset($_SESSION['aaf_user_id']);
        return (new Response())->json(['error' => 'Verification temporarily unavailable'], 503);
    }
});
$router->get('/auth/sessions', static function () use ($container): Response {
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId < 1) return (new Response())->json(['error' => 'Unauthenticated'], 401);
    return (new Response())->json(['sessions' => $container->get(\AAF\Security\SessionManager::class)->activeSessions($userId)]);
});
$router->get('/account/profile', static function () use ($container): Response {
    $controller = new UserAccountController($container->get(\AAF\Database\Connection::class), $container->get(\AAF\Security\SessionManager::class), $container->get(\AAF\Security\TwoFactorManager::class));
    return $controller->profile(Request::fromGlobals());
});
$router->get('/account/sessions', static function () use ($container): Response {
    $controller = new UserAccountController($container->get(\AAF\Database\Connection::class), $container->get(\AAF\Security\SessionManager::class), $container->get(\AAF\Security\TwoFactorManager::class));
    return $controller->sessions(Request::fromGlobals());
});
$router->post('/account/sessions/revoke', static function (Request $request) use ($container): Response {
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId < 1) return (new Response())->json(['error' => 'Unauthenticated'], 401);
    $id = (int) $request->input('session_id', 0);
    if ($id < 1) return (new Response())->json(['error' => 'Invalid session'], 422);
    $container->get(\AAF\Security\SessionManager::class)->revoke($userId, $id);
    return (new Response())->json(['status' => 'revoked']);
});
$router->post('/account/2fa/confirm', static function (Request $request) use ($container): Response {
    $controller = new UserAccountController($container->get(\AAF\Database\Connection::class), $container->get(\AAF\Security\SessionManager::class), $container->get(\AAF\Security\TwoFactorManager::class));
    return $controller->confirmTwoFactor($request);
});
$router->get('/tools', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->directory(Request::fromGlobals()));
$router->post('/tools/execute', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->execute(Request::fromGlobals()));
$router->post('/tools/favorite', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->favorite(Request::fromGlobals()));
$router->get('/tools/stats', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->stats(Request::fromGlobals()));
$router->get('/api/tools', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->directory(Request::fromGlobals()));
$router->post('/api/tools/execute', static fn(): Response => (new ToolController($container->get(\AAF\Database\Connection::class)->getPdo()))->execute(Request::fromGlobals()));
// Keep analytics exports protected at the route boundary as well as in the
// global admin middleware. This prevents accidental exposure if middleware
// registration/order changes in a future front-controller refactor.
$authorizeAnalyticsExport = static function () use ($container): ?Response {
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId < 1) {
        return (new Response())->json(['error' => 'Unauthenticated'], 401);
    }

    try {
        $pdo = $container->get(\\AAF\\Database\\Connection::class)->getPdo();
        $statement = $pdo->prepare('SELECT role_id, status FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $user = $statement->fetch(\\PDO::FETCH_ASSOC);
        if (!is_array($user) || ($user['status'] ?? '') !== 'active' || (int) ($user['role_id'] ?? 0) < 1) {
            return (new Response())->json(['error' => 'Forbidden'], 403);
        }
        $rbac = new \\AAF\\Security\\RbacManager($pdo);
        if (!$rbac->hasPermission((int) $user['role_id'], 'analytics.view')) {
            return (new Response())->json(['error' => 'Forbidden'], 403);
        }
    } catch (\\Throwable) {
        return (new Response())->json(['error' => 'Authorization service unavailable'], 503);
    }

    return null;
};

$router->get('/analytics/export.json', static function () use ($basePath, $authorizeAnalyticsExport): Response {
    $denied = $authorizeAnalyticsExport();
    if ($denied instanceof Response) return $denied;
    return (new Response())->header('Content-Type', 'application/json')->body((new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportJson());
});
$router->get('/analytics/export.csv', static function () use ($basePath, $authorizeAnalyticsExport): Response {
    $denied = $authorizeAnalyticsExport();
    if ($denied instanceof Response) return $denied;
    return (new Response())->header('Content-Type', 'text/csv; charset=utf-8')->body((new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportCsv());
});
$router->get('/addons/sample-seo-audit-pro/status', static fn(): Response => (new Response())->json(['addon' => 'sample-seo-audit-pro', 'status' => 'active']));