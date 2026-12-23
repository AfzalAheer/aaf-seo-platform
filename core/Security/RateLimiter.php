<?php

/**
 * core/Security/RateLimiter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

/**
 * RateLimiter class implementation.
 */
final class RateLimiter
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $storageDirectory)
    {
        if (!is_dir($storageDirectory)) {
            mkdir($storageDirectory, 0700, true);
        }
    }

    /**
     * Execute the allow operation.
     *
     * @return mixed
     */
    public function allow(string $key, int $limit, int $windowSeconds): bool
    {
        $digest = hash('sha256', $key);
        $file = rtrim($this->storageDirectory, '/') . '/' . $digest . '.json';
        $now = microtime(true);
        $attempts = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        if (!is_array($attempts)) {
            $attempts = [];
        }
        $attempts = array_values(array_filter($attempts, static fn($timestamp): bool => is_float($timestamp) && $timestamp >= $now - $windowSeconds));
        if (count($attempts) >= $limit) {
            file_put_contents($file, json_encode($attempts, JSON_THROW_ON_ERROR), LOCK_EX);
            return false;
        }
        $attempts[] = $now;
        file_put_contents($file, json_encode($attempts, JSON_THROW_ON_ERROR), LOCK_EX);
        return true;
    }
}
