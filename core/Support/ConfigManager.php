<?php

declare(strict_types=1);

namespace AAF\Support;

use RuntimeException;

/**
 * ConfigManager class implementation.
 */
final class ConfigManager
{
    /** @var array<string, mixed> */
    private array $items = [];

    /**
     * Execute the loadDirectory operation.
     *
     * @return mixed
     */
    public function loadDirectory(string $directory): void
    {
        foreach (glob(rtrim($directory, '/') . '/*.php') ?: [] as $file) {
            $key = basename($file, '.php');
            $value = require $file;
            if (!is_array($value)) {
                throw new RuntimeException("Config file must return an array: {$file}");
            }
            $this->items[$key] = $value;
        }
    }

    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->items;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    /**
     * Execute the set operation.
     *
     * @return mixed
     */
    public function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $current = &$this->items;
        foreach ($segments as $segment) {
            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }
            $current = &$current[$segment];
        }
        $current = $value;
    }
}
