<?php

declare(strict_types=1);

namespace App\Services;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use RuntimeException;

final class SafeCleanupService
{
    private const RETENTION_DAYS = 7;
    private const MAX_SCAN_FILES = 10000;
    private const MAX_DELETE_FILES = 1000;

    private string $storage;
    private string $cacheRoot;

    public function __construct(string $projectRoot)
    {
        $this->storage = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'storage';
        if (is_link($this->storage) || !is_dir($this->storage) || realpath($this->storage) !== $this->storage) {
            throw new RuntimeException('Trusted storage directory is unavailable.');
        }
        $this->cacheRoot = $this->storage . '/cache';
    }

    public function preview(): array
    {
        $cutoff = time() - (self::RETENTION_DAYS * 86400);
        if (!is_dir($this->cacheRoot)) return ['files'=>0,'bytes'=>0,'cutoff'=>$cutoff,'retention_days'=>self::RETENTION_DAYS,'truncated'=>false];
        if (is_link($this->cacheRoot)) throw new RuntimeException('Cache root cannot be a symbolic link.');
        $root = realpath($this->cacheRoot);
        if ($root === false || !str_starts_with($root, rtrim($this->storage, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Cache path is outside approved storage.');
        }
        $files = 0; $bytes = 0; $truncated = false;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $item) {
            if ($files >= self::MAX_SCAN_FILES) { $truncated = true; break; }
            if (!$item->isFile() || $item->isLink()) continue;
            $path = $item->getPathname();
            if (!preg_match('/\\.(?:cache|tmp)$/i', $path)) continue;
            $real = realpath($path);
            if ($real === false || !str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                || is_link($path)) continue;
            $mtime = (int)@filemtime($real);
            if ($mtime > 0 && $mtime <= $cutoff) { $files++; $bytes += (int)@filesize($real); }
        }
        return ['files'=>$files,'bytes'=>$bytes,'cutoff'=>$cutoff,'retention_days'=>self::RETENTION_DAYS,'truncated'=>$truncated];
    }

    public function clean(): array
    {
        $lockPath = $this->storage . '/cleanup.lock';
        if (is_link($lockPath)) throw new RuntimeException('Cleanup lock path is unsafe.');
        $lock = @fopen($lockPath, 'c');
        if (!is_resource($lock)) throw new RuntimeException('Cleanup lock could not be opened.');
        @chmod($lockPath, 0600);
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Another cleanup operation is already running.');
            $preview = $this->preview();
            if (!is_dir($this->cacheRoot) || is_link($this->cacheRoot)) return $preview + ['deleted'=>0,'deleted_bytes'=>0];
            $root = realpath($this->cacheRoot);
            if ($root === false) return $preview + ['deleted'=>0,'deleted_bytes'=>0];
            $cutoff = (int)$preview['cutoff'];
            $deleted = 0; $deletedBytes = 0;
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $item) {
                if ($deleted >= self::MAX_DELETE_FILES) break;
                if (!$item->isFile() || $item->isLink()) continue;
                $path = $item->getPathname();
                if (!preg_match('/\\.(?:cache|tmp)$/i', $path)) continue;
                $real = realpath($path);
                if ($real === false || !str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || is_link($path)) continue;
                $mtime = (int)@filemtime($real);
                if ($mtime < 1 || $mtime > $cutoff) continue;
                $size = (int)@filesize($real);
                if (@unlink($real)) { $deleted++; $deletedBytes += $size; }
            }
            return $preview + ['deleted'=>$deleted,'deleted_bytes'=>$deletedBytes,'truncated'=>$preview['truncated'] || $deleted >= self::MAX_DELETE_FILES];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
