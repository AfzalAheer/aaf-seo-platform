<?php

/**
 * core/Addons/AddonManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Addons;

use PDO;
use RuntimeException;
use ZipArchive;

/**
 * AddonManager class implementation.
 *
 * Reference study: the reference SEO Tools v4 package's add-on workflow was inspected in
 * Upload/admin/controllers/manage-addons.php and process-addon.php. That
 * implementation extracts ZIP/ZIPX/ADDONPK packages and executes install.php
 * with application privileges. AAF deliberately uses signed manifests,
 * constrained metadata, and the ServiceProvider contract instead; no the reference product
 * implementation code is copied into this framework.
 */
final class AddonManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(
        private readonly string $addonsDirectory,
        private readonly ManifestValidator $validator,
        private readonly SnapshotRollback $rollback,
        private readonly SignatureVerifier $signatureVerifier,
        private readonly TrustedKeyring|array|string|null $addonTrustedKeys
    ) {
        if (!is_dir($addonsDirectory)) {
            mkdir($addonsDirectory, 0700, true);
        }
    }

    /**
     * Execute the inspectZip operation.
     *
     * @return mixed
     */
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
        $seenPaths = [];
        $fileHashes = [];
        $expandedBytes = 0;
        if ($zip->numFiles < 1 || $zip->numFiles > 2000) {
            $zip->close();
            throw new RuntimeException('Addon ZIP contains an unsupported number of entries.');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            $normalizedName = rtrim($name, '/');
            $segments = explode('/', $normalizedName);
            $pathKey = strtolower($normalizedName);
            if ($name === '' || $normalizedName === '' || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)
                || str_contains($name, "\0") || str_contains($name, '//')
                || in_array('', $segments, true) || in_array('..', $segments, true) || in_array('.', $segments, true)
                || isset($seenPaths[$pathKey])) {
                $zip->close();
                throw new RuntimeException('Addon ZIP contains unsafe or duplicate paths.');
            }
            $seenPaths[$pathKey] = true;
            $stat = $zip->statIndex($i);
            $expandedBytes += (int) ($stat['size'] ?? 0);
            if ($expandedBytes > 100 * 1024 * 1024) {
                $zip->close();
                throw new RuntimeException('Addon ZIP expands beyond the 100 MB safety limit.');
            }
            $opsys = 0;
            $attributes = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                $mode = ($attributes >> 16) & 0170000;
                if ($mode === 0120000) {
                    $zip->close();
                    throw new RuntimeException('Addon ZIP symlinks are not allowed.');
                }
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            if (preg_match('#(^|/)addon\\.json$#', $name)) {
                if ($manifestName !== null) {
                    $zip->close();
                    throw new RuntimeException('Addon ZIP must contain exactly one addon.json manifest.');
                }
                $manifestName = $name;
                continue;
            }

            $stream = $zip->getStream($name);
            if ($stream === false) {
                $zip->close();
                throw new RuntimeException('Unable to read an add-on archive entry.');
            }
            $hash = hash_init('sha256');
            while (!feof($stream)) {
                $chunk = fread($stream, 1024 * 1024);
                if ($chunk === false) {
                    fclose($stream);
                    $zip->close();
                    throw new RuntimeException('Unable to verify an add-on archive entry.');
                }
                hash_update($hash, $chunk);
            }
            fclose($stream);
            $fileHashes[$name] = hash_final($hash);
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
        if (!$this->signatureVerifier->verifyManifest($manifest, $fileHashes, $this->addonTrustedKeys)) {
            throw new RuntimeException('Add-on signature or file integrity verification failed. Only packages signed by the trusted AAF publisher are accepted.');
        }
        return $this->validator->validate($manifest);
    }

    /**
     * Execute the install operation.
     *
     * @return mixed
     */
    public function install(string $zipPath): array
    {
        $addonsRoot = realpath($this->addonsDirectory);
        if ($addonsRoot === false || !is_dir($addonsRoot) || is_link($this->addonsDirectory)) {
            throw new RuntimeException('Add-ons directory is unavailable or unsafe.');
        }

        // Work from a private copy so inspection and extraction use the same
        // package bytes, then publish the verified tree with a same-filesystem
        // rename instead of deleting the live add-on before extraction.
        $workDirectory = $addonsRoot . DIRECTORY_SEPARATOR . '.install-' . bin2hex(random_bytes(8));
        if (!mkdir($workDirectory, 0700)) {
            throw new RuntimeException('Unable to create private add-on staging directory.');
        }

        $target = null;
        $backup = null;
        try {
            $packageCopy = $workDirectory . DIRECTORY_SEPARATOR . 'package.zip';
            if (!copy($zipPath, $packageCopy)) {
                throw new RuntimeException('Unable to stage uploaded add-on package.');
            }
            chmod($packageCopy, 0600);

            $manifest = $this->inspectZip($packageCopy);
            $slug = (string) $manifest['slug'];
            $target = $addonsRoot . DIRECTORY_SEPARATOR . $slug;
            if (is_link($target)) {
                throw new RuntimeException('Installed add-on target must not be a symbolic link.');
            }
            if (file_exists($target) && !is_dir($target)) {
                throw new RuntimeException('Installed add-on target exists but is not a directory.');
            }

            $payload = $workDirectory . DIRECTORY_SEPARATOR . 'payload';
            if (!mkdir($payload, 0700)) {
                throw new RuntimeException('Unable to create add-on extraction directory.');
            }

            $zip = new ZipArchive();
            if ($zip->open($packageCopy) !== true) {
                throw new RuntimeException('Addon ZIP cannot be opened.');
            }
            try {
                if (!$zip->extractTo($payload)) {
                    throw new RuntimeException('Unable to extract add-on package into staging.');
                }
            } finally {
                $zip->close();
            }

            $manifestPath = $payload . DIRECTORY_SEPARATOR . 'addon.json';
            $nested = glob($payload . DIRECTORY_SEPARATOR . '*/addon.json') ?: [];
            if (!is_file($manifestPath) && count($nested) === 1) {
                $nestedRoot = dirname($nested[0]);
                $this->moveDirectoryContents($nestedRoot, $payload);
                $this->removeDirectory($nestedRoot);
            }
            if (!is_file($manifestPath)) {
                throw new RuntimeException('Installed addon manifest is missing.');
            }

            $installed = json_decode((string) file_get_contents($manifestPath), true);
            if (!is_array($installed)) {
                throw new RuntimeException('Installed addon manifest is invalid.');
            }
            $installed = $this->validator->validate($installed);
            if (($installed['slug'] ?? null) !== $slug) {
                throw new RuntimeException('Installed addon slug does not match archive manifest.');
            }
            $this->assertInstalledIntegrity($payload);

            // Keep a user-restorable snapshot and an atomic rename backup.
            $snapshot = is_dir($target) ? $this->rollback->snapshot($slug, $target) : null;
            if (file_exists($target)) {
                $backup = $addonsRoot . DIRECTORY_SEPARATOR . '.previous-' . $slug . '-' . bin2hex(random_bytes(6));
                if (!rename($target, $backup)) {
                    throw new RuntimeException('Unable to move the previous add-on into rollback staging.');
                }
            }

            if (!rename($payload, $target)) {
                if ($backup !== null && is_dir($backup) && !file_exists($target)) {
                    if (!rename($backup, $target)) {
                        error_log('[AAF addon install] Failed to restore atomic backup: ' . $backup);
                    } else {
                        $backup = null;
                    }
                }
                throw new RuntimeException('Unable to atomically publish the verified add-on.');
            }

            if ($backup !== null && is_dir($backup)) {
                try {
                    $this->removeDirectory($backup);
                } catch (\Throwable $cleanupException) {
                    // The new verified add-on is already live. Keep the hidden
                    // backup for manual recovery rather than report a false
                    // installation failure after publication.
                    error_log('[AAF addon install] Previous add-on cleanup failed: ' . $cleanupException->getMessage());
                }
            }

            return ['manifest' => $manifest, 'snapshot' => $snapshot];
        } finally {
            if (is_dir($workDirectory)) {
                try {
                    $this->removeDirectory($workDirectory);
                } catch (\Throwable $cleanupException) {
                    error_log('[AAF addon install] Staging cleanup failed: ' . $cleanupException->getMessage());
                }
            }
        }
    }

    /**
     * Execute the available operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the migrate operation.
     *
     * @return mixed
     */
    public function migrate(string $slug, PDO $pdo): array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException('Invalid addon slug.');
        }
        $target = rtrim($this->addonsDirectory, '/') . '/' . $slug;
        if (!is_dir($target)) {
            throw new RuntimeException('Addon is not installed.');
        }
        $manifest = $this->assertInstalledIntegrity($target);
        if (!in_array('migrations', (array) ($manifest['permissions'] ?? []), true)) {
            throw new RuntimeException('Addon has not been granted the migrations capability.');
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            id VARCHAR(190) PRIMARY KEY,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $applied = $pdo->query('SELECT id FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $ran = [];
        $files = glob(rtrim($target, '/') . '/migrations/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $id = $slug . ':' . basename($file, '.php');
            if (in_array($id, $applied, true)) {
                continue;
            }
            $migration = require $file;
            if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                throw new RuntimeException('Invalid addon migration: ' . $file);
            }
            ($migration['up'])($pdo);
            $statement = $pdo->prepare('INSERT INTO migrations (id) VALUES (?)');
            $statement->execute([$id]);
            $ran[] = $id;
        }
        return $ran;
    }

    /**
     * Execute the activate operation.
     *
     * @return mixed
     */
    public function activate(string $slug, bool $active = true): void
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException('Invalid addon slug.');
        }
        $target = rtrim($this->addonsDirectory, '/') . '/' . $slug;
        if (!is_dir($target)) {
            throw new RuntimeException('Addon is not installed.');
        }
        $marker = $target . '/.active';
        if ($active) {
            $this->assertInstalledIntegrity($target);
            if (file_put_contents($marker, '1', LOCK_EX) === false) {
                throw new RuntimeException('Unable to activate add-on.');
            }
        } elseif (is_file($marker)) {
            unlink($marker);
        }
    }

    /**
     * Execute the uninstall operation.
     *
     * @return mixed
     */
    public function uninstall(string $slug, ?PDO $pdo = null): void
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException('Invalid addon slug.');
        }
        $target = rtrim($this->addonsDirectory, '/') . '/' . $slug;
        if (!is_dir($target)) {
            throw new RuntimeException('Addon is not installed.');
        }
        if ($pdo instanceof PDO) {
            $manifest = $this->assertInstalledIntegrity($target);
            if (!in_array('migrations', (array) ($manifest['permissions'] ?? []), true)) {
                throw new RuntimeException('Addon has not been granted the migrations capability.');
            }
            $files = glob(rtrim($target, '/') . '/migrations/*.php') ?: [];
            rsort($files);
            foreach ($files as $file) {
                $migration = require $file;
                if (is_array($migration) && isset($migration['down']) && is_callable($migration['down'])) {
                    ($migration['down'])($pdo);
                }
                $statement = $pdo->prepare('DELETE FROM migrations WHERE id = ?');
                $statement->execute([$slug . ':' . basename($file, '.php')]);
            }
        }
        $this->removeDirectory($target);
    }

    /**
     * Verify the complete installed tree before any add-on PHP is executed.
     *
     * @return array<string,mixed>
     */
    private function assertInstalledIntegrity(string $target): array
    {
        if (!$this->signatureVerifier->verifyInstalledDirectory($target, $this->addonTrustedKeys)) {
            throw new RuntimeException('Installed add-on signature or file integrity verification failed.');
        }
        try {
            $manifest = json_decode(
                (string) file_get_contents($target . DIRECTORY_SEPARATOR . 'addon.json'),
                true,
                64,
                JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $exception) {
            throw new RuntimeException('Installed add-on manifest is invalid.', 0, $exception);
        }
        if (!is_array($manifest)) {
            throw new RuntimeException('Installed add-on manifest is invalid.');
        }
        return $manifest;
    }

    /**
     * Execute the moveDirectoryContents operation.
     *
     * @return mixed
     */
    private function moveDirectoryContents(string $source, string $target): void
    {
        $items = scandir($source);
        if ($items === false) {
            throw new RuntimeException('Unable to read nested add-on package directory.');
        }
        foreach ($items as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $item = rtrim($source, '/') . '/' . $name;
            $destination = rtrim($target, '/') . '/' . $name;
            if (!rename($item, $destination)) {
                throw new RuntimeException('Unable to normalize nested add-on package layout.');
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
