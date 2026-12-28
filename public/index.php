<?php

declare(strict_types=1);

use AAF\Http\MiddlewarePipeline;
use AAF\Addons\AddonProviderLoader;
use AAF\Events\HookManager;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Http\Router;
use AAF\Security\SecurityManager;
use AAF\Support\ConfigManager;
use AAF\Helpers\AfzalAheerTrackHelper;
use App\Services\RedirectManager;

$basePath = dirname(__DIR__);

// The installer lives outside the public document root. Route its explicit URL
// before bootstrapping the buyer application (which requires an installed DB).
$requestedPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if ($requestedPath === '/install' || $requestedPath === '/install/') {
    require $basePath . '/install/index.php';
    exit;
}

// A new installation remains private until both post-install route checks pass.
// Existing deployments without this marker retain their established .env behavior.
$installationStatusPath = $basePath . '/.installation_status';
if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) !== true
    && is_file($installationStatusPath)
    && trim((string) @file_get_contents($installationStatusPath)) !== 'complete') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        header('Location: /install', true, 302);
        exit;
    }
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Installation verification pending', 'installer' => '/install']);
    exit;
}

// Never expose the public tools frontend before the installer has completed.
if (!is_file($basePath . '/.env')) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        header('Location: /install', true, 302);
        exit;
    }
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Installation required', 'installer' => '/install']);
    exit;
}

require $basePath . '/vendor/autoload.php';
require_once $basePath . '/core/helpers/afzalaheer_track_helper.php';
require $basePath . '/bootstrap/app.php';

$boot = bootAAF($basePath);
/** @var \AAF\Container\Container $container */
$container = $boot['container'];
/** @var ConfigManager $config */
$config = $boot['config'];
/** @var Request $request */
$request = Request::fromGlobals();
/** @var SecurityManager $security */
$security = $container->get(SecurityManager::class);
/** @var Router $router */
$router = $container->get(Router::class);
/** @var MiddlewarePipeline $pipeline */
$pipeline = $container->get(MiddlewarePipeline::class);
$pipeline->use(new \App\Services\SiteUrlMiddleware(
    $container->get(\AAF\Database\Connection::class)->getPdo(),
    (string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')),
    (string) $config->get('app.env', 'local')
));
try {
    $GLOBALS['AAF_SITE_SETTINGS'] = \App\Services\SiteSettingsRepository::read(
        $container->get(\AAF\Database\Connection::class)->getPdo()
    );
} catch (Throwable $exception) {
    $GLOBALS['AAF_SITE_SETTINGS'] = [];
    error_log('[AAF site settings bootstrap] ' . $exception->getMessage());
}
$addonLoadReport = (new AddonProviderLoader(
    $basePath . '/addons',
    $container,
    \AAF\Addons\TrustedKeyring::fromEnvironment()
))->loadActive();
$container->get(HookManager::class)->doAction('aaf.booted', $container);

$security->configureSecureSession($request);
if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) !== true) {
    $security->applyHttpHeaders($request);
}
$security->csrfToken();

require $basePath . '/routes/api.php';
require $basePath . '/routes/web.php';
require $basePath . '/routes/admin.php';

try {
    AfzalAheerTrackHelper::record(
        $container->get(\AAF\Database\Connection::class)->getPdo(),
        (string) (getenv('APP_KEY') ?: ''),
        $request->path(),
        [
            'method' => $request->method(),
            'session_id' => session_id(),
            'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'trusted_cloudflare_country' => filter_var(getenv('TRUST_CLOUDFLARE_COUNTRY') ?: 'false', FILTER_VALIDATE_BOOLEAN),
            'country_code' => (string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''),
            'referrer' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
        ],
        $basePath . '/storage/analytics/events.json'
    );
} catch (Throwable $exception) {
    // Tracking must never interrupt page delivery.
    error_log('[AAF tracking] ' . $exception->getMessage());
}
$redirect = null;
try {
    $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    $redirectQuery = $pdo->prepare(
        'SELECT id, target_url, status_code FROM redirects WHERE source_path = ? AND is_active = 1 LIMIT 1'
    );
    $redirectQuery->execute([$request->path()]);
    $redirectRow = $redirectQuery->fetch(PDO::FETCH_ASSOC);
    if (is_array($redirectRow)) {
        $target = trim((string) $redirectRow['target_url']);
        $status = (int) $redirectRow['status_code'];
        // Public redirects are intentionally restricted to same-site paths.
        if (str_starts_with($target, '/') && !str_starts_with($target, '//')
            && !str_contains($target, "\\") && !preg_match('/[\r\n]/', $target)
            && in_array($status, [301, 302, 307, 308], true)) {
            $pdo->prepare('UPDATE redirects SET hits = hits + 1 WHERE id = ?')->execute([(int) $redirectRow['id']]);
            $redirect = ['target' => $target, 'status' => $status];
        }
    }
} catch (Throwable $exception) {
    // Older installations may not yet have applied the database redirect migration.
    error_log('[AAF redirect lookup] ' . $exception->getMessage());
}
if ($redirect === null) {
    $redirectManager = new RedirectManager($basePath . '/storage/cache/redirects.json');
    $redirect = $redirectManager->find($request->path());
}
if ($redirect !== null) {
    if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) === true) {
        // Preserve the real homepage redirect status for the verifier without
        // terminating the installer request that is dispatching both routes.
        $GLOBALS['AAF_INSTALL_BOOT_VERIFY_INITIAL_REDIRECT'] = $redirect;
    } else {
        (new Response())->status((int) $redirect['status'])->header('Location', (string) $redirect['target'])->send();
        exit;
    }
}

