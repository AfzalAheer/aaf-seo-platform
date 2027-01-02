<?php

declare(strict_types=1);

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Theme\AccessibilityManager;
use AAF\Theme\ThemeManager;
use App\Controllers\Blog\BlogController;
use App\Controllers\Auth\AuthController;
use App\Controllers\Auth\UserAccountController;
use App\Controllers\SearchController;
use App\Controllers\CommentController;
use App\Services\AdManagerService;
use App\Services\SitemapGenerator;

$resolveThemeTemplate = static function (string $template) use ($basePath): string {
    $defaultTemplate = $basePath . '/themes/aaf-default/templates/' . $template;
    if (!preg_match('/^[a-z0-9-]+\\.php$/', $template)) return $defaultTemplate;
    $activeFile = $basePath . '/storage/active-theme';
    $slug = is_file($activeFile) ? trim((string) file_get_contents($activeFile)) : 'aaf-default';
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) return $defaultTemplate;
    $manager = new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups');
    if ($manager->find($slug) === null) return $defaultTemplate;
    $themesRoot = realpath($basePath . '/themes');
    $themeRoot = realpath($basePath . '/themes/' . $slug);
    if ($themesRoot === false || $themeRoot === false
        || !str_starts_with($themeRoot, rtrim($themesRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) return $defaultTemplate;
    $candidate = $themeRoot . '/templates/' . $template;
    $resolved = realpath($candidate);
    if ($resolved === false || is_link($candidate) || !is_file($resolved)
        || !str_starts_with($resolved, rtrim($themeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) return $defaultTemplate;
    return $resolved;
};

$router->post('/analytics/ping', static function (Request $request) use ($container, $basePath): Response {
    if ((int) ($_SESSION['aaf_user_id'] ?? 0) > 0) return (new Response())->status(204)->body('');
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $remoteIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (filter_var(getenv('TRUST_CLOUDFLARE_COUNTRY') ?: 'false', FILTER_VALIDATE_BOOLEAN)) {
            $forwardedIp = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
            if (filter_var($forwardedIp, FILTER_VALIDATE_IP)) $remoteIp = $forwardedIp;
        }
        $browser = preg_match('/Edg\\/([0-9.]+)/i', $ua, $m) ? 'Edge ' . $m[1]
            : (preg_match('/OPR\\/([0-9.]+)/i', $ua, $m) ? 'Opera ' . $m[1]
            : (preg_match('/Firefox\\/([0-9.]+)/i', $ua, $m) ? 'Firefox ' . $m[1]
            : (preg_match('/Chrome\\/([0-9.]+)/i', $ua, $m) ? 'Chrome ' . $m[1]
            : (preg_match('/Version\\/([0-9.]+).*Safari/i', $ua, $m) ? 'Safari ' . $m[1] : 'Other / Unknown'))));
        $platform = preg_match('/Android/i', $ua) ? 'Android'
            : (preg_match('/iPhone|iPad|iPod/i', $ua) ? 'iOS'
            : (preg_match('/Windows/i', $ua) ? 'Windows'
            : (preg_match('/Mac OS X|Macintosh/i', $ua) ? 'macOS'
            : (preg_match('/Linux/i', $ua) ? 'Linux' : 'Other / Unknown'))));
        (new \App\Services\DatabaseAnalyticsService($pdo, (string) (getenv('APP_KEY') ?: '')))->heartbeat(
            (string) $request->query('path', '/'),
            [
                'session_id' => session_id(),
                'authenticated_user' => false,
                'user_agent' => $ua,
                'ip_address' => filter_var($remoteIp, FILTER_VALIDATE_IP) ? $remoteIp : '',
                'browser_name' => $browser,
                'platform_name' => $platform,
                'trusted_cloudflare_country' => filter_var(getenv('TRUST_CLOUDFLARE_COUNTRY') ?: 'false', FILTER_VALIDATE_BOOLEAN),
                'country_code' => (string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''),
            ]
        );
    } catch (\Throwable $exception) {
        error_log('[AAF analytics heartbeat] ' . $exception->getMessage());
    }
    return (new Response())->status(204)->header('Cache-Control', 'no-store')->body('');
});

$router->post('/comments/submit', static function (Request $request) use ($container, $basePath, $security): Response {
    $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    $limiter = new \AAF\Security\RateLimiter($basePath . '/storage/rate-limits');
    return (new CommentController($pdo, $security, $limiter))->submit($request);
});

$router->get('/themes/aaf-default/assets/images/author-muhammad-afzal.svg', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'image/svg+xml; charset=utf-8')->header('Cache-Control', 'public, max-age=86400')->body((string) file_get_contents($basePath . '/themes/aaf-default/assets/images/author-muhammad-afzal.svg'));
});
$router->get('/themes/aaf-pro-grid/assets/images/author-muhammad-afzal.svg', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'image/svg+xml; charset=utf-8')->header('Cache-Control', 'public, max-age=86400')->body((string) file_get_contents($basePath . '/themes/aaf-pro-grid/assets/images/author-muhammad-afzal.svg'));
});

