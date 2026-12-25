<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

/**
 * Produces a bounded, redacted server snapshot for the admin overview.
 * No host identifiers, absolute paths, process data, or environment values
 * are returned to the caller. Expensive storage metrics use a short local TTL.
 */
final class AdminServerHealthService
{
    private const CACHE_TTL_SECONDS = 300;
    private const CACHE_FILENAME = '.aaf-dashboard-health-cache.json';

    public function snapshot(PDO $pdo, string $storageRoot): array
    {
        $snapshot = [
            'php_version' => PHP_VERSION,
            'database_driver' => 'Not reported',
            'database_version' => 'Not reported',
            'database_status' => 'unavailable',
            'extensions' => [
                'PDO MySQL' => extension_loaded('pdo_mysql'),
                'cURL' => extension_loaded('curl'),
                'GD' => extension_loaded('gd'),
                'mbstring' => extension_loaded('mbstring'),
                'Sodium' => extension_loaded('sodium'),
                'ZIP' => extension_loaded('zip'),
            ],
            'disk_total_bytes' => null,
            'disk_free_bytes' => null,
            'disk_status' => 'unavailable',
            'storage_bytes' => null,
            'storage_status' => 'unavailable',
            'storage_writable' => false,
        ];

        if (is_link($storageRoot) || !is_dir($storageRoot)) {
            return $snapshot;
        }
        $realRoot = realpath($storageRoot);
        if ($realRoot === false || !is_dir($realRoot)) {
            return $snapshot;
        }

        $cached = $this->readCache($realRoot);
        if ($cached !== null) {
            return $cached;
        }

        try {
            $snapshot['database_driver'] = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            if (is_string($version) && $version !== '') {
                $snapshot['database_version'] = $version;
                $snapshot['database_status'] = 'available';
            }
        } catch (\Throwable) {
            // A missing driver attribute is reported as unavailable, not fatal.
        }

        $snapshot['storage_writable'] = is_writable($realRoot);
        if (function_exists('disk_total_space') && function_exists('disk_free_space')) {
            try {
                $total = @disk_total_space($realRoot);
                $free = @disk_free_space($realRoot);
                $snapshot['disk_total_bytes'] = is_float($total) || is_int($total) ? max(0, (int) $total) : null;
                $snapshot['disk_free_bytes'] = is_float($free) || is_int($free) ? max(0, (int) $free) : null;
                $snapshot['disk_status'] = $snapshot['disk_total_bytes'] !== null && $snapshot['disk_free_bytes'] !== null
                    ? 'available'
                    : 'unavailable';
            } catch (\Throwable) {
                // Disk capacity is optional on restricted/shared hosts.
            }
        }

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($realRoot, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            $entries = 0;
            $bytes = 0;
            $startedAt = microtime(true);
            $cachePath = $realRoot . DIRECTORY_SEPARATOR . self::CACHE_FILENAME;
            foreach ($iterator as $entry) {
                if ($entry->getPathname() === $cachePath) {
                    continue;
                }
                $entries++;
                if ($entries > 2000 || microtime(true) - $startedAt > 0.25) {
                    $snapshot['storage_status'] = 'limit_reached';
                    $this->writeCache($realRoot, $snapshot);
                    return $snapshot;
                }
                if ($entry->isLink() || !$entry->isFile()) {
                    continue;
                }
                $size = $entry->getSize();
                if ($size >= 0) {
                    $bytes += $size;
                }
            }
            $snapshot['storage_bytes'] = $bytes;
            $snapshot['storage_status'] = 'available';
        } catch (\Throwable) {
            $snapshot['storage_status'] = 'unavailable';
        }

        $this->writeCache($realRoot, $snapshot);
        return $snapshot;
    }

    private function readCache(string $storageRoot): ?array
    {
        $path = $storageRoot . DIRECTORY_SEPARATOR . self::CACHE_FILENAME;
        if (is_link($path) || !is_file($path)) {
            return null;
        }
        $size = @filesize($path);
        $modified = @filemtime($path);
        if (!is_int($size) || $size > 8192 || !is_int($modified)
            || $modified > time() + 60 || $modified < time() - self::CACHE_TTL_SECONDS) {
            return null;
        }

        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded) || ($decoded['version'] ?? null) !== 1
            || !is_array($decoded['snapshot'] ?? null)) {
            return null;
        }
        return $this->validSnapshot($decoded['snapshot']) ? $decoded['snapshot'] : null;
    }

    private function writeCache(string $storageRoot, array $snapshot): void
    {
        $path = $storageRoot . DIRECTORY_SEPARATOR . self::CACHE_FILENAME;
        if (is_link($path)) {
            return;
        }
        $temporary = '';
        try {
            $temporary = $path . '.tmp-' . bin2hex(random_bytes(5));
            $payload = json_encode(
                ['version' => 1, 'snapshot' => $snapshot],
                JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
            if (@file_put_contents($temporary, $payload, LOCK_EX) === false) {
                @unlink($temporary);
                return;
            }
            @chmod($temporary, 0600);
            if (!@rename($temporary, $path)) {
                @unlink($temporary);
            }
        } catch (\Throwable) {
            if ($temporary !== '') {
                @unlink($temporary);
            }
        }
    }

    private function validSnapshot(array $snapshot): bool
    {
        foreach (['php_version', 'database_driver', 'database_version'] as $field) {
            if (!isset($snapshot[$field]) || !is_string($snapshot[$field]) || strlen($snapshot[$field]) > 100) {
                return false;
            }
        }
        if (!in_array($snapshot['database_status'] ?? null, ['available', 'unavailable'], true)
            || !in_array($snapshot['disk_status'] ?? null, ['available', 'unavailable'], true)
            || !in_array($snapshot['storage_status'] ?? null, ['available', 'unavailable', 'limit_reached'], true)
            || !is_bool($snapshot['storage_writable'] ?? null)
            || !is_array($snapshot['extensions'] ?? null)) {
            return false;
        }
        foreach ($snapshot['extensions'] as $name => $available) {
            if (!is_string($name) || strlen($name) > 40 || !is_bool($available)) {
                return false;
            }
        }
        foreach (['disk_total_bytes', 'disk_free_bytes', 'storage_bytes'] as $field) {
            if (isset($snapshot[$field]) && (!is_int($snapshot[$field]) || $snapshot[$field] < 0)) {
                return false;
            }
        }
        return true;
    }
}
