<?php

declare(strict_types=1);

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Theme\AccessibilityManager;
use AAF\Theme\ThemeManager;
use App\Controllers\Blog\BlogController;
use App\Services\AdManagerService;
use App\Services\SitemapGenerator;

$router->get('/', static function (Request $request) use ($config, $security): Response {
    return (new Response())->json(['name' => $config->get('app.name'), 'status' => 'ok', 'csrf_token' => $security->csrfToken()]);
});
$router->get('/health', static function (): Response {
    $pdoMysql = in_array('mysql', PDO::getAvailableDrivers(), true);
    $mysqlClient = trim((string) shell_exec('command -v mysql 2>/dev/null')) !== '';
    $mariadbClient = trim((string) shell_exec('command -v mariadb 2>/dev/null')) !== '';
    $databaseAvailable = $pdoMysql && ($mysqlClient || $mariadbClient);
    return (new Response())->json(['status' => $databaseAvailable ? 'ok' : 'degraded', 'php' => PHP_VERSION, 'php_supported' => version_compare(PHP_VERSION, '8.2.0', '>='), 'database' => ['pdo_mysql' => $pdoMysql, 'mysql_client' => $mysqlClient, 'mariadb_client' => $mariadbClient, 'available' => $databaseAvailable], 'argon2id' => defined('PASSWORD_ARGON2ID')]);
});
$router->get('/themes', static function () use ($basePath): Response {
    return (new Response())->json(['themes' => (new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups'))->available()]);
});
foreach (['aaf-default', 'aaf-pro-grid'] as $themeSlug) {
    $router->get('/themes/' . $themeSlug . '/assets/theme.css', static function () use ($basePath, $themeSlug): Response {
        return (new Response())->header('Content-Type', 'text/css')->body((string) @file_get_contents($basePath . '/themes/' . $themeSlug . '/assets/theme.css'));
    });
    $router->get('/themes/' . $themeSlug . '/assets/theme.js', static function () use ($basePath, $themeSlug): Response {
        return (new Response())->header('Content-Type', 'application/javascript')->body((string) @file_get_contents($basePath . '/themes/' . $themeSlug . '/assets/theme.js'));
    });
}
$router->get('/theme-preview', static function (Request $request) use ($basePath): Response {
    $slug = (string) $request->query('slug', 'aaf-default');
    $theme = (new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups'))->find($slug);
    if ($theme === null) return (new Response())->json(['error' => 'Theme not found'], 404);
    $a11y = new AccessibilityManager();
    ob_start();
    $title = $theme['name'] ?? $slug;
    $a11yToolbar = $a11y->toolbar();
    include $basePath . '/themes/' . $slug . '/templates/home.php';
    $html = (string) ob_get_clean();
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html . '<script>' . $a11y->script() . '</script>');
});
$router->get('/install', static function () use ($basePath): Response {
    ob_start(); include $basePath . '/install/index.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->post('/install', static function () use ($basePath): Response {
    ob_start(); include $basePath . '/install/index.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->get('/robots.txt', static function () use ($basePath): Response {
    $file = $basePath . '/storage/robots.txt';
    return (new Response())->header('Content-Type', 'text/plain; charset=utf-8')->body(is_file($file) ? (string) file_get_contents($file) : "User-agent: *\nAllow: /\n");
});
$router->post('/robots.txt', static function (Request $request) use ($basePath): Response {
    $body = (string) $request->input('content', '');
    if (strlen($body) > 100000) return (new Response())->json(['error' => 'robots.txt exceeds allowed length'], 422);
    file_put_contents($basePath . '/storage/robots.txt', $body);
    return (new Response())->json(['status' => 'saved']);
});
$router->get('/ads.txt', static function () use ($basePath): Response {
    $file = $basePath . '/storage/ads.txt';
    return (new Response())->header('Content-Type', 'text/plain; charset=utf-8')->body(is_file($file) ? (string) file_get_contents($file) : '');
});
$router->post('/ads.txt', static function (Request $request) use ($basePath): Response {
    $body = (string) $request->input('content', '');
    if (strlen($body) > 100000) return (new Response())->json(['error' => 'ads.txt exceeds allowed length'], 422);
    file_put_contents($basePath . '/storage/ads.txt', $body);
    return (new Response())->json(['status' => 'saved']);
});
$router->get('/sitemap.xml', static function (): Response {
    $base = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
    return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')->body((new SitemapGenerator())->urls([$base . '/', $base . '/tools', $base . '/sitemap.xml']));
});
$router->get('/sitemap-index.xml', static function (): Response {
    $base = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
    return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')->body((new SitemapGenerator())->index([$base . '/sitemap.xml']));
});
$router->get('/blog', static fn(): Response => (new BlogController())->index(Request::fromGlobals()));
$router->get('/blog-post', static fn(): Response => (new BlogController())->post(Request::fromGlobals()));
$router->get('/blog-related', static fn(): Response => (new BlogController())->related(Request::fromGlobals()));
$router->post('/blog/save', static fn(): Response => (new BlogController())->save(Request::fromGlobals()));
$router->get('/ads/zones', static function (): Response {
    $zones = array_map(static fn(string $zone): array => ['zone' => $zone, 'provider' => null, 'html' => null], (new AdManagerService())->zones());
    return (new Response())->json(['zones' => $zones, 'anti_adblock' => ['enabled' => false, 'message' => 'Please disable your ad blocker to support this site.'], 'gdpr_consent' => ['required' => true, 'categories' => ['essential', 'analytics', 'advertising']]]);
});
