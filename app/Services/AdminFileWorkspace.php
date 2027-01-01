<?php

declare(strict_types=1);

namespace App\Services;

/**
 * A private, text-only workspace for administrator notes and operational
 * snippets. It deliberately does not expose the application or document root.
 */
final class AdminFileWorkspace
{
    private const MAX_BYTES = 524288;
    private const EXTENSIONS = ['txt', 'md', 'csv', 'json', 'log', 'ini', 'yaml', 'yml', 'xml'];

    public function __construct(private readonly ?string $root = null)
    {
    }

    private function directory(): string
    {
        $storage = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($storage) || is_link($storage)) {
            throw new \RuntimeException('Private storage is unavailable.');
        }
        $storageReal = realpath($storage);
        if ($storageReal === false || $storageReal !== $storage) {
            throw new \RuntimeException('Private storage path is not trusted.');
        }
        $root = $this->root ?? $storageReal . '/admin-workspace';
        if (!is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) {
            throw new \RuntimeException('Workspace could not be created.');
        }
        if (is_link($root)) {
            throw new \RuntimeException('Workspace symlinks are not allowed.');
        }
        $real = realpath($root);
        if ($real === false || dirname($real) !== $storageReal || $real !== $root) {
            throw new \RuntimeException('Workspace path is outside private storage.');
        }
        @chmod($real, 0700);
        return $real;
    }

    private function filename(string $name): string
    {
        $name = trim($name);
        if (strlen($name) > 84 || preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,79}\z/D', $name) !== 1) {
            throw new \InvalidArgumentException('Use a simple filename without folders or special characters.');
        }
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONS, true)) {
            throw new \InvalidArgumentException('This file type is not supported in the private workspace.');
        }
        return $name;
    }

    private function path(string $name): string
    {
        $name = $this->filename($name);
        $root = $this->directory();
        $path = $root . DIRECTORY_SEPARATOR . $name;
        if (is_link($path)) {
            throw new \RuntimeException('Workspace symlinks are not allowed.');
        }
        if (file_exists($path)) {
            $real = realpath($path);
            if ($real === false || dirname($real) !== $root || $real !== $path || !is_file($real)) {
                throw new \RuntimeException('File path is not trusted.');
            }
        }
        return $path;
    }

    /** @return list<array{name:string,size:int,modified:int}> */
    public function listing(): array
    {
        $root = $this->directory();
        $items = [];
        foreach (new \DirectoryIterator($root) as $entry) {
            if ($entry->isDot() || $entry->isLink() || !$entry->isFile()) {
                continue;
            }
            try {
                $name = $this->filename($entry->getFilename());
            } catch (\Throwable) {
                continue;
            }
            $items[] = ['name' => $name, 'size' => (int) $entry->getSize(), 'modified' => (int) $entry->getMTime()];
        }
        usort($items, static fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);
        return $items;
    }

    public function read(string $name): string
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            throw new \RuntimeException('File not found.');
        }
        $size = filesize($path);
        if ($size === false || $size > self::MAX_BYTES) {
            throw new \RuntimeException('File exceeds the workspace size limit.');
        }
        $content = file_get_contents($path);
        if ($content === false || str_contains($content, "\0") || preg_match('//u', $content) !== 1) {
            throw new \RuntimeException('Only plain-text files can be opened.');
        }
        return $content;
    }

    public function save(string $name, string $content): void
    {
        $path = $this->path($name);
        if (strlen($content) > self::MAX_BYTES || str_contains($content, "\0") || preg_match('//u', $content) !== 1) {
            throw new \InvalidArgumentException('Content must be plain text and no larger than 512 KB.');
        }
        if (file_exists($path) && !is_file($path)) {
            throw new \RuntimeException('Target is not a regular file.');
        }
        $temporary = dirname($path) . '/.aaf-' . bin2hex(random_bytes(12)) . '.tmp';
        $written = @file_put_contents($temporary, $content, LOCK_EX);
        if ($written === false || $written !== strlen($content)) {
            @unlink($temporary);
            throw new \RuntimeException('Unable to write workspace file.');
        }
        @chmod($temporary, 0600);
        if (!@rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException('Unable to publish workspace file.');
        }
        @chmod($path, 0600);
    }

    public function delete(string $name): void
    {
        $path = $this->path($name);
        if (!is_file($path) || !@unlink($path)) {
            throw new \RuntimeException('Workspace file could not be deleted.');
        }
    }
}
