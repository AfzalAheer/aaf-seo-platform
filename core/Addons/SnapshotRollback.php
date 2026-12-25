<?php

/**
 * core/Addons/SnapshotRollback.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/**
 * SnapshotRollback class implementation.
 */
final class SnapshotRollback
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $snapshotDirectory)
    {
        if (!is_dir($snapshotDirectory)) {
            mkdir($snapshotDirectory, 0700, true);
        }
    }

    /**
     * Execute the snapshot operation.
     *
     * @return mixed
     */
    public function snapshot(string $slug, string $addonDirectory): string
    {
        $target = rtrim($this->snapshotDirectory, '/') . '/' . preg_replace('/[^a-z0-9-]/', '-', $slug) . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        if (!is_dir($addonDirectory) || !mkdir($target, 0700, true)) {
            throw new RuntimeException('Unable to create addon snapshot.');
        }
        try {
            $this->copyDirectory($addonDirectory, $target);
        } catch (\\Throwable $exception) {
            $this->removeDirectory($target);
            throw new RuntimeException('Unable to create a complete add-on snapshot.', 0, $exception);
        }
        return $target;
    }

    /**
     * Execute the rollback operation.
     *
     * @return mixed
     */
    public function rollback(string $snapshot, string $addonDirectory): void
    {
        $root = realpath($this->snapshotDirectory);
        $resolved = realpath($snapshot);
        if ($root === false || $resolved === false || !str_starts_with($resolved, rtrim($root, '/') . '/')) {
            throw new RuntimeException('Snapshot is outside the snapshot directory.');
        }
        if (is_dir($addonDirectory)) {
            $this->removeDirectory($addonDirectory);
        }
        mkdir($addonDirectory, 0700, true);
        $this->copyDirectory($resolved, $addonDirectory);
    }

    /**
     * Execute the copyDirectory operation.
     *
     * @return mixed
     */
    private function copyDirectory(string $source, string $target): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw new RuntimeException('Add-on snapshots cannot contain symbolic links.');
            }
            $relative = substr((string) $item->getPathname(), strlen(rtrim($source, '/') . '/'));
            $destination = rtrim($target, '/') . '/' . $relative;
            if ($item->isDir()) {
                if (!is_dir($destination) && !mkdir($destination, 0700, true) && !is_dir($destination)) {
                    throw new RuntimeException('Unable to create add-on snapshot directory.');
                }
            } elseif ($item->isFile()) {
                $parent = dirname($destination);
                if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
                    throw new RuntimeException('Unable to create add-on snapshot parent directory.');
                }
                if (!copy((string) $item->getPathname(), $destination)) {
                    throw new RuntimeException('Unable to copy add-on snapshot file.');
                }
            } else {
                throw new RuntimeException('Add-on snapshots support only regular files and directories.');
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
