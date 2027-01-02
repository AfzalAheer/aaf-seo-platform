<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

final class AdminFileManager
{
    private const TEXT_EXTENSIONS = ['txt','md','csv','json','log','ini','yaml','yml','xml'];
    private const DOWNLOAD_EXTENSIONS = ['txt','md','csv','json','log','ini','yaml','yml','xml','png','jpg','jpeg','gif','webp','pdf'];
    private const MAX_TEXT_BYTES = 2097152;
    private const MAX_UPLOAD_BYTES = 5242880;
    private const MAX_ZIP_BYTES = 10485760;

    private string $root;
    private string $snapshots;
    private string $trash;

    public function __construct(string $projectRoot)
    {
        $storage = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'storage';
        if (is_link($storage) || !is_dir($storage) || realpath($storage) !== $storage) {
            throw new RuntimeException('Trusted storage directory is unavailable.');
        }
        $root = $storage . '/file-manager';
        if (is_link($root)) throw new RuntimeException('File Manager root cannot be a symbolic link.');
        if (!is_dir($root) && !mkdir($root, 0700) && !is_dir($root)) throw new RuntimeException('File Manager root could not be created.');
        if (realpath($root) !== $root) throw new RuntimeException('File Manager root path is invalid.');
        @chmod($root, 0700);
        $this->root = $root;
        $this->snapshots = $root . '/.snapshots';
        $this->trash = $root . '/.trash';
        foreach ([$this->snapshots, $this->trash] as $privateDir) {
            if (is_link($privateDir)) throw new RuntimeException('Private File Manager directory cannot be a symbolic link.');
            if (!is_dir($privateDir) && !mkdir($privateDir, 0700) && !is_dir($privateDir)) throw new RuntimeException('Private File Manager directory could not be created.');
            @chmod($privateDir, 0700);
        }
    }

