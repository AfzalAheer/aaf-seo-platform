<?php

declare(strict_types=1);

namespace App\Services;

final class InstallerEnvironment
{
    /** @param array<string, mixed> $server */
    public static function detectApplicationUrl(array $server): string
    {
        $hostHeader = trim((string) ($server['HTTP_HOST'] ?? $server['SERVER_NAME'] ?? 'localhost'));
        $hostParts = parse_url('http://' . $hostHeader);
        $host = is_array($hostParts) ? (string) ($hostParts['host'] ?? '') : '';
        if ($host === '' || preg_match('/^[A-Za-z0-9.-]+$/', $host) !== 1) {
            $host = 'localhost';
        }
        $port = is_array($hostParts) ? (int) ($hostParts['port'] ?? 0) : 0;
        $scheme = (!empty($server['HTTPS']) && strtolower((string) $server['HTTPS']) !== 'off')
            || (int) ($server['SERVER_PORT'] ?? 0) === 443
            ? 'https'
            : 'http';
        $authority = $host . ($port > 0 && !(($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)) ? ':' . $port : '');

        $scriptName = str_replace('\\\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));
        $scriptPath = parse_url($scriptName, PHP_URL_PATH);
        $scriptPath = is_string($scriptPath) ? $scriptPath : '';
        $installDirectory = rtrim(str_replace('\\\\', '/', dirname($scriptPath)), '/');
        $appPath = rtrim(str_replace('\\\\', '/', dirname($installDirectory)), '/');
        if ($appPath === '.' || $appPath === '/') {
            $appPath = '';
        }
        if ($appPath !== '' && ($appPath[0] !== '/' || str_contains($appPath, '..'))) {
            $appPath = '';
        }

        return $scheme . '://' . $authority . $appPath;
    }

    /** @return array{success: bool, message: string} */
    public static function probeWritableDirectory(string $directory): array
    {
        if (!is_dir($directory)) {
            return ['success' => false, 'message' => 'directory does not exist'];
        }
        $warning = '';
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;
            return true;
        });
        try {
            $probe = tempnam($directory, '.aaf-write-check-');
            if ($probe === false) {
                return ['success' => false, 'message' => $warning !== '' ? $warning : 'PHP could not create a temporary file'];
            }
            $realDirectory = realpath($directory);
            $realProbeDirectory = realpath(dirname($probe));
            if ($realDirectory === false || $realProbeDirectory !== $realDirectory) {
                $fallbackWarning = $warning;
                unlink($probe);
                return ['success' => false, 'message' => $fallbackWarning !== '' ? $fallbackWarning : 'PHP created the probe outside the requested directory'];
            }

            // Do not request LOCK_EX: Android shared storage streams used by KSWeb
            // may reject flock-based exclusive locking even when ordinary writes work.
            $written = file_put_contents($probe, 'AAF installer write check');
            $writeWarning = $warning;
            $deleted = unlink($probe);
            if ($written === false || !$deleted) {
                return ['success' => false, 'message' => $writeWarning !== '' ? $writeWarning : 'temporary file write or cleanup failed'];
            }
            return ['success' => true, 'message' => 'write test passed'];
        } finally {
            restore_error_handler();
            if (isset($probe) && is_string($probe) && is_file($probe)) {
                @unlink($probe);
            }
        }
    }

    /** @return array{success: bool, message: string} */
    public static function writeFile(string $path, string $contents): array
    {
        $warning = '';
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;
            return true;
        });
        try {
            // Installation writes are sequential; avoid LOCK_EX for Android/KSWeb compatibility.
            $written = file_put_contents($path, $contents);
            return $written === false
                ? ['success' => false, 'message' => $warning !== '' ? $warning : 'PHP file_put_contents returned false']
                : ['success' => true, 'message' => ''];
        } finally {
            restore_error_handler();
        }
    }
}
