<?php

declare(strict_types=1);

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Theme\AccessibilityManager;
use AAF\Theme\ThemeManager;
use App\Controllers\Blog\BlogController;
use App\Services\AdManagerService;
use App\Services\SitemapGenerator;

$router->get('/assets/app.css', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'text/css')->body((string) @file_get_contents($basePath . '/public/assets/app.css'));
});
$router->get('/assets/app.js', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'application/javascript')->body((string) @file_get_contents($basePath . '/public/assets/app.js'));
});

$router->get('/', static function (Request $request) use ($config, $security): Response {
    return (new Response())->json(['name' => $config->get('app.name'), 'status' => 'ok', 'csrf_token' => $security->csrfToken()]);
});
$router->get('/login', static function () use ($basePath, $security): Response {
    $security->csrfToken();
    ob_start();
    include $basePath . '/themes/aaf-default/templates/login.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->get('/register', static function () use ($basePath, $security): Response {
    $security->csrfToken();
    ob_start();
    include $basePath . '/themes/aaf-default/templates/register.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->get('/password/reset', static function () use ($security): Response {
    $token = htmlspecialchars($security->csrfToken(), ENT_QUOTES, 'UTF-8');
    $html = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Password reset</title><main><h1>Reset password</h1><form method="post" action="/password/reset"><input type="hidden" name="_csrf" value="' . $token . '"><label>Email <input name="email" type="email" required></label><button>Request reset</button></form></main></html>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($html);
});
$router->post('/password/reset', static fn(Request $request): Response => (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body('<!doctype html><html><meta charset="utf-8"><title>Reset requested</title><main><h1>Reset requested</h1><p>If an account exists for that email, reset instructions will be sent.</p></main></html>'));
$router->get('/dashboard', static function () use ($basePath): Response {
    if ((int) ($_SESSION['aaf_user_id'] ?? 0) < 1) {
        return (new Response())->status(401)->header('Location', '/login')->body('Authentication required');
    }
    ob_start();
    include $basePath . '/themes/aaf-default/templates/user-dashboard.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
foreach (['seo', 'text', 'image', 'developer', 'calculator', 'marketing'] as $categorySlug) {
    $router->get('/category/' . $categorySlug, static function () use ($basePath, $categorySlug): Response {
        ob_start();
        $title = ucwords($categorySlug) . ' Tools';
        include $basePath . '/themes/aaf-default/templates/category.php';
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    });
}
$router->get('/tools', static function () use ($basePath): Response {
    ob_start();
    $title = 'Tools';
    include $basePath . '/themes/aaf-default/templates/home.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
foreach ([
    'meta-tag-generator','keyword-density','robots-txt-generator','sitemap-builder','slug-generator','serp-preview','redirect-generator','canonical-url-generator',
    'word-counter','case-converter','lorem-ipsum','text-reverser','remove-duplicates','whitespace-cleaner','markdown-preview',
    'image-resizer','image-cropper','image-compressor','format-converter','watermark-tool','base64-image',
    'json-formatter','regex-tester','hash-generator','uuid-generator','timestamp-converter','url-encoder',
    'percentage-calculator','loan-calculator','bmi-calculator','age-calculator','unit-converter'
] as $toolSlug) {
    $router->get('/tools/' . $toolSlug, static function () use ($basePath, $toolSlug): Response {
        ob_start();
        $title = ucwords(str_replace('-', ' ', $toolSlug));
        include $basePath . '/themes/aaf-default/templates/tool.php';
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    });
}
foreach (['privacy', 'terms', 'contact'] as $page) {
    $router->get('/' . $page, static function () use ($page): Response {
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . ucfirst($page) . '</title><main><h1>' . ucfirst($page) . '</h1><p>This page is maintained by the site operator.</p><p><a href="/">Home</a></p></main></html>');
    });
}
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
