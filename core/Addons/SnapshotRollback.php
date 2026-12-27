<?php

/**
 * SnapshotRollback.php — independent AAF implementation.
 *
 * Reference study: the reference SEO Tools v4 package's legacy add-on installer/cleanup flow.
 * AAF does not copy that implementation; it uses staged snapshots and
 * same-filesystem atomic renames to reduce data-loss risk during recovery.
 */

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/** Creates and restores add-on snapshots without deleting the live tree first. */
final class SnapshotRollback
{
    public function __construct(private readonly string $snapshotDirectory)
    {
        if (!is_dir($snapshotDirectory) && !mkdir($snapshotDirectory, 0700, true) && !is_dir($snapshotDirectory)) {
            throw new RuntimeException('Unable to create add-on snapshot directory.');
        }
        if (is_link($snapshotDirectory)) {
            throw new RuntimeException('Add-on snapshot directory must not be a symbolic link.');
        }
    }

    public function snapshot(string $slug, string $addonDirectory): string
    {
        $target = rtrim($this->snapshotDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            . preg_replace('/[^a-z0-9-]/', '-', $slug) . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        if (is_link($addonDirectory) || !is_dir($addonDirectory) || !mkdir($target, 0700, true)) {
            throw new RuntimeException('Unable to create addon snapshot from a regular directory.');
        }
        try {
            $this->copyDirectory($addonDirectory, $target);
        } catch (\Throwable $exception) {
            try {
                $this->removeDirectory($target);
            } catch (\Throwable) {
                error_log('[AAF addon snapshot] Failed to clean incomplete snapshot: ' . $target);
            }
            throw new RuntimeException('Unable to create a complete add-on snapshot.', 0, $exception);
        }
        return $target;
    }

    /**
     * Restore a snapshot by preparing a complete sibling directory first,
     * then swapping it into place with same-filesystem renames.
     */
    public function rollback(string $snapshot, string $addonDirectory): void
    {
        $root = realpath($this->snapshotDirectory);
        $resolved = realpath($snapshot);
        $separator = DIRECTORY_SEPARATOR;
        if (is_link($snapshot) || $root === false || $resolved === false || !is_dir($resolved)
            || !str_starts_with($resolved, rtrim($root, $separator) . $separator)) {
            throw new RuntimeException('Snapshot is outside the snapshot directory.');
        }

        $parent = realpath(dirname($addonDirectory));
        $name = basename(rtrim($addonDirectory, DIRECTORY_SEPARATOR));
        if ($parent === false || !is_dir($parent) || $name === '' || $name === '.' || $name === '..'
            || is_link($addonDirectory)) {
            throw new RuntimeException('Add-on rollback target has an unsafe parent or path.');
        }
        $target = $parent . $separator . $name;
        if (file_exists($target) && !is_dir($target)) {
            throw new RuntimeException('Add-on rollback target exists but is not a directory.');
        }

        $staging = $parent . $separator . '.rollback-stage-' . $name . '-' . bin2hex(random_bytes(6));
        $backup = null;
        if (!mkdir($staging, 0700)) {
            throw new RuntimeException('Unable to create rollback staging directory.');
        }

        try {
            // A bad/incomplete snapshot fails here, while the live add-on is
            // still untouched.
            $this->copyDirectory($resolved, $staging);

            if (is_dir($target)) {
                $backup = $parent . $separator . '.rollback-backup-' . $name . '-' . bin2hex(random_bytes(6));
                if (!rename($target, $backup)) {
                    throw new RuntimeException('Unable to stage the current add-on before rollback.');
                }
            }

            if (!rename($staging, $target)) {
                if ($backup !== null && is_dir($backup) && !file_exists($target)) {
                    if (!rename($backup, $target)) {
                        throw new RuntimeException(
                            'Rollback publication failed and the previous add-on could not be restored; recovery copy: ' . $backup
                        );
                    }
                    $backup = null;
                }
                throw new RuntimeException('Unable to atomically publish the restored add-on snapshot.');
            }

            if ($backup !== null && is_dir($backup)) {
                try {
                    $this->removeDirectory($backup);
                } catch (\Throwable $cleanupException) {
                    // The restored tree is live. Keep the hidden backup for
                    // manual recovery rather than report a false rollback failure.
                    error_log('[AAF addon rollback] Previous tree cleanup failed: ' . $cleanupException->getMessage());
                }
            }
        } catch (\Throwable $exception) {
            if ($backup !== null && is_dir($backup) && !file_exists($target)) {
                if (!rename($backup, $target)) {
                    throw new RuntimeException(
                        'Rollback failed and the previous add-on could not be restored; recovery copy: ' . $backup,
                        0,
                        $exception
                    );
                }
            }
            throw $exception;
        } finally {
            if (is_dir($staging)) {
                try {
                    $this->removeDirectory($staging);
                } catch (\Throwable $cleanupException) {
                    error_log('[AAF addon rollback] Staging cleanup failed: ' . $cleanupException->getMessage());
                }
            }
        }
    }

    private function copyDirectory(string $source, string $target): void
    {
        if (is_link($source) || !is_dir($source)) {
            throw new RuntimeException('Add-on snapshot source must be a regular directory.');
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw new RuntimeException('Add-on snapshots cannot contain symbolic links.');
            }
            $relative = substr((string) $item->getPathname(), strlen(rtrim($source, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR));
            $destination = rtrim($target, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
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

    private function removeDirectory(string $directory): void
    {
        if (is_link($directory)) {
            if (!unlink($directory)) {
                throw new RuntimeException('Unable to remove snapshot symbolic link.');
            }
            return;
        }
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $path = (string) $item->getPathname();
            if ($item->isLink() || !$item->isDir()) {
                if (!unlink($path)) {
                    throw new RuntimeException('Unable to remove snapshot file.');
                }
            } elseif (!rmdir($path)) {
                throw new RuntimeException('Unable to remove snapshot directory.');
            }
        }
        if (!rmdir($directory)) {
            throw new RuntimeException('Unable to remove snapshot root directory.');
        }
    }
}
