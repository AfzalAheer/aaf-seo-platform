<?php

declare(strict_types=1);

use AAF\Http\MiddlewarePipeline;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Http\Router;
use AAF\Security\SecurityManager;
use AAF\Support\ConfigManager;
use App\Controllers\Auth\UserAccountController;
use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\ToolsController as AdminToolsController;
use App\Controllers\Admin\UsersController;
use App\Controllers\Admin\RolesController;
use App\Controllers\Admin\CategoriesController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SmtpController;
use App\Controllers\Admin\CacheController;
use App\Controllers\Admin\LogsController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\BackupController;
use App\Controllers\Tools\ToolController;
use AAF\Theme\ThemeManager;
use AAF\Theme\AccessibilityManager;
use App\Services\SitemapGenerator;
use App\Services\RedirectManager;
use App\Services\AnalyticsService;
use App\Controllers\Blog\BlogController;
use App\Services\AdManagerService;
use AAF\Diagnostics\HealthMonitor;
use AAF\Diagnostics\SecurityAuditor;
use AAF\Diagnostics\FileIntegrityMonitor;
use App\Services\UpdateManager;
use AAF\Addons\AddonManager;
use AAF\Addons\ManifestValidator;
use AAF\Addons\SnapshotRollback;
use AAF\Addons\LicenseClient;

$basePath = dirname(__DIR__);

require $basePath . '/vendor/autoload.php';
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

$security->configureSecureSession($request);
$security->applyHttpHeaders($request);

if (str_starts_with($request->path(), '/install') && is_file($basePath . '/storage/install.lock')) {
    (new Response())->status(403)->json(['error' => 'Installation is locked'])->send();
    exit;
}

$router->get('/', static function (Request $request) use ($config, $security): Response {
    return (new Response())->json([
        'name' => $config->get('app.name'),
        'status' => 'ok',
        'csrf_token' => $security->csrfToken(),
    ]);
});

$router->get('/health', static function (): Response {
    $pdoMysql = in_array('mysql', PDO::getAvailableDrivers(), true);
    $mysqlClient = trim((string) shell_exec('command -v mysql 2>/dev/null')) !== '';
    $mariadbClient = trim((string) shell_exec('command -v mariadb 2>/dev/null')) !== '';
    $databaseAvailable = $pdoMysql && ($mysqlClient || $mariadbClient);

    return (new Response())->json([
        'status' => $databaseAvailable ? 'ok' : 'degraded',
        'php' => PHP_VERSION,
        'php_supported' => version_compare(PHP_VERSION, '8.2.0', '>='),
        'database' => [
            'pdo_mysql' => $pdoMysql,
            'mysql_client' => $mysqlClient,
            'mariadb_client' => $mariadbClient,
            'available' => $databaseAvailable,
        ],
        'argon2id' => defined('PASSWORD_ARGON2ID'),
    ]);
});

$router->get('/account/profile', static function () use ($container): Response {
    $controller = new UserAccountController(
        $container->get(\AAF\Database\Connection::class),
        $container->get(\AAF\Security\SessionManager::class),
        $container->get(\AAF\Security\TwoFactorManager::class)
    );
    return $controller->profile(Request::fromGlobals());
});

$router->get('/account/sessions', static function () use ($container): Response {
    $controller = new UserAccountController(
        $container->get(\AAF\Database\Connection::class),
        $container->get(\AAF\Security\SessionManager::class),
        $container->get(\AAF\Security\TwoFactorManager::class)
    );
    return $controller->sessions(Request::fromGlobals());
});

$router->get('/auth/status', static function (): Response {
    $pdoMysql = in_array('mysql', PDO::getAvailableDrivers(), true);
    return (new Response())->json([
        'authenticated' => isset($_SESSION['aaf_user_id']),
        'database_ready' => $pdoMysql,
        'password_hasher' => defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'unavailable',
    ], $pdoMysql ? 200 : 503);
});

