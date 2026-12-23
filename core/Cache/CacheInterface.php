<?php

/**
 * core/Cache/CacheInterface.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Cache;
/**
 * CacheInterface interface implementation.
 */
interface CacheInterface { public function get(string $key, mixed $default = null): mixed; public function set(string $key, mixed $value, int $ttl = 3600): bool; public function delete(string $key): bool; public function clear(): bool; }
