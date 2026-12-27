<?php

declare(strict_types=1);

namespace App\Services;

use AAF\Http\Request;
use AAF\Http\Response;
use PDO;

final class SiteUrlMiddleware
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $appUrl,
        private readonly string $environment
    ) {
    }

    public function __invoke(Request $request, callable $next): Response
    {
        if (($GLOBALS['AAF_INSTALL_BOOT_VERIFY'] ?? false) === true) {
            return $next($request);
        }

        try {
            $settings = is_array($GLOBALS['AAF_SITE_SETTINGS'] ?? null)
                ? $GLOBALS['AAF_SITE_SETTINGS']
                : SiteSettingsRepository::read($this->pdo);
            $target = SiteUrlPolicy::redirectLocation($settings, $_SERVER, $this->appUrl, $this->environment);
        } catch (\Throwable $exception) {
            error_log('[AAF canonical URL middleware] ' . $exception->getMessage());
            return $next($request);
        }

        if ($target === null) {
            return $next($request);
        }

        $status = in_array($request->method(), ['GET', 'HEAD'], true) ? 301 : 308;
        return (new Response())
            ->status($status)
            ->header('Location', $target)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('Content-Length', '0')
            ->body('');
    }
}
