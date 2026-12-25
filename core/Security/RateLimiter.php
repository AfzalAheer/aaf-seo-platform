<?php

declare(strict_types=1);

namespace AAF\Security;

use RuntimeException;

/** File-backed rate limiter with an atomic read/modify/write critical section. */
final class RateLimiter
{
    public function __construct(private readonly string $storageDirectory)
    {
        if (is_link($storageDirectory)) {
            throw new RuntimeException('Rate-limit storage must not be a symbolic link.');
        }
        if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0700, true) && !is_dir($storageDirectory)) {
            throw new RuntimeException('Unable to create rate-limit storage directory.');
        }
        @chmod($storageDirectory, 0700);
    }

    public function allow(string $key, int $limit, int $windowSeconds): bool
    {
        if ($key === '' || $limit < 1 || $windowSeconds < 1) {
            return false;
        }

        $file = rtrim($this->storageDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
        if (is_link($file)) {
            throw new RuntimeException('Rate-limit record cannot be a symbolic link.');
        }
        $handle = fopen($file, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            throw new RuntimeException('Unable to lock rate-limit record.');
        }

        try {
            rewind($handle);
            $raw = stream_get_contents($handle);
            $attempts = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($attempts)) {
                throw new RuntimeException('Rate-limit record is corrupt; refusing to reset the limit.');
            }
            $now = microtime(true);
            $attempts = array_values(array_filter(
                $attempts,
                static fn(mixed $timestamp): bool => (is_float($timestamp) || is_int($timestamp))
                    && (float) $timestamp >= $now - $windowSeconds
            ));

            $allowed = count($attempts) < $limit;
            if ($allowed) {
                $attempts[] = $now;
            }
            $encoded = json_encode($attempts, JSON_THROW_ON_ERROR);
            rewind($handle);
            $written = ftruncate($handle, 0) ? fwrite($handle, $encoded) : false;
            if ($written !== strlen($encoded) || !fflush($handle)) {
                throw new RuntimeException('Unable to persist rate-limit record.');
            }
            return $allowed;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
