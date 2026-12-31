<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds same-origin public asset URLs from the active HTTP request.
 *
 * APP_URL is intentionally not used for the authority (host or port), so local
 * development ports may change without making theme assets point at a stale port.
 */
final class ThemeAssetUrl
{
    public static function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
            ? 'https'
            : 'http';

        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '' || preg_match('/^(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?$/i', $host) !== 1) {
            $host = trim((string) ($_SERVER['SERVER_NAME'] ?? 'localhost'));
            if ($host === '' || preg_match('/^(?:[a-z0-9.-]+|\[[0-9a-f:]+\])$/i', $host) !== 1) {
                $host = 'localhost';
            }
            $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
            if ($port > 0 && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80))) {
                $host .= ':' . $port;
            }
        }

        $basePath = self::requestBasePath();
        return $scheme . '://' . $host . $basePath;
    }

    public static function url(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, "\0") || preg_match('~^[a-z][a-z0-9+.-]*:~i', $path) === 1) {
            return self::baseUrl() . '/';
        }

        $segments = explode('/', $path);
        if (in_array('..', $segments, true)) {
            throw new \InvalidArgumentException('Theme asset paths must not traverse parent directories.');
        }

        $basePath = trim(self::requestBasePath(), '/');
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            // Some existing AAF views already include the deployment prefix.
            // Keep those paths intact instead of prefixing them a second time.
            $baseUrl = self::baseUrl();
            $origin = substr($baseUrl, 0, -strlen('/' . $basePath));
            return $origin . '/' . $path;
        }

        return self::baseUrl() . '/' . $path;
    }

    private static function requestBasePath(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName !== '' && basename($scriptName) === 'index.php') {
            $directory = str_replace('\\', '/', dirname($scriptName));
            return ($directory === '/' || $directory === '.') ? '' : '/' . trim($directory, '/');
        }

        // In router-script development setups SCRIPT_NAME can name the router,
        // not the mounted application. Preserve only APP_URL's path component;
        // its host and port are deliberately ignored.
        $configuredPath = (string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: '');
        return $configuredPath === '' || $configuredPath === '/'
            ? ''
            : '/' . trim($configuredPath, '/');
    }
}
