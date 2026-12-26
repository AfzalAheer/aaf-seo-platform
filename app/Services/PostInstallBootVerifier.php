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
        $homepagePayload = json_decode($homepageBody, true);
        $hasFatalOutput = static fn(string $body): bool => preg_match(
            '/(?:Fatal error|Parse error|Uncaught (?:Error|Exception))/i',
            $body
        ) === 1;
        $homepageBodyIsHealthy = trim($homepageBody) !== ''
            && !$hasFatalOutput($homepageBody)
            && (!is_array($homepagePayload)
                || !array_key_exists('status', $homepagePayload)
                || $homepagePayload['status'] === 'ok');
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
                    ? 'Public homepage booted and returned its healthy response.'
                    : 'Public homepage failed its HTTP 200/application health check.',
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