$router->post('/auth/login', static function (Request $request): Response {
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        return (new Response())->json(['error' => 'PDO MySQL is unavailable in this runtime'], 503);
    }
    $email = trim((string) $request->input('email', ''));
    $password = (string) $request->input('password', '');
    if ($email === '' || $password === '') {
        return (new Response())->json(['error' => 'Email and password are required'], 422);
    }
    return (new Response())->json(['status' => 'database authentication endpoint ready']);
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

$router->get('/admin', static fn(): Response => (new AdminController())->dashboard(Request::fromGlobals()));
$router->get('/admin/tools', static fn(): Response => (new AdminToolsController())->index(Request::fromGlobals()));
$router->get('/admin/users', static fn(): Response => (new UsersController())->index(Request::fromGlobals()));
$router->get('/admin/roles', static fn(): Response => (new RolesController())->index(Request::fromGlobals()));
$router->get('/admin/categories', static fn(): Response => (new CategoriesController())->index(Request::fromGlobals()));
$router->get('/admin/settings', static fn(): Response => (new SettingsController())->index(Request::fromGlobals()));
$router->get('/admin/smtp', static fn(): Response => (new SmtpController())->index(Request::fromGlobals()));
$router->post('/admin/cache/clear', static fn(): Response => (new CacheController())->clear(Request::fromGlobals()));
$router->get('/admin/logs', static fn(): Response => (new LogsController())->index(Request::fromGlobals()));
$router->get('/admin/audit', static fn(): Response => (new AuditController())->index(Request::fromGlobals()));
$router->post('/admin/backup/create', static fn(): Response => (new BackupController())->create(Request::fromGlobals()));
$router->post('/admin/backup/restore', static fn(): Response => (new BackupController())->restore(Request::fromGlobals()));
$router->get('/themes', static function () use ($basePath): Response {
    $manager = new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups');
    return (new Response())->json(['themes' => $manager->available()]);
});
$router->get('/themes/aaf-default/assets/theme.css', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'text/css')->body((string) file_get_contents($basePath . '/themes/aaf-default/assets/theme.css'));
});
$router->get('/themes/aaf-default/assets/theme.js', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'application/javascript')->body((string) file_get_contents($basePath . '/themes/aaf-default/assets/theme.js'));
});
$router->get('/themes/aaf-pro-grid/assets/theme.css', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'text/css')->body((string) file_get_contents($basePath . '/themes/aaf-pro-grid/assets/theme.css'));
});
$router->get('/themes/aaf-pro-grid/assets/theme.js', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'application/javascript')->body((string) file_get_contents($basePath . '/themes/aaf-pro-grid/assets/theme.js'));
});
$router->get('/theme-preview', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->query('slug', 'aaf-default');
    $manager = new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups');
    $theme = $manager->find($slug);
    if ($theme === null) {
        return (new Response())->json(['error' => 'Theme not found'], 404);
    }
    $a11y = new AccessibilityManager();
    ob_start();
    $title = $theme['name'] ?? $slug;
    $a11yToolbar = $a11y->toolbar();
    include $basePath . '/themes/' . $slug . '/templates/home.php';
    $html = (string) ob_get_clean();
    $html .= '<script>' . $a11y->script() . '</script>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html);
});
$router->get('/tools', static fn(): Response => (new ToolController())->directory(Request::fromGlobals()));
$router->post('/tools/execute', static fn(): Response => (new ToolController())->execute(Request::fromGlobals()));
$router->post('/tools/favorite', static fn(): Response => (new ToolController())->favorite(Request::fromGlobals()));
$router->get('/tools/stats', static fn(): Response => (new ToolController())->stats(Request::fromGlobals()));