$pipeline->use(static function (Request $request, callable $next) use ($container): Response {
    // Keep administrator access available so an accidental deny rule can be reversed.
    if (str_starts_with($request->path(), '/admin')) {
        return $next($request);
    }
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $denied = (new \AAF\Security\IpDenylist())->isDenied(
            $pdo,
            (string) (getenv('APP_KEY') ?: ''),
            $ip
        );
        if ($denied) {
            return (new Response())
                ->status(403)
                ->header('Cache-Control', 'no-store')
                ->header('Content-Type', 'text/plain; charset=utf-8')
                ->body('Access to this service is restricted.');
        }
    } catch (Throwable $exception) {
        // A missing optional table on an older deployment must not lock out all visitors.
        error_log('[AAF IP access rules] ' . $exception->getMessage());
    }
    return $next($request);
});

$pipeline->use(static function (Request $request, callable $next) use ($basePath): Response {
    // Operational locks affect public traffic only. Administrators retain access
    // to the control panel so they can diagnose and reverse the lock.
    $path = $request->path();
    $isAdminLoginEndpoint = in_array($path, ['/auth/admin-login'], true);
    if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) === true
        || str_starts_with($path, '/admin')
        || $isAdminLoginEndpoint) {
        return $next($request);
    }

    $maintenancePath = $basePath . '/storage/maintenance.lock';
    $maintenance = is_file($maintenancePath);
    if (!$maintenance) {
        return $next($request);
    }

    $message = 'We expect to be back within the hour. Sorry for the inconvenience.';
    if ($maintenance) {
        $state = json_decode((string) @file_get_contents($maintenancePath), true);
        if (is_array($state) && isset($state['message']) && is_string($state['message'])) {
            $candidate = trim($state['message']);
            if ($candidate !== '') {
                $message = $candidate;
            }
        }
    }
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $body = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Maintenance Mode</title></head><body><main style="max-width:640px;margin:12vh auto;padding:32px;font:16px/1.6 system-ui,sans-serif"><h1>We will be back shortly</h1><p>' . nl2br($safeMessage, false) . '</p></main></body></html>';

    return (new Response())
        ->status(503)
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
        ->header('Content-Type', 'text/html; charset=utf-8')
        ->header('Retry-After', '300')
        ->body($body);
});

$pipeline->use(new \AAF\Security\CsrfMiddleware($security));
$pipeline->use(static function (Request $request, callable $next) use ($container): Response {
    $path = $request->path();
    $adminOnlyWrite = $request->method() === 'POST'
        && in_array($path, ['/blog/save', '/robots.txt', '/ads.txt'], true);
    $adminOnlyRead = in_array($path, ['/analytics/export.json', '/analytics/export.csv'], true);
    $isAdminLoginPage = $request->method() === 'GET' && $path === '/admin/login';
    $requiresAdmin = !$isAdminLoginPage && (str_starts_with($path, '/admin') || $adminOnlyWrite || $adminOnlyRead);
    if (!$requiresAdmin) {
        return $next($request);
    }

    $permission = \AAF\Security\AdminPermissionMap::resolve($request->method(), $path);
    if ($permission === null) {
        // Fail closed when a new administrative route has not been assigned
        // an explicit permission in AdminPermissionMap.
        return (new Response())->json(['error' => 'Administrative permission is not configured'], 403);
    }

    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId < 1) {
        if ($request->method() === 'GET' && ($path === '/admin' || str_starts_with($path, '/admin/'))) {
            return (new Response())->status(302)->header('Location', '/admin/login')->body('');
        }
        return (new Response())->json(['error' => 'Unauthenticated'], 401);
    }

    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $statement = $pdo->prepare('SELECT role_id, status FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || ($user['status'] ?? '') !== 'active' || (int) ($user['role_id'] ?? 0) < 1) {
            return (new Response())->json(['error' => 'Forbidden'], 403);
        }

        $rbac = new \AAF\Security\RbacManager($pdo);
        if (!$rbac->hasPermission((int) $user['role_id'], $permission)) {
            return (new Response())->json(['error' => 'Forbidden'], 403);
        }
    } catch (\Throwable) {
        return (new Response())->json(['error' => 'Authorization service unavailable'], 503);
    }

    return $next($request);
});

