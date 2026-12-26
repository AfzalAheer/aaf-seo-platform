<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Verifies the two public entry points after installer configuration is written.
 *
 * The dispatcher is supplied by the installer so the same check can run through
 * the application's real router without depending on loopback HTTP, cURL, or
 * allow_url_fopen (all of which may be restricted by shared hosting).
 */
final class PostInstallBootVerifier
{
    /**
     * Boot the installed application through its real front controller without
     * making a network request back to the shared-hosting account.
     *
     * @return array{success: bool, checks: array<string, array{path: string, status: int, passed: bool, message: string}>, message: string}
     */
    public function verifyApplication(string $basePath, string $appUrl): array
    {
        return $this->verify(static function (array $paths) use ($basePath, $appUrl): array {
            $previousServer = $_SERVER;
            $previousGet = $_GET;
            $previousPost = $_POST;
            $urlParts = parse_url($appUrl);
            if (!is_array($urlParts) || empty($urlParts['host'])) {
                throw new \RuntimeException('The configured application URL cannot be used for boot verification.');
            }

            $scheme = strtolower((string) ($urlParts['scheme'] ?? 'http'));
            $host = (string) $urlParts['host'];
            $port = (int) ($urlParts['port'] ?? ($scheme === 'https' ? 443 : 80));
            $hostHeader = str_contains($host, ':') ? '[' . $host . ']' : $host;
            if (isset($urlParts['port'])) {
                $hostHeader .= ':' . $port;
            }
            $pathPrefix = rtrim((string) ($urlParts['path'] ?? ''), '/');
            $scriptName = $pathPrefix . '/index.php';

            $_SERVER = array_merge($_SERVER, [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => $pathPrefix . '/',
                'SCRIPT_NAME' => $scriptName,
                'PHP_SELF' => $scriptName,
                'HTTP_HOST' => $hostHeader,
                'SERVER_NAME' => $host,
                'SERVER_PORT' => (string) $port,
                'HTTPS' => $scheme === 'https' ? 'on' : 'off',
                'REMOTE_ADDR' => '127.0.0.1',
            ]);
            $_GET = [];
            $_POST = [];
            $GLOBALS['AAF_INSTALL_BOOT_VERIFY'] = true;
            $GLOBALS['AAF_INSTALL_BOOT_VERIFY_PATHS'] = $paths;
            $GLOBALS['AAF_INSTALL_BOOT_VERIFY_SCRIPT_NAME'] = $scriptName;
            unset($GLOBALS['AAF_INSTALL_BOOT_VERIFY_RESULTS']);

            try {
                require rtrim($basePath, DIRECTORY_SEPARATOR) . '/public/index.php';
                $results = $GLOBALS['AAF_INSTALL_BOOT_VERIFY_RESULTS'] ?? null;
                if (!is_array($results)) {
                    throw new \RuntimeException('The application front controller did not return boot verification results.');
                }
                return $results;
            } finally {
                $_SERVER = $previousServer;
                $_GET = $previousGet;
                $_POST = $previousPost;
                unset(
                    $GLOBALS['AAF_INSTALL_BOOT_VERIFY'],
                    $GLOBALS['AAF_INSTALL_BOOT_VERIFY_PATHS'],
                    $GLOBALS['AAF_INSTALL_BOOT_VERIFY_SCRIPT_NAME'],
                    $GLOBALS['AAF_INSTALL_BOOT_VERIFY_RESULTS'],
                    $GLOBALS['AAF_INSTALL_BOOT_VERIFY_INITIAL_REDIRECT']
                );
            }
        });
    }

    /**
     * @param callable(array<int, string>): array<string, array{status?: int, body?: string}> $dispatch
     * @return array{success: bool, checks: array<string, array{path: string, status: int, passed: bool, message: string}>, message: string}
     */
    public function verify(callable $dispatch): array
    {
        $paths = ['/', '/admin/login'];

        try {
            $responses = $dispatch($paths);
            if (!is_array($responses)) {
                throw new \RuntimeException('The internal application dispatcher returned an invalid response set.');
            }
        } catch (Throwable $exception) {
            error_log('[AAF post-install verification] ' . $exception::class . ': ' . $exception->getMessage());
            return [
                'success' => false,
                'checks' => [
                    'homepage' => ['path' => '/', 'status' => 0, 'passed' => false, 'message' => 'Homepage could not be booted.'],
                    'admin_login' => ['path' => '/admin/login', 'status' => 0, 'passed' => false, 'message' => 'Administrator sign-in could not be booted.'],
                ],
                'message' => 'Post-install boot verification could not dispatch the application routes. Check storage/logs for the underlying error. Installation has not been marked complete.',
            ];
        }

        $homepage = is_array($responses['/'] ?? null) ? $responses['/'] : [];
        $homepageStatus = (int) ($homepage['status'] ?? 0);
        $homepageBody = (string) ($homepage['body'] ?? '');
        $hasFatalOutput = static fn(string $body): bool => preg_match(
            '/(?:Fatal error|Parse error|Uncaught (?:Error|Exception))/i',
            $body
        ) === 1;
        // A successful installation must expose the rendered public website,
        // not a JSON health payload or an empty response.
        $homepageIsRenderedHtml = preg_match('/<!doctype\\s+html/i', $homepageBody) === 1
            && preg_match('/<html\\b/i', $homepageBody) === 1
            && preg_match('/<main\\b[^>]*id=["\\']main["\\']/i', $homepageBody) === 1
            && preg_match('/<h1\\b/i', $homepageBody) === 1;
        $homepageBodyIsHealthy = $homepageIsRenderedHtml
            && !$hasFatalOutput($homepageBody);
        $homepagePassed = $homepageStatus === 200 && $homepageBodyIsHealthy;

        $admin = is_array($responses['/admin/login'] ?? null) ? $responses['/admin/login'] : [];
        $adminStatus = (int) ($admin['status'] ?? 0);
        $adminBody = (string) ($admin['body'] ?? '');
        $adminPassed = $adminStatus === 200
            && !$hasFatalOutput($adminBody)
            && str_contains($adminBody, 'action="/auth/admin-login"')
            && str_contains($adminBody, 'name="email"')
            && str_contains($adminBody, 'name="password"');

        $checks = [
            'homepage' => [
                'path' => '/',
                'status' => $homepageStatus,
                'passed' => $homepagePassed,
                'message' => $homepagePassed
                    ? 'Public homepage rendered its HTML document and main content.'
                    : 'Public homepage failed its HTTP 200/rendered-HTML check.',
            ],
            'admin_login' => [
                'path' => '/admin/login',
                'status' => $adminStatus,
                'passed' => $adminPassed,
                'message' => $adminPassed
                    ? 'Administrator sign-in route booted and rendered its login form.'
                    : 'Administrator sign-in failed its HTTP 200/login-form check.',
            ],
        ];

        $failed = array_filter($checks, static fn(array $check): bool => !$check['passed']);
        if ($failed !== []) {
            $failedLabels = array_map(
                static fn(array $check): string => $check['path'] . ' (HTTP ' . $check['status'] . ')',
                array_values($failed)
            );
            return [
                'success' => false,
                'checks' => $checks,
                'message' => 'Post-install boot verification failed for: ' . implode(', ', $failedLabels)
                    . '. Check storage/logs for application errors. Installation has not been marked complete.',
            ];
        }

        return [
            'success' => true,
            'checks' => $checks,
            'message' => 'Public homepage and administrator sign-in both booted successfully.',
        ];
    }
}
