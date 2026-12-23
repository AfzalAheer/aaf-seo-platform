<?php

/**
 * app/Services/UpdateManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * UpdateManager class implementation.
 */
final class UpdateManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $root, private readonly string $backupDirectory)
    {
        if (!is_dir($backupDirectory)) {
            mkdir($backupDirectory, 0700, true);
        }
    }

    /**
     * Execute the snapshot operation.
     *
     * @return mixed
     */
    public function snapshot(string $version): string
    {
        $target = rtrim($this->backupDirectory, '/') . '/pre-update-' . preg_replace('/[^a-z0-9.-]/', '-', $version) . '-' . gmdate('Ymd-His');
        if (!mkdir($target, 0700, true)) {
            throw new RuntimeException('Unable to create update snapshot.');
        }
        foreach (['.env', 'addons', 'themes', 'storage'] as $preserved) {
            $source = rtrim($this->root, '/') . '/' . $preserved;
            if (is_dir($source)) {
                $this->copyDirectory($source, $target . '/' . $preserved);
            } elseif (is_file($source)) {
                copy($source, $target . '/' . $preserved);
            }
        }
        file_put_contents($target . '/manifest.json', json_encode(['version' => $version, 'created_at' => gmdate(DATE_ATOM)], JSON_PRETTY_PRINT));
        return $target;
    }

    /**
     * Execute the rollback operation.
     *
     * @return mixed
     */
    public function rollback(string $snapshot): void
    {
        $root = realpath($this->backupDirectory);
        $resolved = realpath($snapshot);
        if ($root === false || $resolved === false || !str_starts_with($resolved, rtrim($root, '/') . '/')) {
            throw new RuntimeException('Snapshot is outside the update backup directory.');
        }
        foreach (['.env', 'addons', 'themes', 'storage'] as $preserved) {
            $source = $resolved . '/' . $preserved;
            $destination = rtrim($this->root, '/') . '/' . $preserved;
            if (is_dir($source)) {
                if (is_dir($destination)) {
                    $this->removeDirectory($destination);
                }
                $this->copyDirectory($source, $destination);
            } elseif (is_file($source)) {
                copy($source, $destination);
            }
        }
    }

    /**
     * Execute the copyDirectory operation.
     *
     * @return mixed
     */
    private function copyDirectory(string $source, string $target): void
    {
        if (!is_dir($target)) {
            mkdir($target, 0700, true);
        }
        $excludedPrefix = null;
        $sourceReal = rtrim(str_replace('\\', '/', realpath($source) ?: $source), '/');
        $targetReal = rtrim(str_replace('\\', '/', $target), '/');
        if (str_starts_with($targetReal, $sourceReal . '/')) {
            $excludedPrefix = substr($targetReal, strlen($sourceReal) + 1);
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            $relative = substr((string) $item->getPathname(), strlen(rtrim($source, '/') . '/'));
            if ($excludedPrefix !== null && ($relative === $excludedPrefix || str_starts_with($relative, rtrim($excludedPrefix, '/') . '/'))) {
                continue;
            }
            $destination = rtrim($target, '/') . '/' . $relative;
            if ($item->isDir()) {
                if (!is_dir($destination)) {
                    mkdir($destination, 0700, true);
                }
            } else {
                copy((string) $item->getPathname(), $destination);
            }
        }
    }

    /**
     * Execute the removeDirectory operation.
     *
     * @return mixed
     */
    private function removeDirectory(string $directory): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir((string) $item->getPathname()) : unlink((string) $item->getPathname());
        }
        rmdir($directory);
    }
}
