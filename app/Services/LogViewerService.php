<?php

declare(strict_types=1);

namespace App\Services;

final class LogViewerService
{
    private const MAX_BYTES = 1048576;
    private const MAX_LINES = 500;

    /** @return list<string> */
    public function listFiles(string $root): array
    {
        if (is_link($root) || !is_dir($root)) return [];
        $realRoot = realpath($root);
        if ($realRoot === false) return [];
        $files = [];
        foreach (glob($realRoot . DIRECTORY_SEPARATOR . '*.log') ?: [] as $path) {
            if (is_link($path) || !is_file($path)) continue;
            $real = realpath($path);
            if ($real === false || !str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) continue;
            $files[] = basename($real);
        }
        sort($files, SORT_NATURAL | SORT_FLAG_CASE);
        return $files;
    }

    public function tail(string $root, string $filename, string $query = '', string $level = ''): string
    {
        if (!preg_match('/^[a-zA-Z0-9._-]+\.log$/', $filename) || basename($filename) !== $filename) {
            return 'Invalid log file selection.';
        }
        if (is_link($root) || !is_dir($root)) return 'Log directory is unavailable.';
        $realRoot = realpath($root);
        $path = $root . DIRECTORY_SEPARATOR . $filename;
        if ($realRoot === false || is_link($path) || !is_file($path)) return 'Log file is unavailable.';
        $real = realpath($path);
        if ($real === false || !str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) return 'Log file is unavailable.';

        $handle = @fopen($real, 'rb');
        if ($handle === false) return 'Unable to read the selected log.';
        $size = @filesize($real);
        if (!is_int($size)) {
            fclose($handle);
            return 'Unable to inspect the selected log.';
        }
        $offset = max(0, $size - self::MAX_BYTES);
        if ($offset > 0) fseek($handle, $offset);
        $raw = stream_get_contents($handle);
        fclose($handle);
        if (!is_string($raw)) return 'Unable to read the selected log.';
        if ($offset > 0) {
            $newline = strpos($raw, "\n");
            $raw = $newline === false ? '' : substr($raw, $newline + 1);
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $lines = array_slice($lines, -self::MAX_LINES);
        $query = mb_strtolower(trim(mb_substr($query, 0, 100, 'UTF-8')), 'UTF-8');
        $level = strtoupper(trim($level));
        $allowedLevels = ['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'];
        if (!in_array($level, $allowedLevels, true)) $level = '';

        $safe = [];
        foreach ($lines as $line) {
            if ($query !== '' && !str_contains(mb_strtolower($line, 'UTF-8'), $query)) continue;
            if ($level !== '' && preg_match('/\b' . preg_quote($level, '/') . '\b/i', $line) !== 1) continue;
            $line = preg_replace('/\b(authorization|cookie|set-cookie|password|passwd|secret|api[_-]?key|access[_-]?token|refresh[_-]?token|otp)\b\s*[:=]\s*[^,;]+/i', '$1=[redacted]', $line) ?? $line;
            $line = preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+/i', 'Bearer [redacted]', $line) ?? $line;
            $line = preg_replace('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '[redacted-ip]', $line) ?? $line;
            $safe[] = $line;
        }
        return $safe === [] ? 'No log entries match the selected filters.' : implode("\n", $safe);
    }
}
