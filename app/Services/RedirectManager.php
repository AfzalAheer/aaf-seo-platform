<?php

/**
 * app/Services/RedirectManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * RedirectManager class implementation.
 */
final class RedirectManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $file)
    {
    }

    /**
     * Execute the find operation.
     *
     * @return mixed
     */
    public function find(string $path): ?array
    {
        $redirects = is_file($this->file) ? json_decode((string) file_get_contents($this->file), true) : [];
        if (!is_array($redirects)) {
            return null;
        }
        foreach ($redirects as $redirect) {
            if (is_array($redirect) && ($redirect['source'] ?? '') === $path && ($redirect['active'] ?? true)) {
                $status = (int) ($redirect['status'] ?? 301);
                if (!in_array($status, [301, 302], true)) {
                    throw new RuntimeException('Invalid redirect status');
                }
                $target = trim((string) ($redirect['target'] ?? ''));
                if (!str_starts_with($target, '/') || str_starts_with($target, '//')
                    || str_contains($target, "\\\\") || preg_match('/[\\r\\n]/', $target)) {
                    return null;
                }
                return ['target' => $target, 'status' => $status];
            }
        }
        return null;
    }

    /**
     * Execute the save operation.
     *
     * @return mixed
     */
    public function save(array $redirects): void
    {
        if (!is_dir(dirname($this->file))) {
            mkdir(dirname($this->file), 0700, true);
        }
        file_put_contents($this->file, json_encode($redirects, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