    private function relative(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '' || strlen($path) > 240 || str_contains($path, "\0") || str_starts_with($path, '.')) {
            throw new RuntimeException('Choose a valid relative path inside the File Manager root.');
        }
        $parts = explode('/', $path);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')
                || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,79}$/D', $part)) {
                throw new RuntimeException('The requested path contains an unsupported name.');
            }
        }
        return implode('/', $parts);
    }

    private function path(string $relative, bool $allowMissing = false): string
    {
        $relative = $this->relative($relative);
        $current = $this->root;
        $parts = explode('/', $relative);
        foreach ($parts as $index => $part) {
            $current .= DIRECTORY_SEPARATOR . $part;
            if (is_link($current)) throw new RuntimeException('Symbolic links are not allowed.');
            if (file_exists($current)) {
                $real = realpath($current);
                $prefix = rtrim($this->root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                if ($real === false || !str_starts_with($real, $prefix)) throw new RuntimeException('Path escaped the approved root.');
                if ($index < count($parts) - 1 && !is_dir($real)) throw new RuntimeException('A parent path is not a directory.');
            } elseif (!$allowMissing || $index < count($parts) - 1) {
                throw new RuntimeException('The requested file or folder does not exist.');
            }
        }
        return $current;
    }

    private function extension(string $path): string
    {
        return strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    }

    private function requireText(string $path): void
    {
        if (!in_array($this->extension($path), self::TEXT_EXTENSIONS, true)) throw new RuntimeException('Only approved plain-text file types can be edited.');
    }

    private function requireDownload(string $path): void
    {
        if (!in_array($this->extension($path), self::DOWNLOAD_EXTENSIONS, true)) throw new RuntimeException('This file type is not allowed.');
    }

    /** @return array{folders:array<int,array<string,mixed>>,files:array<int,array<string,mixed>>} */
    public function listing(string $directory = ''): array
    {
        $base = $directory === '' ? $this->root : $this->path($directory);
        if (!is_dir($base)) throw new RuntimeException('Select a folder.');
        $folders = $files = [];
        $items = scandir($base);
        if (!is_array($items)) throw new RuntimeException('Folder could not be listed.');
        foreach ($items as $name) {
            if ($name === '.' || $name === '..' || str_starts_with($name, '.')) continue;
            $candidate = $base . DIRECTORY_SEPARATOR . $name;
            if (is_link($candidate)) continue;
            if (is_dir($candidate)) {
                $folders[] = ['name' => $name, 'path' => ($directory !== '' ? $directory . '/' : '') . $name];
            } elseif (is_file($candidate) && in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::DOWNLOAD_EXTENSIONS, true)) {
                $files[] = ['name' => $name, 'path' => ($directory !== '' ? $directory . '/' : '') . $name,
                    'size' => (int) filesize($candidate), 'modified' => (int) filemtime($candidate),
                    'editable' => in_array($this->extension($name), self::TEXT_EXTENSIONS, true)];
            }
            if (count($folders) + count($files) >= 500) break;
        }
        usort($folders, static fn(array $a,array $b): int => strcasecmp($a['name'],$b['name']));
        usort($files, static fn(array $a,array $b): int => strcasecmp($a['name'],$b['name']));
        return ['folders' => $folders, 'files' => $files];
    }

    public function read(string $relative): string
    {
        $this->requireText($relative);
        $path = $this->path($relative);
        if (!is_file($path) || filesize($path) > self::MAX_TEXT_BYTES) throw new RuntimeException('Text file is missing or exceeds the 2 MB editor limit.');
        $content = file_get_contents($path);
        if (!is_string($content)) throw new RuntimeException('File could not be read.');
        return $content;
    }

    private function snapshot(string $relative, string $source): void
    {
        if (!is_file($source) || is_link($source)) throw new RuntimeException('Only regular files can be snapshotted.');
        $id = gmdate('YmdHis') . '-' . bin2hex(random_bytes(6));
        $blob = $this->snapshots . '/' . $id . '.bin';
        $meta = $this->snapshots . '/' . $id . '.json';
        if (!copy($source, $blob)) throw new RuntimeException('Pre-change snapshot could not be created.');
        @chmod($blob, 0600);
        $data = json_encode(['id'=>$id,'path'=>$relative,'created_at'=>gmdate(DATE_ATOM),'bytes'=>(int)filesize($blob),'sha256'=>hash_file('sha256',$blob)], JSON_THROW_ON_ERROR);
        if (file_put_contents($meta, $data, LOCK_EX) !== strlen($data)) {
            @unlink($blob);
            throw new RuntimeException('Snapshot metadata could not be published.');
        }
        @chmod($meta, 0600);
        $this->pruneArtifacts($this->snapshots);
    }

    private function pruneArtifacts(string $directory, int $keep = 100): void
    {
        $metadata = glob($directory . '/*.json') ?: [];
        usort($metadata, static fn(string $a,string $b): int => filemtime($b) <=> filemtime($a));
        foreach (array_slice($metadata, $keep) as $meta) {
            if (is_link($meta) || !is_file($meta)) continue;
            $id = basename($meta, '.json');
            $blob = $directory . '/' . $id . '.bin';
            if (is_file($blob) && !is_link($blob)) @unlink($blob);
            @unlink($meta);
        }
    }

    private function atomicWrite(string $path, string $content): void
    {
        $temp = dirname($path) . '/.' . basename($path) . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $handle = @fopen($temp, 'x+b');
        if (!is_resource($handle)) throw new RuntimeException('Temporary file could not be created.');
        @chmod($temp, 0600);
        try {
            $offset = 0; $length = strlen($content);
            while ($offset < $length) {
                $written = fwrite($handle, substr($content, $offset));
                if (!is_int($written) || $written < 1) throw new RuntimeException('File write failed.');
                $offset += $written;
            }
            if (!fflush($handle)) throw new RuntimeException('File flush failed.');
            if (function_exists('fsync')) @fsync($handle);
            fclose($handle); $handle = null;
            if (is_file($path)) $this->snapshot(substr($path, strlen($this->root) + 1), $path);
            if (!rename($temp, $path)) throw new RuntimeException('Atomic file publication failed.');
            @chmod($path, 0600);
        } finally {
            if (is_resource($handle)) fclose($handle);
            if (is_file($temp)) @unlink($temp);
        }
    }

    public function write(string $relative, string $content): void
    {
        $relative = $this->relative($relative);
        $this->requireText($relative);
        if (strlen($content) > self::MAX_TEXT_BYTES) throw new RuntimeException('Text files are limited to 2 MB.');
        $path = $this->path($relative, true);
        if (!is_dir(dirname($path))) throw new RuntimeException('Create the parent folder before saving this file.');
        if (file_exists($path) && !is_file($path)) throw new RuntimeException('The target is not a regular file.');
        $this->atomicWrite($path, $content);
    }

    public function createFolder(string $relative): void
    {
        $path = $this->path($relative, true);
        if (file_exists($path)) throw new RuntimeException('A file or folder with that name already exists.');
        if (!mkdir($path, 0700)) throw new RuntimeException('Folder could not be created.');
    }

    public function upload(string $relative, string $temporaryPath): void
    {
        $relative = $this->relative($relative);
        $this->requireDownload($relative);
        if (!is_uploaded_file($temporaryPath) || !is_file($temporaryPath) || filesize($temporaryPath) > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Upload is invalid or exceeds the 5 MB limit.');
        }
        $path = $this->path($relative, true);
        if (!is_dir(dirname($path)) || (file_exists($path) && !is_file($path))) throw new RuntimeException('Upload destination is invalid.');
        if (is_file($path)) $this->snapshot($relative, $path);
        $temp = dirname($path) . '/.' . basename($path) . '.' . bin2hex(random_bytes(8)) . '.upload';
        if (!move_uploaded_file($temporaryPath, $temp)) throw new RuntimeException('Upload could not be staged.');
        @chmod($temp, 0600);
        if (!rename($temp, $path)) { @unlink($temp); throw new RuntimeException('Upload could not be published atomically.'); }
    }

    public function moveFile(string $sourceRelative, string $destinationRelative): void
    {
        $sourceRelative = $this->relative($sourceRelative);
        $destinationRelative = $this->relative($destinationRelative);
        $this->requireDownload($sourceRelative);
        $this->requireDownload($destinationRelative);
        $source = $this->path($sourceRelative);
        $destination = $this->path($destinationRelative, true);
        if (!is_file($source) || file_exists($destination) || !is_dir(dirname($destination))) throw new RuntimeException('Move requires a regular source file and an unused destination path.');
        $this->snapshot($sourceRelative, $source);
        if (!rename($source, $destination)) throw new RuntimeException('File move failed.');
    }

    public function renameFile(string $sourceRelative, string $newName): void
    {
        $sourceRelative = $this->relative($sourceRelative);
        $newName = trim($newName);
        if (str_contains($newName, '/') || str_contains($newName, '\\')) throw new RuntimeException('Enter a filename only.');
        $source = $this->path($sourceRelative);
        if (!is_file($source)) throw new RuntimeException('Only regular files can be renamed.');
        $destinationRelative = (dirname($sourceRelative) === '.' ? '' : dirname($sourceRelative) . '/') . $newName;
        $this->moveFile($sourceRelative, $destinationRelative);
    }

    public function deleteFolder(string $relative): void
    {
        $relative = $this->relative($relative);
        $folder = $this->path($relative);
        if (!is_dir($folder)) throw new RuntimeException('Selected path is not a folder.');
        $items = array_values(array_diff(scandir($folder) ?: [], ['.','..']));
        if ($items !== []) throw new RuntimeException('Only empty folders can be deleted. Move or remove their files first.');
        if (!rmdir($folder)) throw new RuntimeException('Empty folder could not be deleted.');
    }

    public function deleteFile(string $relative): string
    {
        $relative = $this->relative($relative);
        $source = $this->path($relative);
        $this->requireDownload($relative);
        if (!is_file($source)) throw new RuntimeException('Only approved regular files can be moved to trash.');
        $this->snapshot($relative, $source);
        $id = gmdate('YmdHis') . '-' . bin2hex(random_bytes(6));
        $blob = $this->trash . '/' . $id . '.bin';
        $meta = $this->trash . '/' . $id . '.json';
        if (!rename($source, $blob)) throw new RuntimeException('File could not be moved to trash.');
        @chmod($blob, 0600);
        $data = json_encode(['id'=>$id,'path'=>$relative,'created_at'=>gmdate(DATE_ATOM)], JSON_THROW_ON_ERROR);
        if (file_put_contents($meta, $data, LOCK_EX) !== strlen($data)) {
            @rename($blob, $source);
            throw new RuntimeException('Trash metadata could not be written.');
        }
        @chmod($meta, 0600);
        $this->pruneArtifacts($this->trash);
        return $id;
    }

    public function recover(string $id): void
    {
        if (!preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', $id)) throw new RuntimeException('Invalid recovery reference.');
        $meta = $this->trash . '/' . $id . '.json';
        $blob = $this->trash . '/' . $id . '.bin';
        if (is_link($meta) || is_link($blob) || !is_file($meta) || !is_file($blob)) throw new RuntimeException('Trash item is unavailable.');
        $data = json_decode((string)file_get_contents($meta), true);
        if (!is_array($data) || !is_string($data['path'] ?? null)) throw new RuntimeException('Trash metadata is invalid.');
        $this->requireDownload($data['path']);
        $destination = $this->path($data['path'], true);
        if (file_exists($destination) || !is_dir(dirname($destination))) throw new RuntimeException('Original path is occupied; choose a different recovery workflow.');
        if (!rename($blob, $destination)) throw new RuntimeException('Recovery failed.');
        @chmod($destination, 0600);
        @unlink($meta);
    }

    public function trashItems(): array
    {
        $items = [];
        foreach (glob($this->trash . '/*.json') ?: [] as $meta) {
            if (is_link($meta)) continue;
            $data = json_decode((string)@file_get_contents($meta), true);
            if (is_array($data) && preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', (string)($data['id'] ?? ''))
                && is_file($this->trash . '/' . $data['id'] . '.bin')) $items[] = $data;
        }
        usort($items, static fn(array $a,array $b): int => strcmp((string)$b['created_at'],(string)$a['created_at']));
        return array_slice($items,0,50);
    }

    public function snapshotItems(): array
    {
        $items = [];
        foreach (glob($this->snapshots . '/*.json') ?: [] as $meta) {
            if (is_link($meta)) continue;
            $data = json_decode((string)@file_get_contents($meta), true);
            if (is_array($data) && preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', (string)($data['id'] ?? ''))
                && is_file($this->snapshots . '/' . $data['id'] . '.bin')) $items[] = $data;
        }
        usort($items, static fn(array $a,array $b): int => strcmp((string)($b['created_at'] ?? ''),(string)($a['created_at'] ?? '')));
        return array_slice($items, 0, 50);
    }

    public function restoreSnapshot(string $id): void
    {
        if (!preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', $id)) throw new RuntimeException('Invalid snapshot reference.');
        $meta = $this->snapshots . '/' . $id . '.json';
        $blob = $this->snapshots . '/' . $id . '.bin';
        if (is_link($meta) || is_link($blob) || !is_file($meta) || !is_file($blob) || filesize($blob) > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Snapshot is unavailable.');
        }
        $data = json_decode((string)file_get_contents($meta), true);
        if (!is_array($data) || !is_string($data['path'] ?? null) || !is_string($data['sha256'] ?? null)
            || !hash_equals($data['sha256'], (string)hash_file('sha256', $blob))) {
            throw new RuntimeException('Snapshot integrity verification failed.');
        }
        $this->requireDownload($data['path']);
        $destination = $this->path($data['path'], true);
        if (!is_dir(dirname($destination)) || (file_exists($destination) && !is_file($destination))) {
            throw new RuntimeException('Snapshot restore destination is not available.');
        }
        $content = file_get_contents($blob);
        if (!is_string($content)) throw new RuntimeException('Snapshot content could not be read.');
        $this->atomicWrite($destination, $content);
    }

    public function download(string $relative): array
    {
        $relative = $this->relative($relative);
        $this->requireDownload($relative);
        $path = $this->path($relative);
        if (!is_file($path) || filesize($path) > self::MAX_UPLOAD_BYTES) throw new RuntimeException('File is missing or exceeds the 5 MB download limit.');
        $mime = match ($this->extension($relative)) {
            'png'=>'image/png','jpg','jpeg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp','pdf'=>'application/pdf',
            default=>'text/plain; charset=utf-8',
        };
        return ['name'=>basename($relative),'content'=>(string)file_get_contents($path),'mime'=>$mime];
    }

    public function zip(array $relativePaths): array
    {
        if (!class_exists(\ZipArchive::class)) throw new RuntimeException('ZIP support is unavailable.');
        if (count($relativePaths) < 1 || count($relativePaths) > 50) throw new RuntimeException('Select between 1 and 50 files for ZIP export.');
        $temp = $this->root . '/.exports-' . bin2hex(random_bytes(8)) . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($temp, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true) throw new RuntimeException('ZIP archive could not be created.');
        $total = 0;
        try {
            foreach ($relativePaths as $relative) {
                if (!is_string($relative)) throw new RuntimeException('Invalid ZIP selection.');
                $relative = $this->relative($relative);
                $this->requireDownload($relative);
                $path = $this->path($relative);
                if (!is_file($path)) throw new RuntimeException('ZIP selection contains a folder or missing file.');
                $total += (int)filesize($path);
                if ($total > self::MAX_ZIP_BYTES) throw new RuntimeException('ZIP source files exceed the 10 MB export limit.');
                if (!$zip->addFile($path, $relative)) throw new RuntimeException('A file could not be added to the ZIP archive.');
            }
            if (!$zip->close()) throw new RuntimeException('ZIP archive could not be finalized.');
            @chmod($temp, 0600);
            $content = file_get_contents($temp);
            if (!is_string($content) || strlen($content) > self::MAX_ZIP_BYTES + 1048576) throw new RuntimeException('ZIP archive exceeded the output limit.');
            return ['name'=>'aaf-files-' . gmdate('Ymd-His') . '.zip','content'=>$content];
        } finally {
            if (is_file($temp)) @unlink($temp);
        }
    }
}
