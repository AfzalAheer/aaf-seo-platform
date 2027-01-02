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
            // Authenticated account traffic is not public visitor activity.
            'authenticated_user' => (int) ($_SESSION['aaf_user_id'] ?? 0) > 0,
            'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'ip_address' => (static function (): string {
                $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
                if (filter_var(getenv('TRUST_CLOUDFLARE_COUNTRY') ?: 'false', FILTER_VALIDATE_BOOLEAN)) {
                    $forwarded = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
                    if (filter_var($forwarded, FILTER_VALIDATE_IP)) return $forwarded;
                }
                return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '';
            })(),
            'browser_name' => (static function (string $ua): string {
                if (preg_match('/Edg\\/([0-9.]+)/i', $ua, $m)) return 'Edge ' . $m[1];
                if (preg_match('/OPR\\/([0-9.]+)/i', $ua, $m)) return 'Opera ' . $m[1];
                if (preg_match('/Firefox\\/([0-9.]+)/i', $ua, $m)) return 'Firefox ' . $m[1];
                if (preg_match('/Chrome\\/([0-9.]+)/i', $ua, $m)) return 'Chrome ' . $m[1];
                if (preg_match('/Version\\/([0-9.]+).*Safari/i', $ua, $m)) return 'Safari ' . $m[1];
                return 'Other / Unknown';
            })((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
            'platform_name' => (static function (string $ua): string {
                if (preg_match('/Android/i', $ua)) return 'Android';
                if (preg_match('/iPhone|iPad|iPod/i', $ua)) return 'iOS';
                if (preg_match('/Windows/i', $ua)) return 'Windows';
                if (preg_match('/Mac OS X|Macintosh/i', $ua)) return 'macOS';
                if (preg_match('/Linux/i', $ua)) return 'Linux';
                return 'Other / Unknown';
            })((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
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

$pipeline->use(static function (Request $request, callable $next) use ($basePath, $container): Response {
    // Operational locks affect public traffic only. Administrators retain access
    // to the control panel so they can diagnose and reverse the lock.
    $path = $request->path();
    $isAdminRoute = $path === '/admin' || str_starts_with($path, '/admin/');
    $isAdminLoginEndpoint = $path === '/auth/admin-login';
    $isHealthEndpoint = $path === '/api/health';
    $isStaticAsset = str_starts_with($path, '/assets/') || str_starts_with($path, '/themes/');
    if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) === true
        || $isAdminRoute
        || $isAdminLoginEndpoint
        || $isHealthEndpoint
        || $isStaticAsset) {
        return $next($request);
    }

    $maintenancePath = $basePath . '/storage/maintenance.lock';
    if (!is_file($maintenancePath)) {
        return $next($request);
    }
    $maintenance = true;

    // Only an active administrator session with dashboard permission bypasses maintenance.
    $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
    if ($userId > 0) {
        try {
            $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
            $userQuery = $pdo->prepare('SELECT role_id, status FROM users WHERE id = ? LIMIT 1');
            $userQuery->execute([$userId]);
            $user = $userQuery->fetch(\PDO::FETCH_ASSOC);
            $roleId = is_array($user) && ($user['status'] ?? '') === 'active'
                ? (int) ($user['role_id'] ?? 0)
                : 0;
            $sessionActive = $roleId > 0
                && $container->get(\AAF\Security\SessionManager::class)->isActive($userId, session_id());
            $isAdministrator = $sessionActive
                && (new \AAF\Security\RbacManager($pdo))->hasPermission($roleId, 'dashboard.view');
            if ($isAdministrator) {
                $GLOBALS['AAF_MAINTENANCE_MODE_ADMIN_NOTICE'] = true;
                return $next($request);
            }
        } catch (Throwable $exception) {
            error_log('[AAF maintenance admin bypass] ' . $exception->getMessage());
        }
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
    $body = '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#071b16">
<title>We’ll Be Back Shortly</title>
<style>
:root{color-scheme:dark;--bg:#071b16;--panel:#0d2921;--line:rgba(167,243,208,.13);--green:#34d399;--muted:#a7c4b8}
*{box-sizing:border-box}
html{min-height:100%;background:var(--bg)}
body{min-height:100vh;margin:0;display:grid;place-items:center;padding:28px 18px;color:#f0fdf4;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:radial-gradient(ellipse at 50% 0%,rgba(16,185,129,.17),transparent 48%),linear-gradient(145deg,#071b16 0%,#0a211a 55%,#071711 100%)}
.maintenance{position:relative;width:min(100%,680px);overflow:hidden;padding:clamp(30px,7vw,64px);text-align:center;border:1px solid var(--line);border-radius:28px;background:linear-gradient(145deg,rgba(16,48,38,.96),rgba(9,34,27,.98));box-shadow:0 28px 90px rgba(0,0,0,.32),inset 0 1px rgba(255,255,255,.035)}
.maintenance:before{content:"";position:absolute;width:280px;height:280px;left:50%;top:-225px;transform:translateX(-50%);border-radius:50%;background:rgba(52,211,153,.18);filter:blur(45px);pointer-events:none}
.brand{position:relative;display:inline-flex;align-items:center;gap:10px;margin-bottom:42px;color:#d1fae5;font-size:13px;font-weight:750;letter-spacing:.16em;text-transform:uppercase}
.brand-mark{display:grid;width:30px;height:30px;place-items:center;border:1px solid rgba(52,211,153,.35);border-radius:10px;color:var(--green);background:rgba(16,185,129,.12)}
.symbol{position:relative;display:grid;width:86px;height:86px;place-items:center;margin:0 auto 28px;border:1px solid rgba(52,211,153,.25);border-radius:27px;color:var(--green);background:linear-gradient(145deg,rgba(52,211,153,.16),rgba(16,185,129,.04));box-shadow:0 12px 40px rgba(16,185,129,.08)}
.eyebrow{margin:0 0 13px;color:var(--green);font-size:11px;font-weight:800;letter-spacing:.2em;text-transform:uppercase}
h1{max-width:540px;margin:0 auto;color:#f0fdf4;font-size:clamp(32px,6vw,48px);font-weight:760;letter-spacing:-.045em;line-height:1.08}
.message{max-width:470px;margin:19px auto 0;color:var(--muted);font-size:clamp(15px,2.5vw,17px);line-height:1.8;overflow-wrap:anywhere}
.rule{width:54px;height:3px;margin:32px auto 22px;border-radius:10px;background:linear-gradient(90deg,#059669,#6ee7b7)}
.note{margin:0;color:#78998b;font-size:12px;letter-spacing:.025em}
@media(max-width:480px){body{padding:16px}.maintenance{padding:32px 22px;border-radius:22px}.brand{margin-bottom:34px}.symbol{width:76px;height:76px;border-radius:24px}}
@media(prefers-reduced-motion:no-preference){.maintenance{animation:arrive .45s ease-out both}@keyframes arrive{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}}
</style>
</head>
<body>
<main class="maintenance" aria-labelledby="maintenance-title">
<div class="brand"><span class="brand-mark" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M5 17 12 4l7 13H5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 17h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span><span>SeoXTools</span></div>
<div class="symbol" aria-hidden="true"><svg width="42" height="42" viewBox="0 0 48 48" fill="none"><path d="M24 7v5M24 36v5M7 24h5M36 24h5M12 12l3.5 3.5M32.5 32.5 36 36M36 12l-3.5 3.5M15.5 32.5 12 36" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><circle cx="24" cy="24" r="9" stroke="currentColor" stroke-width="2.4"/><path d="M24 19v5l3 2" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
<p class="eyebrow">A little maintenance</p>
<h1 id="maintenance-title">We’ll Be Back Shortly</h1>
<p class="message">' . nl2br($safeMessage, false) . '</p>
<div class="rule" aria-hidden="true"></div>
<p class="note">We’re making improvements to serve you better.</p>
</main>
</body>
</html>';

    return (new Response())
        ->status(503)
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
        ->header('Content-Type', 'text/html; charset=utf-8')
        ->header('Retry-After', '3600')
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