$router->get('/install', static function () use ($basePath): Response {
    ob_start();
    include $basePath . '/install/index.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->post('/install', static function () use ($basePath): Response {
    ob_start();
    include $basePath . '/install/index.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});

$router->get('/robots.txt', static function () use ($basePath): Response {
    $file = $basePath . '/storage/robots.txt';
    $body = is_file($file) ? (string) file_get_contents($file) : "User-agent: *\nAllow: /\n";
    return (new Response())->header('Content-Type', 'text/plain; charset=utf-8')->body($body);
});
$router->post('/robots.txt', static function (Request $request) use ($basePath): Response {
    $body = (string) $request->input('content', '');
    if (strlen($body) > 100000) {
        return (new Response())->json(['error' => 'robots.txt exceeds allowed length'], 422);
    }
    file_put_contents($basePath . '/storage/robots.txt', $body);
    return (new Response())->json(['status' => 'saved']);
});
$router->get('/ads.txt', static function () use ($basePath): Response {
    $file = $basePath . '/storage/ads.txt';
    return (new Response())->header('Content-Type', 'text/plain; charset=utf-8')->body(is_file($file) ? (string) file_get_contents($file) : '');
});
$router->post('/ads.txt', static function (Request $request) use ($basePath): Response {
    $body = (string) $request->input('content', '');
    if (strlen($body) > 100000) {
        return (new Response())->json(['error' => 'ads.txt exceeds allowed length'], 422);
    }
    file_put_contents($basePath . '/storage/ads.txt', $body);
    return (new Response())->json(['status' => 'saved']);
});
$router->get('/sitemap.xml', static function () use ($basePath): Response {
    $base = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
    $xml = (new SitemapGenerator())->urls([$base . '/', $base . '/tools', $base . '/sitemap.xml']);
    return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')->body($xml);
});
$router->get('/sitemap-index.xml', static function () use ($basePath): Response {
    $base = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
    $xml = (new SitemapGenerator())->index([$base . '/sitemap.xml']);
    return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')->body($xml);
});
$router->get('/blog', static fn(): Response => (new BlogController())->index(Request::fromGlobals()));
$router->get('/blog-post', static fn(): Response => (new BlogController())->post(Request::fromGlobals()));
$router->get('/blog-related', static fn(): Response => (new BlogController())->related(Request::fromGlobals()));
$router->post('/blog/save', static fn(): Response => (new BlogController())->save(Request::fromGlobals()));
$router->get('/ads/zones', static function (): Response {
    $zones = array_map(static fn(string $zone): array => ['zone' => $zone, 'provider' => null, 'html' => null], (new AdManagerService())->zones());
    return (new Response())->json([
        'zones' => $zones,
        'anti_adblock' => ['enabled' => false, 'message' => 'Please disable your ad blocker to support this site.'],
        'gdpr_consent' => ['required' => true, 'categories' => ['essential', 'analytics', 'advertising']],
    ]);
});

$router->get('/admin/addons', static function () use ($basePath): Response {
    $manager = new AddonManager(
        $basePath . '/addons',
        new ManifestValidator(),
        new SnapshotRollback($basePath . '/storage/addons/snapshots')
    );
    $html = '<!doctype html><html lang="en"><meta charset="utf-8"><title>AddonsAF</title>'
        . '<style>body{font-family:system-ui;margin:2rem}fieldset{max-width:44rem;margin-bottom:1rem}table{border-collapse:collapse;width:100%}td,th{border:1px solid #bbb;padding:.5rem;text-align:left}</style>'
        . '<h1>AddonsAF</h1><fieldset><legend>Upload add-on ZIP</legend><form method="post" enctype="multipart/form-data" action="/admin/addons/install"><input name="addon" type="file" accept=".zip" required><button>Inspect & install</button></form></fieldset>'
        . '<fieldset><legend>Activate license</legend><form method="post" action="/admin/addons/license"><label>Slug <input name="slug" required></label> <label>License key <input name="license_key" type="password" required></label> <label>Endpoint <input name="endpoint" type="url" required></label><button>Activate</button></form></fieldset>'
        . '<table><thead><tr><th>Name</th><th>Slug</th><th>Version</th><th>Actions</th></tr></thead><tbody>';
    foreach ($manager->available() as $addon) {
        $slug = htmlspecialchars((string) $addon['slug']);
        $html .= '<tr><td>' . htmlspecialchars((string) $addon['name']) . '</td><td>' . $slug . '</td><td>' . htmlspecialchars((string) $addon['version']) . '</td>'
            . '<td><a href="/admin/addons/inspect?slug=' . rawurlencode($slug) . '">Inspect</a>'
            . ' | <form style="display:inline" method="post" action="/admin/addons/activate"><input type="hidden" name="slug" value="' . $slug . '"><button>Activate</button></form>'
            . ' | <form style="display:inline" method="post" action="/admin/addons/deactivate"><input type="hidden" name="slug" value="' . $slug . '"><button>Deactivate</button></form>'
            . ' | <form style="display:inline" method="post" enctype="multipart/form-data" action="/admin/addons/update"><input type="hidden" name="slug" value="' . $slug . '"><input type="file" name="addon" accept=".zip" required><button>Update</button></form>'
            . ' | <form style="display:inline" method="post" action="/admin/addons/uninstall"><input type="hidden" name="slug" value="' . $slug . '"><button>Uninstall</button></form></td></tr>';
    }
    $snapshots = glob(rtrim($basePath, '/') . '/storage/addons/snapshots/*', GLOB_ONLYDIR) ?: [];
    $html .= '</tbody></table><fieldset><legend>Rollback</legend><form method="post" action="/admin/addons/rollback"><label>Slug <input name="slug" required></label><label>Snapshot <select name="snapshot" required>';
    foreach ($snapshots as $snapshot) {
        $html .= '<option value="' . htmlspecialchars($snapshot) . '">' . htmlspecialchars(basename($snapshot)) . '</option>';
    }
    $html .= '</select></label><button>Rollback</button></form></fieldset>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html . '</html>');
});
$router->get('/admin/diagnostics', static function () use ($basePath): Response {
    $health = (new HealthMonitor())->report();
    $audit = (new SecurityAuditor())->audit($basePath);
    $integrity = new FileIntegrityMonitor();
    $manifest = $basePath . '/storage/integrity.json';
    $integrityState = is_file($manifest) ? $integrity->verify($basePath, $manifest) : ['manifest_missing' => true];
    return (new Response())->json(['health' => $health, 'security_audit' => $audit, 'integrity' => $integrityState, 'maintenance' => is_file($basePath . '/storage/maintenance.lock'), 'recovery' => is_file($basePath . '/storage/recovery.lock')]);
});
$router->post('/admin/maintenance', static function (Request $request) use ($basePath): Response {
    $enabled = filter_var($request->input('enabled', false), FILTER_VALIDATE_BOOLEAN);
    $file = $basePath . '/storage/maintenance.lock';
    $enabled ? file_put_contents($file, gmdate(DATE_ATOM)) : (is_file($file) ? unlink($file) : null);
    return (new Response())->json(['maintenance' => $enabled]);
});
$router->post('/admin/recovery', static function (Request $request) use ($basePath): Response {
    $enabled = filter_var($request->input('enabled', false), FILTER_VALIDATE_BOOLEAN);
    $file = $basePath . '/storage/recovery.lock';
    $enabled ? file_put_contents($file, gmdate(DATE_ATOM)) : (is_file($file) ? unlink($file) : null);
    return (new Response())->json(['recovery' => $enabled]);
});
$router->post('/admin/integrity/build', static function () use ($basePath): Response {
    $files = (new FileIntegrityMonitor())->build($basePath, $basePath . '/storage/integrity.json');
    return (new Response())->json(['files' => count($files)]);
});
$router->get('/admin/updates', static function () use ($basePath): Response {
    $manifest = $basePath . '/storage/updates/latest.json';
    $latest = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
    $html = '<!doctype html><html lang="en"><meta charset="utf-8"><title>AAF Updates</title><h1>AAF Update Manager</h1>';
    $html .= '<p>Current: 1.0.0</p>';
    if (is_array($latest)) {
        $html .= '<h2>' . htmlspecialchars((string) ($latest['version'] ?? 'Unknown')) . '</h2><pre>' . htmlspecialchars((string) ($latest['changelog'] ?? 'No changelog')) . '</pre>';
    } else {
        $html .= '<p>No update manifest available.</p>';
    }
    $html .= '<form method="post" action="/admin/updates/run"><button>Pre-update snapshot & migrate</button></form>'
        . '<form method="post" action="/admin/updates/rollback"><label>Snapshot <input name="snapshot" required></label><button>Rollback</button></form></html>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html);
});
$router->post('/admin/updates/run', static function () use ($basePath): Response {
    $manager = new UpdateManager($basePath, $basePath . '/storage/updates/snapshots');
    $snapshot = $manager->snapshot('1.0.0');
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        return (new Response())->json(['status' => 'snapshot_created', 'snapshot' => $snapshot, 'migration' => 'blocked: PDO MySQL unavailable'], 503);
    }
    return (new Response())->json(['status' => 'snapshot_created', 'snapshot' => $snapshot, 'migration' => 'ready']);
});
$router->post('/admin/updates/rollback', static function (Request $request) use ($basePath): Response {
    $snapshot = (string) $request->input('snapshot', '');
    if ($snapshot === '') {
        return (new Response())->json(['error' => 'Snapshot is required'], 422);
    }
    try {
        (new UpdateManager($basePath, $basePath . '/storage/updates/snapshots'))->rollback($snapshot);
        return (new Response())->json(['status' => 'rolled_back']);
    } catch (\Throwable $exception) {
        return (new Response())->json(['error' => $exception->getMessage()], 422);
    }
});
$router->get('/admin/addons/inspect', static function (Request $request) use ($basePath): Response {
    $manager = new AddonManager($basePath . '/addons', new ManifestValidator(), new SnapshotRollback($basePath . '/storage/addons/snapshots'));
    $slug = (string) $request->query('slug', '');
    foreach ($manager->available() as $manifest) {
        if (($manifest['slug'] ?? '') === $slug) {
            return (new Response())->json(['manifest' => $manifest, 'permissions' => $manifest['permissions'] ?? []]);
        }
    }
    return (new Response())->json(['error' => 'Addon not found'], 404);
});
$router->post('/admin/addons/install', static function (Request $request) use ($basePath): Response {
    $upload = $_FILES['addon'] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
        return (new Response())->json(['error' => 'Valid addon ZIP upload required'], 422);
    }
    $manager = new AddonManager($basePath . '/addons', new ManifestValidator(), new SnapshotRollback($basePath . '/storage/addons/snapshots'));
    try {
        $result = $manager->install((string) $upload['tmp_name']);
        return (new Response())->json($result);
    } catch (\Throwable $exception) {
        return (new Response())->json(['error' => $exception->getMessage()], 422);
    }
});
$router->post('/admin/addons/license', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    $key = (string) $request->input('license_key', '');
    $endpoint = (string) $request->input('endpoint', '');
    if ($slug === '' || $key === '' || $endpoint === '') {
        return (new Response())->json(['error' => 'slug, license_key, and endpoint are required'], 422);
    }
    try {
        $client = new LicenseClient($basePath . '/storage/addons/cache');
        return (new Response())->json($client->activate($slug, $key, $endpoint));
    } catch (\Throwable $exception) {
        return (new Response())->json(['error' => $exception->getMessage()], 422);
    }
});
$router->post('/admin/addons/activate', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    if (!preg_match('/^[a-z0-9-]+$/', $slug) || !is_dir($basePath . '/addons/' . $slug)) {
        return (new Response())->json(['error' => 'Addon not found'], 404);
    }
    file_put_contents($basePath . '/addons/' . $slug . '/.active', '1');
    return (new Response())->json(['slug' => $slug, 'status' => 'active']);
});
$router->post('/admin/addons/deactivate', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    $marker = $basePath . '/addons/' . $slug . '/.active';
    if (is_file($marker)) {
        unlink($marker);
    }
    return (new Response())->json(['slug' => $slug, 'status' => 'inactive']);
});
$router->post('/admin/addons/update', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    $upload = $_FILES['addon'] ?? null;
    if (!preg_match('/^[a-z0-9-]+$/', $slug) || !is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
        return (new Response())->json(['error' => 'Valid addon update ZIP required'], 422);
    }
    $manager = new AddonManager($basePath . '/addons', new ManifestValidator(), new SnapshotRollback($basePath . '/storage/addons/snapshots'));
    try {
        $result = $manager->install((string) $upload['tmp_name']);
        if (($result['manifest']['slug'] ?? '') !== $slug) {
            throw new RuntimeException('Addon slug does not match existing addon.');
        }
        return (new Response())->json(['status' => 'updated'] + $result);
    } catch (\Throwable $exception) {
        return (new Response())->json(['error' => $exception->getMessage()], 422);
    }
});
$router->post('/admin/addons/uninstall', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    $directory = $basePath . '/addons/' . $slug;
    if (!preg_match('/^[a-z0-9-]+$/', $slug) || !is_dir($directory)) {
        return (new Response())->json(['error' => 'Addon not found'], 404);
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) {
        $item->isDir() ? rmdir((string) $item->getPathname()) : unlink((string) $item->getPathname());
    }
    rmdir($directory);
    return (new Response())->json(['slug' => $slug, 'status' => 'uninstalled']);
});
$router->post('/admin/addons/rollback', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->input('slug', '');
    $snapshot = (string) $request->input('snapshot', '');
    if (!preg_match('/^[a-z0-9-]+$/', $slug) || $snapshot === '') {
        return (new Response())->json(['error' => 'Slug and snapshot are required'], 422);
    }
    try {
        (new SnapshotRollback($basePath . '/storage/addons/snapshots'))->rollback($snapshot, $basePath . '/addons/' . $slug);
        return (new Response())->json(['slug' => $slug, 'status' => 'rolled_back']);
    } catch (\Throwable $exception) {
        return (new Response())->json(['error' => $exception->getMessage()], 422);
    }
});
$router->get('/addons/sample-seo-audit-pro/status', static function (): Response {
    return (new Response())->json(['addon' => 'sample-seo-audit-pro', 'status' => 'active']);
});
$router->get('/analytics/export.json', static function () use ($basePath): Response {
    $json = (new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportJson();
    return (new Response())->header('Content-Type', 'application/json')->body($json);
});
$router->get('/analytics/export.csv', static function () use ($basePath): Response {
    $csv = (new AnalyticsService($basePath . '/storage/analytics/events.json'))->exportCsv();
    return (new Response())->header('Content-Type', 'text/csv; charset=utf-8')->body($csv);
});

(new AnalyticsService($basePath . '/storage/analytics/events.json'))->record($request->path());
$redirectManager = new RedirectManager($basePath . '/storage/cache/redirects.json');
$redirect = $redirectManager->find($request->path());
if ($redirect !== null) {
    (new Response())->status((int) $redirect['status'])->header('Location', (string) $redirect['target'])->send();
    exit;
}
$response = $pipeline->run($request, static fn(Request $request): Response => $router->dispatch($request));
$response->send();
