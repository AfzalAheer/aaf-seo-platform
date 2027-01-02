<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use RuntimeException;
use Throwable;

/**
 * Local signed snapshots. Format v2 covers base tables and data only;
 * views, triggers, routines and events are deliberately out of scope.
 */
final class BackupController extends AdminControllerBase
{
    private const MAX_BYTES = 20971520;
    private const HEADER = '-- AAF BACKUP V2';
    private const END = '-- AAF:STATEMENT-END';

    /** Create a signed safety snapshot before a destructive database-editor operation. */
    public function createSafetySnapshotForDatabaseEditor(): void
    {
        $this->createSnapshot();
    }

    private function root(): string { return dirname(__DIR__, 3); }

    private function backupDir(): string
    {
        $storage = $this->root() . '/storage';
        if (is_link($storage) || !is_dir($storage) || realpath($storage) !== $storage) {
            throw new RuntimeException('Backup storage path is not trusted.');
        }
        $dir = $storage . '/backups';
        if (is_link($dir)) throw new RuntimeException('Backup directory must not be a symlink.');
        if (!is_dir($dir) && !mkdir($dir, 0700) && !is_dir($dir)) {
            throw new RuntimeException('Backup directory could not be created.');
        }
        if (realpath($dir) !== $dir) throw new RuntimeException('Backup directory path is not trusted.');
        @chmod($dir, 0700);
        return $dir;
    }

