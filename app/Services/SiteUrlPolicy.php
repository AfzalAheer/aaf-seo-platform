<?php

declare(strict_types=1);

namespace App\Services;

final class SiteUrlPolicy
{
    /**
     * Build the canonical application origin from APP_URL and persisted preferences.
     *
     * @param array<string,string> $settings
     */
    public static function canonicalBaseUrl(string $appUrl, array $settings, string $environment = 'production'): string
    {
        $baseUrl = rtrim(trim($appUrl), '/');
        if (in_array(strtolower($environment), ['local', 'testing', 'development'], true)) {
            return $baseUrl;
        }

        $parts = parse_url($baseUrl);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || !in_array($scheme, ['http', 'https'], true)
            || preg_match('/^[a-z0-9.-]+$/D', $host) !== 1) {
            return $baseUrl;
        }

        $baseHost = preg_replace('/^www\\./i', '', $host) ?? $host;
        $canonicalHost = ($settings['force_www'] ?? '0') === '1' ? 'www.' . $baseHost : $baseHost;
        $canonicalScheme = ($settings['force_https'] ?? '0') === '1' ? 'https' : $scheme;
        $port = isset($parts['port']) && !in_array((int) $parts['port'], [80, 443], true)
            ? ':' . (int) $parts['port']
            : '';
        $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';

        return $canonicalScheme . '://' . $canonicalHost . $port . $path;
    }

    /**
     * Return a same-site canonical redirect target, or null when no redirect is required.
     * Forwarded protocol is trusted only from an explicitly configured proxy IP.
     *
     * @param array<string,string> $settings
     * @param array<string,mixed> $server
     */
    public static function redirectLocation(array $settings, array $server, string $appUrl, string $environment): ?string
    {
        $forceHttps = ($settings['force_https'] ?? '0') === '1';
        $forceWww = ($settings['force_www'] ?? '0') === '1';
        if (!$forceHttps && !$forceWww) {
            return null;
        }

        $configured = parse_url(trim($appUrl));
        $configuredHost = strtolower((string) ($configured['host'] ?? ''));
        $configuredScheme = strtolower((string) ($configured['scheme'] ?? ''));
        if ($configuredHost === '' || in_array($configuredHost, ['localhost', '127.0.0.1', '::1'], true)
            || !in_array($configuredScheme, ['http', 'https'], true)
            || preg_match('/^[a-z0-9.-]+$/D', $configuredHost) !== 1) {
            return null;
        }

        if (in_array(strtolower($environment), ['local', 'testing', 'development'], true)) {
            return null;
        }

        $remoteAddress = (string) ($server['REMOTE_ADDR'] ?? '');

        $baseHost = preg_replace('/^www\./i', '', $configuredHost) ?? $configuredHost;
        $canonicalHost = $forceWww ? 'www.' . $baseHost : $baseHost;
        $currentHost = strtolower((string) ($server['HTTP_HOST'] ?? ''));
        $currentHost = preg_replace('/:\d+$/', '', $currentHost) ?? $currentHost;
        if ($currentHost === '' || preg_match('/^[a-z0-9.-]+$/D', $currentHost) !== 1) {
            return null;
        }

        $isHttps = (!empty($server['HTTPS']) && strtolower((string) $server['HTTPS']) !== 'off')
            || (int) ($server['SERVER_PORT'] ?? 0) === 443;
        $trustedProxies = array_filter(array_map('trim', explode(',', (string) (getenv('AAF_TRUSTED_PROXIES') ?: ''))));
        if (in_array($remoteAddress, $trustedProxies, true)
            && strtolower(trim(explode(',', (string) ($server['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https') {
            $isHttps = true;
        }

        $hostMismatch = $currentHost !== $canonicalHost;
        $schemeMismatch = $forceHttps && !$isHttps;
        if (!$hostMismatch && !$schemeMismatch) {
            return null;
        }

        $scheme = $forceHttps ? 'https' : ($isHttps ? 'https' : 'http');
        $port = '';
        if (isset($configured['port']) && !in_array((int) $configured['port'], [80, 443], true)) {
            $port = ':' . (int) $configured['port'];
        }
        $uri = (string) ($server['REQUEST_URI'] ?? '/');
        if ($uri === '' || $uri[0] !== '/' || str_starts_with($uri, '//') || preg_match('/[\r\n]/', $uri)) {
            $uri = '/';
        }
        return $scheme . '://' . $canonicalHost . $port . $uri;
    }
}