$pipeline->use(static function (Request $request, callable $next) use ($container): Response {
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId < 1) return $next($request);
    try {
        $sessions = $container->get(\AAF\Security\SessionManager::class);
        if (!$sessions->isActive($userId, session_id())) {
            unset($_SESSION['aaf_user_id']);
            return (new Response())->json(['error' => 'Session expired or revoked; sign in again'], 401);
        }
        $sessions->touch(session_id());
    } catch (\Throwable) {
        return (new Response())->json(['error' => 'Session service unavailable'], 503);
    }
    return $next($request);
});

$pipeline->use(static function (Request $request, callable $next) use ($config, $basePath): Response {
    $licenseConfig = (array) $config->get('license', []);
    $path = $request->path();
    // Keep the public tool directory indexable and browsable without a license;
    // enforce entitlement on individual tool pages and every execution endpoint.
    $protectedToolPath = $path === '/api/tools' || $path === '/tools/execute' || $path === '/api/tools/execute' || preg_match('~^/tools/[a-z0-9-]+$~', $path) === 1;
    if (!(bool) ($licenseConfig['enforce'] ?? false) || !$protectedToolPath) {
        return $next($request);
    }

    $appUrl = (string) $config->get('app.url', '');
    $domain = strtolower((string) (parse_url($appUrl, PHP_URL_HOST) ?: ''));
    $installationId = (string) (getenv('APP_INSTALLATION_ID') ?: '');
    $licenseStatePath = $basePath . '/storage/license-entitlement.json';
    $licenseStateExists = is_file($licenseStatePath);
    $licenseState = $licenseStateExists ? json_decode((string) @file_get_contents($licenseStatePath), true) : null;
    $token = is_array($licenseState) ? (string) ($licenseState['token'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_TOKEN') ?: ''));
    $signature = is_array($licenseState) ? (string) ($licenseState['signature'] ?? '') : ($licenseStateExists ? '' : (string) (getenv('APP_LICENSE_SIGNATURE') ?: ''));
    $publicKey = (string) ($licenseConfig['public_key'] ?? '');

    if (!\App\Services\LicenseClient::validateStoredToken($token, $signature, $publicKey, $installationId, $domain)) {
        if ($request->method() === 'GET') {
            $html = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AAF License Required</title><body style="font:16px/1.6 system-ui;max-width:620px;margin:12vh auto;padding:24px;color:#123"><h1>AAF license verification required</h1><p>This installation does not currently have a valid signed product entitlement. SEO tools are unavailable until the license is restored.</p><p><a href="/admin/license">Open license and updates</a></p></body></html>';
            return (new Response())->status(402)->header('Content-Type', 'text/html; charset=utf-8')->body($html);
        }
        return (new Response())->status(402)->json([
            'error' => 'A valid AAF license is required to execute tools.',
            'code' => 'license_required',
            'license_url' => '/admin/license',
        ]);
    }
    return $next($request);
});

if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) === true) {
    $verificationResults = [];
    $verificationPaths = $GLOBALS['AAF_INSTALL_BOOT_VERIFY_PATHS'] ?? ['/', '/admin/login'];
    $initialHomepageRedirect = $GLOBALS['AAF_INSTALL_BOOT_VERIFY_INITIAL_REDIRECT'] ?? null;
    foreach ($verificationPaths as $verificationPath) {
        $verificationPath = is_string($verificationPath) ? $verificationPath : '/';
        if ($verificationPath === '/' && is_array($initialHomepageRedirect)) {
            $verificationResults[$verificationPath] = [
                'status' => (int) ($initialHomepageRedirect['status'] ?? 302),
                'body' => '',
            ];
            continue;
        }
        $probeServer = $_SERVER;
        $probeServer['REQUEST_METHOD'] = 'GET';
        $probeServer['REQUEST_URI'] = $verificationPath;
        $probeServer['SCRIPT_NAME'] = (string) ($GLOBALS['AAF_INSTALL_BOOT_VERIFY_SCRIPT_NAME'] ?? '/index.php');
        $probeServer['REMOTE_ADDR'] = '127.0.0.1';
        $probeRequest = new Request($probeServer, [], [], [], []);
        try {
            $probeResponse = $pipeline->run(
                $probeRequest,
                static fn(Request $routeRequest): Response => $router->dispatch($routeRequest)
            );
            $verificationResults[$verificationPath] = [
                'status' => $probeResponse->statusCode(),
                'body' => $probeResponse->bodyContent(),
            ];
        } catch (Throwable $exception) {
            error_log('[AAF post-install route check] ' . $verificationPath . ': ' . $exception::class . ': ' . $exception->getMessage());
            $verificationResults[$verificationPath] = ['status' => 500, 'body' => ''];
        }
    }
    $GLOBALS['AAF_INSTALL_BOOT_VERIFY_RESULTS'] = $verificationResults;
    unset($GLOBALS['AAF_INSTALL_BOOT_VERIFY_INITIAL_REDIRECT']);
    restore_exception_handler();
    return;
}

$response = $pipeline->run($request, static fn(Request $request): Response => $router->dispatch($request));
$response->send();