    private function signingKey(): string
    {
        $key = (string) (getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? $_SERVER['APP_KEY'] ?? ''));
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if (is_string($decoded) && $decoded !== '') $key = $decoded;
        }
        if (strlen($key) < 32) throw new RuntimeException('APP_KEY is required for signed backups.');
        return hash_hkdf('sha256', $key, 32, 'AAF database backup manifest v1');
    }

    private function manifestPath(string $file): string { return $file . '.manifest.json'; }

    private function verifiedManifest(string $file): ?array
    {
        if (is_link($file) || !is_file($file) || is_link($this->manifestPath($file))) return null;
        $raw = @file_get_contents($this->manifestPath($file));
        if (!is_string($raw)) return null;
        try { $m = json_decode($raw, true, 8, JSON_THROW_ON_ERROR); } catch (Throwable) { return null; }
        if (!is_array($m) || ($m['format'] ?? null) !== 2 || !is_string($m['sha256'] ?? null)
            || !is_int($m['bytes'] ?? null) || !is_string($m['created_at'] ?? null)
            || !is_string($m['signature'] ?? null)) return null;
        $size = filesize($file);
        $hash = hash_file('sha256', $file);
        if (!is_int($size) || $size !== $m['bytes'] || $size > self::MAX_BYTES
            || !is_string($hash) || !hash_equals($m['sha256'], $hash)) return null;
        $payload = implode("\n", ['2', $m['sha256'], (string) $m['bytes'], $m['created_at']]);
        return hash_equals(hash_hmac('sha256', $payload, $this->signingKey()), $m['signature']) ? $m : null;
    }

    /** @param resource $handle */
    private function writeChunk($handle, string $chunk): void
    {
        $position = ftell($handle);
        if (!is_int($position) || $position + strlen($chunk) > self::MAX_BYTES) {
            throw new RuntimeException('Backup exceeds the 20 MB initial safety limit.');
        }
        $offset = 0;
        while ($offset < strlen($chunk)) {
            $written = fwrite($handle, substr($chunk, $offset));
            if (!is_int($written) || $written < 1) throw new RuntimeException('Backup write failed.');
            $offset += $written;
        }
    }

    /** @param resource $handle */
    private function writeStatement($handle, string $sql): void
    {
        $this->writeChunk($handle, rtrim($sql, ";\r\n") . ";\n" . self::END . "\n");
    }

    private function createSnapshot(): string
    {
        $dir = $this->backupDir();
        $name = 'aaf-backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql';
        $final = $dir . '/' . $name;
        $temp = $dir . '/.' . $name . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $manifestTemp = $temp . '.manifest';
        $handle = @fopen($temp, 'x+b');
        if (!is_resource($handle)) throw new RuntimeException('Backup file could not be created.');
        @chmod($temp, 0600);
        try {
            $this->writeChunk($handle, self::HEADER . "\n");
            $tables = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            if (!$tables) throw new RuntimeException('Database tables could not be listed.');
            $tick = chr(96);
            while (($tableRow = $tables->fetch(\PDO::FETCH_NUM)) !== false) {
                $table = (string) ($tableRow[0] ?? '');
                if ($table === '' || str_contains($table, "\0")) continue;
                $quoted = $tick . str_replace($tick, $tick . $tick, $table) . $tick;
                $create = $this->pdo->query('SHOW CREATE TABLE ' . $quoted);
                $definition = $create ? $create->fetch(\PDO::FETCH_NUM) : false;
                if (!is_array($definition) || !isset($definition[1])) throw new RuntimeException('Table definition could not be read.');
                $this->writeStatement($handle, 'DROP TABLE IF EXISTS ' . $quoted);
                $this->writeStatement($handle, (string) $definition[1]);
                $bufferedAttribute = defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')
                    ? constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY') : null;
                $previousBuffered = $bufferedAttribute !== null ? $this->pdo->getAttribute($bufferedAttribute) : null;
                if ($bufferedAttribute !== null && !$this->pdo->setAttribute($bufferedAttribute, false)) {
                    throw new RuntimeException('Unbuffered database export could not be enabled.');
                }
                $rows = null;
                try {
                    $rows = $this->pdo->query('SELECT * FROM ' . $quoted);
                    if (!$rows) throw new RuntimeException('A database table could not be read.');
                    while (($row = $rows->fetch(\PDO::FETCH_NUM)) !== false) {
                        $values = [];
                        foreach ($row as $value) {
                            if ($value === null) { $values[] = 'NULL'; continue; }
                            $literal = $this->pdo->quote((string) $value);
                            if (!is_string($literal)) throw new RuntimeException('A database value could not be encoded.');
                            $values[] = $literal;
                        }
                        $this->writeStatement($handle, 'INSERT INTO ' . $quoted . ' VALUES (' . implode(',', $values) . ')');
                    }
                } finally {
                    if ($rows instanceof \PDOStatement) $rows->closeCursor();
                    if ($bufferedAttribute !== null && $previousBuffered !== null) {
                        $this->pdo->setAttribute($bufferedAttribute, $previousBuffered);
                    }
                }
            }
            $tables->closeCursor();
            if (!fflush($handle)) throw new RuntimeException('Backup flush failed.');
            if (function_exists('fsync')) @fsync($handle);
            fclose($handle);
            $handle = null;

            $hash = hash_file('sha256', $temp);
            $bytes = filesize($temp);
            if (!is_string($hash) || !is_int($bytes)) throw new RuntimeException('Backup hash failed.');
            $created = gmdate(DATE_ATOM);
            $payload = implode("\n", ['2', $hash, (string) $bytes, $created]);
            $manifest = json_encode([
                'format' => 2, 'sha256' => $hash, 'bytes' => $bytes, 'created_at' => $created,
                'signature' => hash_hmac('sha256', $payload, $this->signingKey()),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $mh = @fopen($manifestTemp, 'x+b');
            if (!is_resource($mh)) throw new RuntimeException('Manifest could not be created.');
            @chmod($manifestTemp, 0600);
            if (fwrite($mh, $manifest) !== strlen($manifest) || !fflush($mh)) {
                fclose($mh);
                throw new RuntimeException('Manifest could not be written.');
            }
            if (function_exists('fsync')) @fsync($mh);
            fclose($mh);

            // The SQL rename is the visibility marker; an orphan manifest is never listed.
            if (!rename($manifestTemp, $this->manifestPath($final))) throw new RuntimeException('Manifest publish failed.');
            if (!rename($temp, $final)) {
                @unlink($this->manifestPath($final));
                throw new RuntimeException('Backup publish failed.');
            }
            @chmod($final, 0600);
            return $name;
        } catch (Throwable $e) {
            if (is_resource($handle)) fclose($handle);
            @unlink($temp);
            @unlink($manifestTemp);
            throw $e;
        }
    }

    private function knownLocalUpload(string $path): ?string
    {
        if (is_link($path) || !is_file($path)) return null;
        $hash = hash_file('sha256', $path);
        if (!is_string($hash)) return null;
        foreach (glob($this->backupDir() . '/*.sql') ?: [] as $local) {
            $m = $this->verifiedManifest($local);
            if ($m !== null && hash_equals($m['sha256'], $hash)) return $local;
        }
        return null;
    }

    /** Stream one verified statement at a time; never retain the full SQL dump in memory. */
    private function statements(string $path): \Generator
    {
        $handle = fopen($path, 'rb');
        if (!is_resource($handle)) throw new RuntimeException('Backup could not be read.');
        try {
            if (trim((string) fgets($handle)) !== self::HEADER) throw new RuntimeException('Unsupported backup format.');
            $buffer = '';
            while (($line = fgets($handle)) !== false) {
                if (trim($line) === self::END) {
                    if (trim($buffer) !== '') yield trim($buffer);
                    $buffer = '';
                } else {
                    $buffer .= $line;
                    if (strlen($buffer) > self::MAX_BYTES) throw new RuntimeException('Backup statement exceeds the safety limit.');
                }
            }
            if (trim($buffer) !== '') throw new RuntimeException('Backup archive is incomplete.');
        } finally {
            fclose($handle);
        }
    }

    public function index(Request $request): Response
    {
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $backups = [];
        foreach (array_slice(array_reverse(glob($this->backupDir() . '/*.sql') ?: []), 0, 50) as $file) {
            $m = $this->verifiedManifest($file);
            $backups[] = [
                'name' => basename($file),
                'size' => number_format((int) filesize($file) / 1024, 1) . ' KB',
                'created' => gmdate('Y-m-d H:i:s', (int) filemtime($file)),
                'verified' => $m !== null,
                'sha256' => $m['sha256'] ?? '',
            ];
        }
        ob_start();
        include $this->root() . '/resources/views/admin/backups.php';
        return $this->html('Database Backups', 'backup', (string) ob_get_clean());
    }

    public function create(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        try {
            $name = $this->createSnapshot();
            $this->audit('create', 'backup');
            return (new Response())->header('Location', '/admin/backup?created=' . rawurlencode($name))->status(302)->body('');
        } catch (Throwable $e) {
            error_log('[AAF backup create] ' . $e->getMessage());
            return (new Response())->status(422)->json(['error' => 'Backup could not be created. Check server logs and storage capacity.']);
        }
    }

    public function download(Request $request): Response
    {
        $name = (string) $request->query('file', '');
        if (!preg_match('/^aaf-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{8}\.sql$/', $name)) {
            return (new Response())->status(404)->json(['error' => 'Backup not found.']);
        }
        $file = $this->backupDir() . '/' . $name;
        if ($this->verifiedManifest($file) === null) return (new Response())->status(409)->json(['error' => 'Backup integrity verification failed.']);
        $body = file_get_contents($file);
        if (!is_string($body)) return (new Response())->status(404)->json(['error' => 'Backup not found.']);
        $this->audit('download', 'backup');
        return (new Response())->header('Content-Type', 'application/sql')
            ->header('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->header('X-Content-Type-Options', 'nosniff')->body($body);
    }

    public function restore(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $upload = $_FILES['backup'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
            return (new Response())->status(422)->json(['error' => 'Choose a valid backup created by this server.']);
        }
        $path = $upload['tmp_name'];
        $size = filesize($path);
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) return (new Response())->status(413)->json(['error' => 'Backup exceeds the 20 MB initial safety limit.']);
        try {
            $trustedBackup = $this->knownLocalUpload($path);
            if ($trustedBackup === null) return (new Response())->status(422)->json(['error' => 'Only an unchanged, signed backup created on this server can be restored.']);
            $safety = $this->createSnapshot();
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            try {
                foreach ($this->statements($trustedBackup) as $sql) $this->pdo->exec($sql);
            } finally {
                try { $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
                catch (Throwable $ignored) { error_log('[AAF backup restore] Could not re-enable foreign key checks.'); }
            }
            $this->audit('restore', 'backup');
            return (new Response())->header('Location', '/admin/backup?restored=1&safety=' . rawurlencode($safety))->status(302)->body('');
        } catch (Throwable $e) {
            error_log('[AAF backup restore] ' . $e->getMessage());
            return (new Response())->status(422)->json([
                'error' => 'Restore did not complete. A safety snapshot was attempted first. DDL may auto-commit, so verify the database and use that snapshot for recovery if required.',
            ]);
        }
    }
}
