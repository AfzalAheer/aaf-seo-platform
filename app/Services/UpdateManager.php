<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Stages update snapshots and restores them without deleting the live tree
 * before a complete replacement is ready.
 *
 * AtoZ SEO Tools v4's legacy upgrade workflow was studied as a reference.
 * AAF uses independent snapshot/rollback code and does not copy AtoZ source.
 */
final class UpdateManager
{
    private const PRESERVED = ['.env', 'addons', 'themes', 'storage'];

    public function __construct(
        private readonly string $root,
        private readonly string $backupDirectory
    ) {
        $rootReal = realpath($root);
        if ($rootReal === false || !is_dir($rootReal) || is_link($root)) {
            throw new RuntimeException('Update root directory is unavailable or unsafe.');
        }
        if (is_link($backupDirectory)) {
            throw new RuntimeException('Update snapshot directory must not be a symbolic link.');
        }
        if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0700, true) && !is_dir($backupDirectory)) {
            throw new RuntimeException('Unable to create update snapshot directory.');
        }
        $backupReal = realpath($backupDirectory);
        if ($backupReal === false || !$this->isWithin($backupReal, $rootReal)) {
            throw new RuntimeException('Update snapshots must be stored inside the application root.');
        }
    }

    public function snapshot(string $version): string
    {
        $root = realpath($this->root);
        $backupRoot = realpath($this->backupDirectory);
        if ($root === false || $backupRoot === false) {
            throw new RuntimeException('Update snapshot paths are unavailable.');
        }

        $safeVersion = preg_replace('/[^a-z0-9.-]/i', '-', $version);
        $name = 'pre-update-' . $safeVersion . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5));
        $stage = $backupRoot . DIRECTORY_SEPARATOR . '.snapshot-stage-' . bin2hex(random_bytes(8));
        $target = $backupRoot . DIRECTORY_SEPARATOR . $name;
        if (!mkdir($stage, 0700)) {
            throw new RuntimeException('Unable to create update snapshot staging directory.');
        }

        $entries = [];
        try {
            foreach (self::PRESERVED as $preserved) {
                $source = $root . DIRECTORY_SEPARATOR . $preserved;
                $destination = $stage . DIRECTORY_SEPARATOR . $preserved;
                if (is_link($source)) {
                    throw new RuntimeException('Update snapshots cannot include symbolic links: ' . $preserved);
                }
                if ($preserved === '.env') {
                    if (is_file($source)) {
                        $this->copyFile($source, $destination);
                        $entries[$preserved] = 'file';
                    } elseif (file_exists($source)) {
                        throw new RuntimeException('.env must be a regular file.');
                    } else {
                        $entries[$preserved] = 'missing';
                    }
                } else {
                    if (is_dir($source)) {
                        $excluded = $preserved === 'storage' ? [$backupRoot] : [];
                        $this->copyDirectory($source, $destination, $excluded);
                        $entries[$preserved] = 'directory';
                    } elseif (file_exists($source)) {
                        throw new RuntimeException('Expected an update directory but found another file type: ' . $preserved);
                    } else {
                        $entries[$preserved] = 'missing';
                    }
                }
            }

            $manifest = [
                'version' => $version,
                'created_at' => gmdate(DATE_ATOM),
                'entries' => $entries,
            ];
            $encoded = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (file_put_contents($stage . DIRECTORY_SEPARATOR . 'manifest.json', $encoded, LOCK_EX) === false) {
                throw new RuntimeException('Unable to write update snapshot manifest.');
            }
            if (!rename($stage, $target)) {
                throw new RuntimeException('Unable to publish the completed update snapshot.');
            }
            return $target;
        } catch (\Throwable $exception) {
            if (is_dir($stage)) {
                try {
                    $this->removePath($stage);
                } catch (\Throwable $cleanupException) {
                    error_log('[AAF update snapshot] Staging cleanup failed: ' . $cleanupException->getMessage());
                }
            }
            throw $exception;
        }
    }

    public function rollback(string $snapshot): void
    {
        $root = realpath($this->root);
        $backupRoot = realpath($this->backupDirectory);
        $resolved = realpath($snapshot);
        if (is_link($snapshot) || $root === false || $backupRoot === false || $resolved === false
            || !$this->isWithin($resolved, $backupRoot) || !is_dir($resolved)) {
            throw new RuntimeException('Snapshot is outside the update backup directory.');
        }

        $manifestPath = $resolved . DIRECTORY_SEPARATOR . 'manifest.json';
        if (is_link($manifestPath) || !is_file($manifestPath)) {
            throw new RuntimeException('Update snapshot manifest is missing or unsafe.');
        }
        try {
            $manifest = json_decode((string) file_get_contents($manifestPath), true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new RuntimeException('Update snapshot manifest is invalid.', 0, $exception);
        }
        if (!is_array($manifest) || !is_string($manifest['version'] ?? null)) {
            throw new RuntimeException('Update snapshot manifest is invalid.');
        }
        $entries = is_array($manifest['entries'] ?? null) ? $manifest['entries'] : [];

        $stage = $root . DIRECTORY_SEPARATOR . '.update-rollback-stage-' . bin2hex(random_bytes(8));
        $backup = $root . DIRECTORY_SEPARATOR . '.update-rollback-backup-' . bin2hex(random_bytes(8));
        if (!mkdir($stage, 0700) || !mkdir($backup, 0700)) {
            if (is_dir($stage)) $this->removePath($stage);
            if (is_dir($backup)) $this->removePath($backup);
            throw new RuntimeException('Unable to create update rollback staging directories.');
        }

        $moved = [];
        $published = [];
        try {
            foreach (self::PRESERVED as $preserved) {
                $source = $resolved . DIRECTORY_SEPARATOR . $preserved;
                $destination = $stage . DIRECTORY_SEPARATOR . $preserved;
                $type = $entries[$preserved] ?? (is_dir($source) ? 'directory' : (is_file($source) ? 'file' : 'missing'));
                $allowedTypes = $preserved === '.env' ? ['file', 'missing'] : ['directory', 'missing'];
                if (!in_array($type, $allowedTypes, true)) {
                    throw new RuntimeException('Update snapshot contains an invalid entry type: ' . $preserved);
                }
                if ($type === 'missing') {
                    continue;
                }
                if ($type === 'directory') {
                    $this->copyDirectory($source, $destination);
                } else {
                    $this->copyFile($source, $destination);
                }
            }

            // The snapshot tree intentionally excludes its own history from
            // the storage copy. Overlay the current history into staged
            // storage so rollback never deletes the snapshot being restored.
            $backupRelative = substr($backupRoot, strlen(rtrim($root, DIRECTORY_SEPARATOR)) + 1);
            $historyDestination = $stage . DIRECTORY_SEPARATOR . $backupRelative;
            if (is_dir($backupRoot)) {
                if (file_exists($historyDestination) || is_link($historyDestination)) {
                    $this->removePath($historyDestination);
                }
                $historyParent = dirname($historyDestination);
                if (!is_dir($historyParent) && !mkdir($historyParent, 0700, true) && !is_dir($historyParent)) {
                    throw new RuntimeException('Unable to prepare update snapshot history directory.');
                }
                $this->copyDirectory($backupRoot, $historyDestination);
            }

            foreach (self::PRESERVED as $preserved) {
                $current = $root . DIRECTORY_SEPARATOR . $preserved;
                if (is_link($current)) {
                    throw new RuntimeException('Current update target is a symbolic link: ' . $preserved);
                }
                if ($preserved === '.env' ? is_dir($current) : (file_exists($current) && !is_dir($current))) {
                    throw new RuntimeException('Current update target has an unexpected file type: ' . $preserved);
                }
                if (file_exists($current)) {
                    $backupTarget = $backup . DIRECTORY_SEPARATOR . $preserved;
                    if (!rename($current, $backupTarget)) {
                        throw new RuntimeException('Unable to preserve current update target: ' . $preserved);
                    }
                    $moved[] = $preserved;
                }
            }

            foreach (self::PRESERVED as $preserved) {
                $staged = $stage . DIRECTORY_SEPARATOR . $preserved;
                if (file_exists($staged)) {
                    $destination = $root . DIRECTORY_SEPARATOR . $preserved;
                    if (!rename($staged, $destination)) {
                        throw new RuntimeException('Unable to publish restored update target: ' . $preserved);
                    }
                    $published[] = $preserved;
                }
            }
        } catch (\Throwable $exception) {
            try {
                foreach (array_reverse($published) as $preserved) {
                    $this->removePath($root . DIRECTORY_SEPARATOR . $preserved);
                }
            } catch (\Throwable $cleanupException) {
                throw new RuntimeException(
                    'Update rollback failed; the previous files remain recoverable at: ' . $backup,
                    0,
                    $cleanupException
                );
            }
            foreach (array_reverse($moved) as $preserved) {
                $backupSource = $backup . DIRECTORY_SEPARATOR . $preserved;
                $destination = $root . DIRECTORY_SEPARATOR . $preserved;
                if (file_exists($backupSource) && !rename($backupSource, $destination)) {
                    throw new RuntimeException(
                        'Update rollback failed and the previous files remain recoverable at: ' . $backup,
                        0,
                        $exception
                    );
                }
            }
            throw $exception;
        } finally {
            if (is_dir($stage)) {
                try {
                    $this->removePath($stage);
                } catch (\Throwable $cleanupException) {
                    error_log('[AAF update rollback] Staging cleanup failed: ' . $cleanupException->getMessage());
                }
            }
            if (is_dir($backup)) {
                $remaining = scandir($backup);
                if (is_array($remaining) && array_diff($remaining, ['.', '..']) === []) {
                    try {
                        $this->removePath($backup);
                    } catch (\Throwable $cleanupException) {
                        error_log('[AAF update rollback] Empty backup cleanup failed: ' . $cleanupException->getMessage());
                    }
                }
            }
        }

        try {
            $this->removePath($backup);
        } catch (\Throwable $cleanupException) {
            // The restored version is live. Retain the hidden previous tree
            // for manual recovery if cleanup cannot complete.
            error_log('[AAF update rollback] Previous tree cleanup failed: ' . $cleanupException->getMessage());
        }
    }

    private function copyFile(string $source, string $target): void
    {
        if (is_link($source) || !is_file($source)) {
            throw new RuntimeException('Update snapshot source file is missing or unsafe.');
        }
        $parent = dirname($target);
        if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
            throw new RuntimeException('Unable to create update snapshot parent directory.');
        }
        if (!copy($source, $target)) {
            throw new RuntimeException('Unable to copy update snapshot file.');
        }
    }

    /** @param list<string> $excludedPaths */
    private function copyDirectory(string $source, string $target, array $excludedPaths = []): void
    {
        if (is_link($source) || !is_dir($source)) {
            throw new RuntimeException('Update snapshot source directory is missing or unsafe.');
        }
        $sourceReal = realpath($source);
        if ($sourceReal === false) {
            throw new RuntimeException('Unable to resolve update snapshot source directory.');
        }
        $excluded = [];
        foreach ($excludedPaths as $excludedPath) {
            if (is_link($excludedPath)) {
                throw new RuntimeException('Update snapshot exclusion path cannot be a symbolic link.');
            }
            $excludedReal = realpath($excludedPath);
            if ($excludedReal !== false && $this->isWithin($excludedReal, $sourceReal)) {
                $excluded[] = substr($excludedReal, strlen(rtrim($sourceReal, DIRECTORY_SEPARATOR)) + 1);
            }
        }

        if (!is_dir($target) && !mkdir($target, 0700, true) && !is_dir($target)) {
            throw new RuntimeException('Unable to create update snapshot directory.');
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceReal, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw new RuntimeException('Update snapshots cannot contain symbolic links.');
            }
            $relative = substr((string) $item->getPathname(), strlen(rtrim($sourceReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR));
            $skip = false;
            foreach ($excluded as $excludedRelative) {
                if ($relative === $excludedRelative || str_starts_with($relative, rtrim($excludedRelative, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            $destination = rtrim($target, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
            if ($item->isDir()) {
                if (!is_dir($destination) && !mkdir($destination, 0700, true) && !is_dir($destination)) {
                    throw new RuntimeException('Unable to create update snapshot subdirectory.');
                }
            } elseif ($item->isFile()) {
                $this->copyFile((string) $item->getPathname(), $destination);
            } else {
                throw new RuntimeException('Update snapshots support only regular files and directories.');
            }
        }
    }

    private function removePath(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            if (!unlink($path)) {
                throw new RuntimeException('Unable to remove update rollback file.');
            }
            return;
        }
        if (!is_dir($path)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $itemPath = (string) $item->getPathname();
            if ($item->isLink() || !$item->isDir()) {
                if (!unlink($itemPath)) {
                    throw new RuntimeException('Unable to remove update rollback file.');
                }
            } elseif (!rmdir($itemPath)) {
                throw new RuntimeException('Unable to remove update rollback directory.');
            }
        }
        if (!rmdir($path)) {
            throw new RuntimeException('Unable to remove update rollback root.');
        }
    }

    private function isWithin(string $path, string $parent): bool
    {
        $separator = DIRECTORY_SEPARATOR;
        $parent = rtrim($parent, $separator);
        return $path === $parent || str_starts_with($path, $parent . $separator);
    }
}