$router->get('/assets/app.css', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'text/css')->body((string) @file_get_contents($basePath . '/public/assets/app.css'));
});
$router->get('/assets/app.js', static function () use ($basePath): Response {
    return (new Response())->header('Content-Type', 'application/javascript')->body((string) @file_get_contents($basePath . '/public/assets/app.js'));
});

$router->get('/api/locales', static function () use ($container): Response {
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $locales = $pdo->query('SELECT locale_code FROM locales WHERE is_active = 1 ORDER BY is_default DESC, locale_code ASC')->fetchAll(\PDO::FETCH_COLUMN);
        return (new Response())->header('Cache-Control', 'public, max-age=60')->json(['locales' => $locales]);
    } catch (\Throwable $exception) {
        error_log('[AAF public locales] ' . $exception->getMessage());
        return (new Response())->status(503)->json(['locales' => []]);
    }
});

$router->get('/api/locale', static function (Request $request) use ($container): Response {
    $locale = trim((string) $request->query('locale', 'en'));
    $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    $catalog = new \App\Services\LocalizationCatalog($pdo, $locale);
    return (new Response())->header('Cache-Control', 'public, max-age=60')->json([
        'locale' => $locale,
        'messages' => $catalog->all(),
    ]);
});

$router->get('/sitemap.xml.gz', static function () use ($basePath): Response {
    $file = $basePath . '/public/sitemap.xml.gz';
    if (is_link($file) || !is_file($file) || filesize($file) > 5242880) {
        return (new Response())->status(404)->header('Content-Type', 'text/plain; charset=utf-8')->body('Sitemap not found.');
    }
    return (new Response())->header('Content-Type', 'application/gzip')
        ->header('Content-Length', (string)filesize($file))
        ->header('Cache-Control', 'public, max-age=300')
        ->body((string)file_get_contents($file));
});
$router->get('/page/{slug}', static function (Request $request) use ($container, $basePath, $resolveThemeTemplate): Response {
    if (preg_match('~^/page/([a-z0-9]+(?:-[a-z0-9]+)*)$~D', $request->path(), $match) !== 1) {
        return (new Response())->status(404)->header('Content-Type', 'text/plain; charset=utf-8')->body('Page not found.');
    }
    $slug = $match[1];
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $statement = $pdo->prepare("SELECT * FROM pages WHERE slug=? AND status='published' AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP()) AND deleted_at IS NULL LIMIT 1");
        $statement->execute([$slug]);
        $page = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($page)) {
            $sourcePath = '/page/' . $slug;
            $redirect = $pdo->prepare('SELECT target_url,status_code FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
            $redirect->execute([$sourcePath]);
            $target = $redirect->fetch(\PDO::FETCH_ASSOC);
            if (is_array($target)) {
                $destination = trim((string)($target['target_url'] ?? ''));
                $safeTarget = str_starts_with($destination, '/') && !str_starts_with($destination, '//');
                $seen = [$sourcePath => true];
                $cursor = $destination;
                $loop = false;
                for ($depth = 0; $safeTarget && $depth < 12; $depth++) {
                    if (isset($seen[$cursor])) { $loop = true; break; }
                    $seen[$cursor] = true;
                    $nextRedirect = $pdo->prepare('SELECT target_url FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
                    $nextRedirect->execute([$cursor]);
                    $nextTarget = $nextRedirect->fetchColumn();
                    if (!is_string($nextTarget) || $nextTarget === '') break;
                    if (!str_starts_with($nextTarget, '/') || str_starts_with($nextTarget, '//')) { $safeTarget = false; break; }
                    $cursor = $nextTarget;
                }
                if ($safeTarget && !$loop && $destination !== $sourcePath) {
                    $status = in_array((int)$target['status_code'], [301,302], true) ? (int)$target['status_code'] : 301;
                    return (new Response())->header('Location', $destination)->status($status)->body('');
                }
            }
            return (new Response())->status(404)->header('Content-Type', 'text/html; charset=utf-8')->body('Page not found.');
        }
        $GLOBALS['AAF_PUBLIC_PDO'] = $pdo;
        $GLOBALS['AAF_SITE_SETTINGS'] = \App\Services\SiteSettingsRepository::read($pdo);
        require_once $resolveThemeTemplate('layout.php');
        $title = trim((string)($page['meta_title'] ?? '')) ?: (string)$page['title'];
        $excerpt = trim((string)($page['excerpt'] ?? ''));
        $description = trim((string)($page['meta_description'] ?? '')) ?: $excerpt;
        $canonical = trim((string)($page['canonical_url'] ?? ''));
        $meta = ['canonical_url'=>$canonical, 'noindex'=>(bool)($page['noindex'] ?? false)];
        $contentHtml = \App\Services\ToolContentSanitizer::sanitize((string)$page['content_html']);
        $content = '<article class="content-page container"><header class="content-page-header"><h1>'
            . htmlspecialchars((string)$page['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</h1>' . ($excerpt !== '' ? '<p class="content-page-excerpt">' . htmlspecialchars($excerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '')
            . '</header><div class="content-page-body">' . $contentHtml . '</div></article>';
        $schema = ['@context'=>'https://schema.org','@type'=>'WebPage','name'=>(string)$page['title'],'url'=>($canonical !== '' ? $canonical : aaf_base_url() . '/page/' . $slug)];
        $html = aaf_default_layout($title, $content, $description, $schema, $meta);
        unset($GLOBALS['AAF_PUBLIC_PDO'], $GLOBALS['AAF_SITE_SETTINGS']);
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->header('Cache-Control', 'public, max-age=60')->body($html);
    } catch (\Throwable $exception) {
        unset($GLOBALS['AAF_PUBLIC_PDO'], $GLOBALS['AAF_SITE_SETTINGS']);
        error_log('[AAF public page] ' . $exception->getMessage());
        return (new Response())->status(503)->header('Content-Type', 'text/plain; charset=utf-8')->body('This page is temporarily unavailable.');
    }
});

$router->get('/search', static function (Request $request) use ($container, $basePath): Response {
    $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    return (new SearchController($pdo, $basePath))->index($request);
});

$router->get('/', static function () use ($basePath, $security, $container, $resolveThemeTemplate): Response {
    $security->csrfToken();
    $pdo = null;
    $siteSettings = [
        'title' => '', 'description' => '', 'keywords' => '', 'site_name' => '',
        'email' => '', 'copyright' => '', 'google_analytics_id' => '',
        'force_https' => '0', 'force_www' => '0', 'social_links' => '{}',
    ];
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $siteSettings = \App\Services\SiteSettingsRepository::read($pdo);
    } catch (\Throwable $exception) {
        error_log('[AAF public site settings] ' . $exception->getMessage());
    }
    ob_start();
    $title = trim($siteSettings['title']) !== '' ? $siteSettings['title'] : 'Home';
    $GLOBALS['AAF_PUBLIC_PDO'] = $pdo;
    try {
        include $resolveThemeTemplate('home.php');
    } finally {
        unset($GLOBALS['AAF_PUBLIC_PDO']);
    }
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->get('/admin/login', static function () use ($basePath, $security): Response {
    $security->csrfToken();
    ob_start();
    include $basePath . '/themes/aaf-default/templates/admin-login.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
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

$router->get('/email/verify', static function (Request $request) use ($security, $basePath): Response {
    $token = (string) $request->query('token', '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return (new Response())->status(400)->header('Content-Type', 'text/html; charset=utf-8')->body('This verification link is invalid or expired.');
    }
    $safeToken = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $csrf = htmlspecialchars($security->csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    require_once $basePath . '/themes/aaf-default/templates/layout.php';
    $content = '<section class="auth-shell auth-shell-single"><div class="auth-card auth-card-primary">'
        . '<a class="auth-brand" href="/"><span class="brand-mark">A</span><span>AAF Platform</span></a>'
        . '<p class="eyebrow">Account security</p><h1>Verify your email</h1>'
        . '<p class="auth-intro">Confirm your email address to finish setting up your account.</p>'
        . '<form class="auth-form" method="post" action="/email/verify">'
        . '<input type="hidden" name="_csrf" value="' . $csrf . '"><input type="hidden" name="token" value="' . $safeToken . '">'
        . '<button type="submit">Verify email address</button></form>'
        . '<p class="auth-switch"><a href="/login">Back to sign in</a></p></div></section>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')
        ->header('Cache-Control', 'no-store, max-age=0')->header('Referrer-Policy', 'no-referrer')
        ->body(aaf_default_layout('Verify email', $content, 'Confirm your email address to secure your account.'));
});
$router->post('/email/verify', static fn(Request $request): Response => $container->get(AuthController::class)->verifyEmail($request));
$router->post('/auth/login', static fn(Request $request): Response => $container->get(AuthController::class)->login($request));
$router->post('/auth/admin-login', static fn(Request $request): Response => $container->get(AuthController::class)->login($request, true));
$router->post('/auth/register', static fn(Request $request): Response => $container->get(AuthController::class)->register($request));
$router->post('/auth/verification/resend', static fn(Request $request): Response => $container->get(AuthController::class)->resendVerification($request));
$router->post('/auth/logout', static fn(Request $request): Response => $container->get(AuthController::class)->logout($request));
$router->get('/password/reset', static function (Request $request) use ($security, $basePath): Response {
    $csrf = htmlspecialchars($security->csrfToken(), ENT_QUOTES, 'UTF-8');
    $token = htmlspecialchars((string) $request->query('token', ''), ENT_QUOTES, 'UTF-8');
    require_once $basePath . '/themes/aaf-default/templates/layout.php';
    if ($token !== '') {
        $form = '<p class="eyebrow">Account recovery</p><h1>Choose a new password</h1>'
            . '<p class="auth-intro">Use a new password of at least 12 characters.</p>'
            . '<form class="auth-form" method="post" action="/password/reset">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '"><input type="hidden" name="token" value="' . $token . '">'
            . '<label for="password">New password</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>'
            . '<label for="password-confirmation">Confirm new password</label><input id="password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>'
            . '<button type="submit">Update password</button></form>';
    } else {
        $form = '<p class="eyebrow">Account recovery</p><h1>Forgot your password?</h1>'
            . '<p class="auth-intro">Enter your account email. If it matches an active account, we will send a secure reset link.</p>'
            . '<form class="auth-form" method="post" action="/password/reset">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '">'
            . '<label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required>'
            . '<button type="submit">Send reset link</button></form>';
    }
    $content = '<section class="auth-shell auth-shell-single"><div class="auth-card auth-card-primary">'
        . '<a class="auth-brand" href="/"><span class="brand-mark">A</span><span>AAF Platform</span></a>'
        . $form . '<p class="auth-switch"><a href="/login">Back to sign in</a></p></div></section>';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')
        ->header('Cache-Control', 'no-store, max-age=0')
        ->body(aaf_default_layout('Password recovery', $content, 'Securely reset your AAF Platform account password.'));
});
$router->post('/password/reset', static function (Request $request) use ($security, $container, $basePath): Response {
    require_once $basePath . '/themes/aaf-default/templates/layout.php';
    $genericContent = '<section class="auth-shell auth-shell-single"><div class="auth-card auth-card-primary">'
        . '<p class="eyebrow">Account recovery</p><h1>Request processed</h1>'
        . '<p class="auth-intro">If the account exists, reset instructions will be sent. If a valid reset link was supplied, the password will be updated.</p>'
        . '<p class="auth-switch"><a href="/login">Return to sign in</a></p></div></section>';
    $generic = aaf_default_layout('Password recovery', $genericContent, 'Password recovery request status.');
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $token = trim((string) $request->input('token', ''));
        if ($token !== '') {
            $password = (string) $request->input('password', '');
            $confirmation = (string) $request->input('password_confirmation', '');
            if (strlen($password) < 12 || !hash_equals($password, $confirmation)) return (new Response())->status(422)->header('Content-Type', 'text/html; charset=utf-8')->body('Passwords must match and contain at least 12 characters.');
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() LIMIT 1 FOR UPDATE');
                $stmt->execute([hash('sha256', $token)]);
                $userId = (int) $stmt->fetchColumn();
                if ($userId > 0) {
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$security->hashPassword($password), $userId]);
                    $consume = $pdo->prepare('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ? AND used_at IS NULL');
                    $consume->execute([hash('sha256', $token)]);
                    if ($consume->rowCount() !== 1) throw new RuntimeException('Password reset token was already consumed');
                    $pdo->prepare('UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND revoked_at IS NULL')->execute([$userId]);
                    $pdo->prepare('UPDATE api_tokens SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND revoked_at IS NULL')->execute([$userId]);
                }
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($generic);
        }
        $email = strtolower(trim((string) $request->input('email', '')));
        $clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (!$container->get(\AAF\Security\RateLimiter::class)->allow('password-reset-request:' . $clientIp, (new \AAF\Security\SecurityPolicy())->getInt($pdo, 'password_reset_per_hour'), 3600)) {
            return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($generic);
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $userId = (int) $stmt->fetchColumn();
            if ($userId > 0) {
                $recent = $pdo->prepare('SELECT 1 FROM password_reset_tokens WHERE user_id = ? AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE) LIMIT 1');
                $recent->execute([$userId]);
                if (!$recent->fetchColumn()) {
                    $baseUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
                    if (strtolower((string) (getenv('APP_ENV') ?: '')) === 'production' && !str_starts_with(strtolower($baseUrl), 'https://')) {
                        throw new RuntimeException('APP_URL must use HTTPS in production.');
                    }
                    $rawToken = bin2hex(random_bytes(32));
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([$userId]);
                    $pdo->prepare('INSERT INTO password_reset_tokens (user_id,token_hash,expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 60 MINUTE))')->execute([$userId, hash('sha256', $rawToken)]);
                    $url = $baseUrl.'/password/reset?token='.rawurlencode($rawToken);
                    if (!(new \AAF\Support\SmtpMailer())->sendPasswordReset($pdo, $email, $url)) {
                        $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([$userId]);
                    }
                }
            }
        }
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body($generic);
    } catch (\Throwable) {
        return (new Response())->status(503)->header('Content-Type', 'text/html; charset=utf-8')->body('Password reset is temporarily unavailable.');
    }
});
$router->get('/dashboard', static function () use ($basePath, $security): Response {
    if ((int) ($_SESSION['aaf_user_id'] ?? 0) < 1) {
        return (new Response())->status(401)->header('Location', '/login')->body('Authentication required');
    }
    $security->csrfToken();
    ob_start();
    include $basePath . '/themes/aaf-default/templates/user-dashboard.php';
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});

$router->get('/account/profile', static fn(Request $request): Response => $container->get(UserAccountController::class)->profile($request));
$router->post('/account/profile', static fn(Request $request): Response => $container->get(UserAccountController::class)->updateProfile($request));
$router->post('/account/avatar', static fn(Request $request): Response => $container->get(UserAccountController::class)->uploadAvatar($request));
$router->get('/account/sessions', static fn(Request $request): Response => $container->get(UserAccountController::class)->sessions($request));
$router->post('/account/sessions/revoke', static fn(Request $request): Response => $container->get(UserAccountController::class)->revokeSession($request));
$router->post('/account/2fa/begin', static fn(Request $request): Response => $container->get(UserAccountController::class)->beginTwoFactor($request));
$router->post('/account/2fa/confirm', static fn(Request $request): Response => $container->get(UserAccountController::class)->confirmTwoFactor($request));
$router->post('/account/2fa/disable', static fn(Request $request): Response => $container->get(UserAccountController::class)->disableTwoFactor($request));
$router->post('/account/2fa/recovery-codes/regenerate', static fn(Request $request): Response => $container->get(UserAccountController::class)->regenerateRecoveryCodes($request));
foreach (['seo', 'text', 'image', 'developer', 'calculator', 'marketing'] as $categorySlug) {
    $router->get('/category/' . $categorySlug, static function () use ($basePath, $categorySlug, $resolveThemeTemplate): Response {
        ob_start();
        $title = ucwords($categorySlug) . ' Tools';
        include $resolveThemeTemplate('category.php');
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    });
}
$router->get('/tools', static function () use ($basePath, $resolveThemeTemplate, $container): Response {
    $pdo = null;
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    } catch (\Throwable $exception) {
        error_log('[AAF public tools homepage] ' . $exception->getMessage());
    }
    ob_start();
    $title = 'Tools';
    $GLOBALS['AAF_PUBLIC_PDO'] = $pdo;
    try {
        include $resolveThemeTemplate('home.php');
    } finally {
        unset($GLOBALS['AAF_PUBLIC_PDO']);
    }
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$router->get('/tools/{slug}', static function (Request $request) use ($basePath, $container, $security, $resolveThemeTemplate): Response {
    $slug = trim((string) basename($request->path()));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        return (new Response())->status(404)->header('Content-Type', 'text/html; charset=utf-8')->body('Tool not found');
    }
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $statement = $pdo->prepare(
            'SELECT t.*, c.name AS category_name
             FROM tools t INNER JOIN tool_categories c ON c.id = t.category_id
             WHERE t.slug = ? AND t.is_active = 1 AND t.maintenance_mode = 0 AND c.is_active = 1
             LIMIT 1'
        );
        $statement->execute([$slug]);
        $toolRecord = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($toolRecord)) {
            return (new Response())->status(404)->header('Content-Type', 'text/html; charset=utf-8')->body('Tool not found');
        }
        $registered = null;
        foreach (\App\Tools\ToolRegistry::all() as $candidate) {
            if (get_class($candidate) === (string) $toolRecord['class_name']) {
                $registered = $candidate;
                break;
            }
        }
        if (!$registered) {
            return (new Response())->status(503)->header('Content-Type', 'text/html; charset=utf-8')->body('This tool is not available in the current release.');
        }
        $navigationStatement = $pdo->query(
            'SELECT slug, name FROM tools WHERE is_active = 1 AND maintenance_mode = 0 ORDER BY sort_order ASC, name ASC'
        );
        $toolNavigation = $navigationStatement->fetchAll(PDO::FETCH_ASSOC);
        $navigationIndex = null;
        foreach ($toolNavigation as $index => $navigationTool) {
            if ((string) ($navigationTool['slug'] ?? '') === $slug) {
                $navigationIndex = $index;
                break;
            }
        }
        $previousTool = $navigationIndex !== null && $navigationIndex > 0 ? $toolNavigation[$navigationIndex - 1] : null;
        $nextTool = $navigationIndex !== null && isset($toolNavigation[$navigationIndex + 1]) ? $toolNavigation[$navigationIndex + 1] : null;
        $relatedStatement = $pdo->prepare(
            'SELECT slug, name FROM tools WHERE category_id = ? AND slug <> ? AND is_active = 1 AND maintenance_mode = 0 ORDER BY sort_order ASC, name ASC LIMIT 6'
        );
        $relatedStatement->execute([(int) ($toolRecord['category_id'] ?? 0), $slug]);
        $relatedTools = $relatedStatement->fetchAll(PDO::FETCH_ASSOC);
        $communityMarkup = (new CommentController($pdo, $security, new \AAF\Security\RateLimiter($basePath . '/storage/rate-limits')))->renderSection('tool', $slug);
        $toolSlug = $slug;
        $title = trim((string) ($toolRecord['meta_title'] ?: $toolRecord['name']));
        ob_start();
        include $resolveThemeTemplate('tool.php');
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    } catch (\Throwable $exception) {
        error_log('[AAF public tool route] ' . $exception->getMessage());
        return (new Response())->status(503)->header('Content-Type', 'text/html; charset=utf-8')->body('Tool pages are temporarily unavailable.');
    }
});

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
$themeRoot = realpath($basePath . '/themes');
$assetMimeTypes = [
    'css' => 'text/css; charset=utf-8',
    'js' => 'application/javascript; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
];
foreach ((new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups'))->available() as $installedTheme) {
    $themeSlug = (string) ($installedTheme['slug'] ?? '');
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $themeSlug)) continue;
    $themeDirectory = realpath($basePath . '/themes/' . $themeSlug);
    if ($themeRoot === false || $themeDirectory === false
        || !str_starts_with($themeDirectory, rtrim($themeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) continue;
    $assetsDirectory = realpath($themeDirectory . '/assets');
    if ($assetsDirectory === false || !str_starts_with($assetsDirectory, rtrim($themeDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) continue;
    $assetIterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($assetsDirectory, \FilesystemIterator::SKIP_DOTS));
    foreach ($assetIterator as $asset) {
        if (!$asset->isFile() || $asset->isLink()) continue;
        $assetPath = $asset->getPathname();
        $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        if (!isset($assetMimeTypes[$extension])) continue;
        $relativeAsset = str_replace(DIRECTORY_SEPARATOR, '/', substr($assetPath, strlen($assetsDirectory) + 1));
        $assetUrl = '/themes/' . $themeSlug . '/assets/' . $relativeAsset;
        $mimeType = $assetMimeTypes[$extension];
        $router->get($assetUrl, static function () use ($assetPath, $mimeType): Response {
            if (!is_file($assetPath) || is_link($assetPath)) return (new Response())->status(404)->body('');
            $contents = @file_get_contents($assetPath);
            if ($contents === false) return (new Response())->status(404)->body('');
            return (new Response())->header('Content-Type', $mimeType)
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('Cache-Control', 'public, max-age=3600')
                ->body($contents);
        });
    }
}
$router->get('/theme-preview', static function (Request $request) use ($basePath, $container): Response {
    $slug = (string) $request->query('slug', 'aaf-default');
    $theme = (new ThemeManager($basePath . '/themes', $basePath . '/storage/theme-backups'))->find($slug);
    if ($theme === null) return (new Response())->json(['error' => 'Theme not found'], 404);
    $a11y = new AccessibilityManager();
    ob_start();
    $title = $theme['name'] ?? $slug;
    $a11yToolbar = $a11y->toolbar();
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    } catch (\Throwable $exception) {
        $pdo = null;
        error_log('[AAF theme preview] ' . $exception->getMessage());
    }
    $GLOBALS['AAF_THEME_PREVIEW_SLUG'] = $slug;
    $GLOBALS['AAF_PUBLIC_PDO'] = $pdo;
    try {
        include $basePath . '/themes/' . $slug . '/templates/home.php';
    } finally {
        unset($GLOBALS['AAF_THEME_PREVIEW_SLUG'], $GLOBALS['AAF_PUBLIC_PDO']);
    }
    $html = (string) ob_get_clean();
    // The preview is the sole same-origin embeddable application page. Keep the
    // global DENY / frame-ancestors none policy everywhere else.
    $nonce = (string) ($_SERVER['AAF_CSP_NONCE'] ?? '');
    $nonce = preg_match('/^[A-Za-z0-9+\\/=]+$/D', $nonce) ? $nonce : '';
    $previewCsp = "default-src 'self'; script-src 'self' 'nonce-" . $nonce
        . "' https://challenges.cloudflare.com https://www.googletagmanager.com; "
        . "frame-src 'self' https://challenges.cloudflare.com; "
        . "connect-src 'self' https://challenges.cloudflare.com https://www.googletagmanager.com https://*.google-analytics.com; "
        . "img-src 'self' data: https://www.googletagmanager.com https://*.google-analytics.com; "
        . "style-src 'self' 'nonce-" . $nonce . "'; style-src-attr 'unsafe-inline'; "
        . "frame-ancestors 'self'; base-uri 'self'; object-src 'none'";
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')
        ->header('X-Frame-Options', 'SAMEORIGIN')
        ->header('Content-Security-Policy', $previewCsp)
        ->header('Referrer-Policy', 'no-referrer')
        ->body($html . '<script nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '">' . $a11y->script() . '</script>');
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
$router->get('/sitemap.xml', static function () use ($container, $basePath): Response {
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $base = (string)(getenv('APP_URL') ?: 'http://localhost');
        $result = (new \App\Services\SitemapBuildService($pdo, $basePath . '/storage/blog/posts.json'))->build($base);
        return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=300, stale-while-revalidate=60')->body($result['xml']);
    } catch (\Throwable $exception) {
        error_log('[AAF sitemap] ' . $exception->getMessage());
        return (new Response())->status(503)->header('Content-Type', 'text/plain; charset=utf-8')->body('Sitemap is temporarily unavailable.');
    }
});
$router->get('/sitemap.xml.gz', static function () use ($container, $basePath): Response {
    try {
        $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
        $base = (string)(getenv('APP_URL') ?: 'http://localhost');
        $result = (new \App\Services\SitemapBuildService($pdo, $basePath . '/storage/blog/posts.json'))->build($base);
        return (new Response())->header('Content-Type', 'application/gzip')
            ->header('Cache-Control', 'public, max-age=300, stale-while-revalidate=60')->body($result['gzip']);
    } catch (\Throwable $exception) {
        error_log('[AAF sitemap gzip] ' . $exception->getMessage());
        return (new Response())->status(503)->header('Content-Type', 'text/plain; charset=utf-8')->body('Gzip sitemap is temporarily unavailable.');
    }
});
$router->get('/sitemap-index.xml', static function (): Response {
    $base = \App\Services\SiteUrlPolicy::canonicalBaseUrl(
        (string) (getenv('APP_URL') ?: 'http://localhost'),
        is_array($GLOBALS['AAF_SITE_SETTINGS'] ?? null) ? $GLOBALS['AAF_SITE_SETTINGS'] : [],
        (string) (getenv('APP_ENV') ?: 'local')
    );
    return (new Response())->header('Content-Type', 'application/xml; charset=utf-8')->body((new SitemapGenerator())->index([$base . '/sitemap.xml']));
});
$router->get('/blog/on-page-seo-guide', static function () use ($resolveThemeTemplate, $basePath, $container, $security): Response {
    $pdo = $container->get(\AAF\Database\Connection::class)->getPdo();
    $communityMarkup = (new CommentController($pdo, $security, new \AAF\Security\RateLimiter($basePath . '/storage/rate-limits')))->renderSection('article', 'on-page-seo-guide');
    ob_start();
    $title = 'The practical guide to useful on-page SEO';
    include $resolveThemeTemplate('blog-post.php');
    return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
});
$makeBlogController = static fn(): BlogController => new BlogController(
    $container->get(\AAF\Database\Connection::class)->getPdo(),
    $basePath,
    $security,
    $resolveThemeTemplate
);
$router->get('/blog', static function (Request $request) use ($makeBlogController): Response {
    return $makeBlogController()->index($request);
});
$router->get('/blog/{slug}', static function (Request $request) use ($makeBlogController): Response {
    return $makeBlogController()->post($request);
});
$router->get('/blog-post', static function (Request $request): Response {
    $slug = trim((string)$request->query('slug', ''));
    if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) return (new Response())->status(404)->body('Article not found.');
    return (new Response())->header('Location', '/blog/' . rawurlencode($slug))->status(301)->body('');
});
$router->get('/blog-related', static function (Request $request) use ($makeBlogController): Response {
    return $makeBlogController()->related($request);
});
$router->get('/feed.xml', static function (Request $request) use ($makeBlogController): Response {
    return $makeBlogController()->feed($request);
});
$router->get('/ads/zones', static function (): Response {
    $zones = array_map(static fn(string $zone): array => ['zone' => $zone, 'provider' => null, 'html' => null], (new AdManagerService())->zones());
    $notice = \App\Services\AdblockNoticeSettings::read();
    return (new Response())->header('Cache-Control', 'public, max-age=60')
        ->json([
            'zones' => $zones,
            'anti_adblock' => ['enabled' => $notice['enabled'], 'message' => $notice['notice'], 'mode' => 'notice-only'],
            'gdpr_consent' => ['required' => true, 'categories' => ['essential', 'analytics', 'advertising']],
        ]);
});
