<?php

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;
use ZipArchive;

final class AddonManager
{
    public function __construct(
        private readonly string $addonsDirectory,
        private readonly ManifestValidator $validator,
        private readonly SnapshotRollback $rollback
    ) {
        if (!is_dir($addonsDirectory)) {
            mkdir($addonsDirectory, 0700, true);
        }
    }

    public function inspectZip(string $zipPath): array
    {
        if (!is_file($zipPath) || filesize($zipPath) === false || filesize($zipPath) > 50 * 1024 * 1024) {
            throw new RuntimeException('Addon ZIP is missing or exceeds 50 MB.');
        }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP support is unavailable.');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Invalid addon ZIP.');
        }
        $manifestName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_starts_with($name, '/') || str_contains($name, '../') || str_contains($name, "\0")) {
                $zip->close();
                throw new RuntimeException('Addon ZIP contains unsafe paths.');
            }
            if (preg_match('#(^|/)addon\.json$#', $name)) {
                $manifestName ??= $name;
            }
        }
        if ($manifestName === null) {
            $zip->close();
            throw new RuntimeException('addon.json is required.');
        }
        $manifest = json_decode((string) $zip->getFromName($manifestName), true);
        $zip->close();
        if (!is_array($manifest)) {
            throw new RuntimeException('Invalid addon manifest.');
        }
        return $this->validator->validate($manifest);
    }

    public function install(string $zipPath): array
    {
        $manifest = $this->inspectZip($zipPath);
        $target = rtrim($this->addonsDirectory, '/') . '/' . $manifest['slug'];
        $snapshot = is_dir($target) ? $this->rollback->snapshot((string) $manifest['slug'], $target) : null;
        if (is_dir($target)) {
            $this->removeDirectory($target);
        }
        mkdir($target, 0700, true);
        try {
            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new RuntimeException('Addon ZIP cannot be opened.');
            }
            $zip->extractTo($target);
            $zip->close();
            $manifestPath = $target . '/addon.json';
            $nested = glob(rtrim($target, '/') . '/*/addon.json') ?: [];
            if (!is_file($manifestPath) && count($nested) === 1) {
                $nestedRoot = dirname($nested[0]);
                $this->moveDirectoryContents($nestedRoot, $target);
                $this->removeDirectory($nestedRoot);
            }
            if (!is_file($target . '/addon.json')) {
                throw new RuntimeException('Installed addon manifest is missing.');
            }
            $installed = json_decode((string) file_get_contents($target . '/addon.json'), true);
            if (!is_array($installed)) {
                throw new RuntimeException('Installed addon manifest is invalid.');
            }
            $installed = $this->validator->validate($installed);
            if (($installed['slug'] ?? null) !== ($manifest['slug'] ?? null)) {
                throw new RuntimeException('Installed addon slug does not match archive manifest.');
            }
        } catch (\Throwable $exception) {
            if ($snapshot !== null) {
                $this->rollback->rollback($snapshot, $target);
            } else {
                $this->removeDirectory($target);
            }
            throw $exception;
        }
        return ['manifest' => $manifest, 'snapshot' => $snapshot];
    }

    public function available(): array
    {
        $addons = [];
        foreach (glob(rtrim($this->addonsDirectory, '/') . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $manifestPath = $directory . '/addon.json';
            if (is_file($manifestPath)) {
                $manifest = json_decode((string) file_get_contents($manifestPath), true);
                if (is_array($manifest)) {
                    $addons[] = $manifest;
                }
            }
        }
        return $addons;
    }

    private function moveDirectoryContents(string $source, string $target): void
    {
        foreach (glob(rtrim($source, '/') . '/*') ?: [] as $item) {
            rename($item, rtrim($target, '/') . '/' . basename($item));
        }
    }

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
