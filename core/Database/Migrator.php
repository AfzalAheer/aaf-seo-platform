<?php

declare(strict_types=1);

namespace AAF\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Applies trusted application migrations with checksums and serialized runs.
 * Migration files belong to this application and are never loaded from uploaded packages.
 *
 * the reference SEO Tools v4 package's manual SQL upgrade process was studied as a reference.
 * AAF maintains its own migration format and records; no the reference product migration code
 * or schema is copied.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $directory
    ) {
    }

    /** @return list<string> */
    public function migrate(): array
    {
        $directory = realpath($this->directory);
        if ($directory === false || !is_dir($directory) || is_link($this->directory)) {
            throw new RuntimeException('Migration directory is unavailable or unsafe.');
        }

        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->createTrackingTables($driver);

        $lock = $this->acquireLock($driver, $directory);
        $sqliteTransaction = $lock['sqlite_transaction'];
        $ran = [];

        try {
            $this->ensureChecksumColumn($driver);
            $failed = $this->pdo->query('SELECT id, error_message FROM migration_failures ORDER BY failed_at')->fetchAll(PDO::FETCH_ASSOC);
            if ($failed !== []) {
                $first = $failed[0];
                throw new RuntimeException(
                    'Migration ' . (string) $first['id'] . ' previously failed. Inspect migration_failures, repair the database, then clear that failure record before retrying.'
                );
            }

            $files = glob($directory . DIRECTORY_SEPARATOR . '*.php') ?: [];
            sort($files, SORT_STRING);
            $fileMap = [];
            foreach ($files as $file) {
                if (is_link($file)) {
                    throw new RuntimeException('Migration files cannot be symbolic links: ' . basename($file));
                }
                $resolved = realpath($file);
                if ($resolved === false || !$this->isWithin($resolved, $directory)) {
                    throw new RuntimeException('Migration file resolves outside the migration directory.');
                }
                $id = basename($file, '.php');
                if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,189}$/', $id)) {
                    throw new RuntimeException('Invalid migration filename: ' . basename($file));
                }
                $checksum = hash_file('sha256', $resolved);
                if (!is_string($checksum) || strlen($checksum) !== 64) {
                    throw new RuntimeException('Unable to calculate migration checksum: ' . $id);
                }
                $fileMap[$id] = ['path' => $resolved, 'checksum' => $checksum];
            }

            $appliedRows = $this->pdo->query('SELECT id, checksum FROM migrations')->fetchAll(PDO::FETCH_ASSOC);
            $applied = [];
            foreach ($appliedRows as $row) {
                $id = (string) $row['id'];
                if (!isset($fileMap[$id])) {
                    throw new RuntimeException('Applied migration source is missing from this release: ' . $id);
                }
                $storedChecksum = $row['checksum'] ?? null;
                $currentChecksum = $fileMap[$id]['checksum'];
                if (!is_string($storedChecksum) || $storedChecksum === '') {
                    // Legacy rows have no historical checksum. This is a
                    // first-observed baseline, not proof of the old file.
                    $statement = $this->pdo->prepare(
                        'UPDATE migrations SET checksum = ? WHERE id = ? AND (checksum IS NULL OR checksum = \'\')'
                    );
                    $statement->execute([$currentChecksum, $id]);
                    $storedChecksum = $currentChecksum;
                }
                if (!hash_equals($storedChecksum, $currentChecksum)) {
                    throw new RuntimeException('Applied migration was modified after execution: ' . $id);
                }
                $applied[$id] = true;
            }

            foreach ($fileMap as $id => $fileInfo) {
                if (isset($applied[$id])) {
                    continue;
                }

                $migration = require $fileInfo['path'];
                if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                    throw new RuntimeException('Invalid migration: ' . $id);
                }

                try {
                    ($migration['up'])($this->pdo);
                    $statement = $this->pdo->prepare('INSERT INTO migrations (id, checksum) VALUES (?, ?)');
                    $statement->execute([$id, $fileInfo['checksum']]);
                    $this->pdo->prepare('DELETE FROM migration_failures WHERE id = ?')->execute([$id]);
                    $ran[] = $id;
                } catch (Throwable $exception) {
                    if ($driver === 'mysql') {
                        $this->recordFailure($id, $fileInfo['checksum'], $exception);
                        throw new RuntimeException(
                            'Migration failed. MySQL DDL may have partially applied; inspect migration_failures and repair before retrying: ' . $id,
                            0,
                            $exception
                        );
                    }
                    throw $exception;
                }
            }

            if ($sqliteTransaction && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
            return $ran;
        } catch (Throwable $exception) {
            if ($sqliteTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        } finally {
            $this->releaseLock($lock, $driver);
        }
    }

    private function createTrackingTables(string $driver): void
    {
        if ($driver === 'mysql') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id VARCHAR(190) PRIMARY KEY,
                    checksum CHAR(64) NULL,
                    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migration_failures (
                    id VARCHAR(190) PRIMARY KEY,
                    checksum CHAR(64) NOT NULL,
                    error_message TEXT NOT NULL,
                    failed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id VARCHAR(190) PRIMARY KEY,
                checksum CHAR(64) NULL,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migration_failures (
                id VARCHAR(190) PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                error_message TEXT NOT NULL,
                failed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    private function ensureChecksumColumn(string $driver): void
    {
        if ($driver === 'mysql') {
            $columns = $this->pdo->query("SHOW COLUMNS FROM migrations LIKE 'checksum'")->fetchAll(PDO::FETCH_ASSOC);
            if ($columns === []) {
                $this->pdo->exec('ALTER TABLE migrations ADD COLUMN checksum CHAR(64) NULL AFTER id');
            }
            return;
        }

        if ($driver === 'sqlite') {
            $columns = $this->pdo->query('PRAGMA table_info(migrations)')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $column) {
                if (($column['name'] ?? '') === 'checksum') {
                    return;
                }
            }
            $this->pdo->exec('ALTER TABLE migrations ADD COLUMN checksum CHAR(64) NULL');
            return;
        }

        try {
            $this->pdo->query('SELECT checksum FROM migrations LIMIT 0');
        } catch (\PDOException) {
            $this->pdo->exec('ALTER TABLE migrations ADD COLUMN checksum CHAR(64) NULL');
        }
    }

    /**
     * @return array{handle:resource|null, sqlite_transaction:bool, mysql_lock:string|null}
     */
    private function acquireLock(string $driver, string $directory): array
    {
        if ($driver === 'mysql') {
            $databaseName = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
            if ($databaseName === '') {
                throw new RuntimeException('Unable to determine the database name for migration locking.');
            }
            $lockName = 'aaf_migrator_' . substr(hash('sha256', $databaseName), 0, 32);
            $statement = $this->pdo->prepare('SELECT GET_LOCK(?, 15)');
            $statement->execute([$lockName]);
            if ((int) $statement->fetchColumn() !== 1) {
                throw new RuntimeException('Another migration process is active or the migration lock timed out.');
            }
            return ['handle' => null, 'sqlite_transaction' => false, 'mysql_lock' => $lockName];
        }

        if ($driver === 'sqlite') {
            if ($this->pdo->inTransaction()) {
                throw new RuntimeException('Migrations cannot run inside an existing database transaction.');
            }
            $databaseList = $this->pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC);
            $databasePath = (string) ($databaseList[0]['file'] ?? '');
            $lockIdentity = $databasePath !== '' ? $databasePath : 'memory:' . spl_object_id($this->pdo);
            $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aaf-migrator-sqlite-' . hash('sha256', $lockIdentity) . '.lock';
            $handle = $this->openFileLock($lockPath);
            try {
                $this->pdo->beginTransaction();
            } catch (Throwable $exception) {
                flock($handle, LOCK_UN);
                fclose($handle);
                throw $exception;
            }
            return ['handle' => $handle, 'sqlite_transaction' => true, 'mysql_lock' => null];
        }

        $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aaf-migrator-' . hash('sha256', $directory) . '.lock';
        $handle = $this->openFileLock($lockPath);
        return ['handle' => $handle, 'sqlite_transaction' => false, 'mysql_lock' => null];
    }

    /** @return resource */
    private function openFileLock(string $lockPath)
    {
        $handle = fopen($lockPath, 'c');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            throw new RuntimeException('Unable to acquire the migration process lock.');
        }
        return $handle;
    }

    /** @param array{handle:resource|null, sqlite_transaction:bool, mysql_lock:string|null} $lock */
    private function releaseLock(array $lock, string $driver): void
    {
        if ($lock['mysql_lock'] !== null) {
            try {
                $statement = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
                $statement->execute([$lock['mysql_lock']]);
            } catch (Throwable $exception) {
                error_log('[AAF migrator] Unable to release MySQL advisory lock: ' . $exception->getMessage());
            }
        }
        if (is_resource($lock['handle'])) {
            flock($lock['handle'], LOCK_UN);
            fclose($lock['handle']);
        }
    }

    private function recordFailure(string $id, string $checksum, Throwable $exception): void
    {
        $message = substr($exception->getMessage(), 0, 4000);
        $statement = $this->pdo->prepare(
            'INSERT INTO migration_failures (id, checksum, error_message) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE checksum = VALUES(checksum), error_message = VALUES(error_message), failed_at = CURRENT_TIMESTAMP'
        );
        try {
            $statement->execute([$id, $checksum, $message]);
        } catch (Throwable $recordException) {
            error_log('[AAF migrator] Failed to record migration failure: ' . $recordException->getMessage());
        }
    }

    private function isWithin(string $path, string $parent): bool
    {
        $parent = rtrim($parent, DIRECTORY_SEPARATOR);
        return $path === $parent || str_starts_with($path, $parent . DIRECTORY_SEPARATOR);
    }
}
