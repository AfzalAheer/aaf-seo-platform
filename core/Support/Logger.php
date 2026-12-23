<?php

declare(strict_types=1);

namespace AAF\Support;

use Stringable;

final class Logger
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
    }

    public function log(string $level, string|Stringable $message, array $context = []): void
    {
        $entry = [
            'timestamp' => gmdate('c'),
            'level' => strtoupper($level),
            'message' => (string) $message,
            'context' => $context,
        ];
        file_put_contents($this->directory . '/app.log', json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public function debug(string|Stringable $message, array $context = []): void { $this->log('DEBUG', $message, $context); }
    public function info(string|Stringable $message, array $context = []): void { $this->log('INFO', $message, $context); }
    public function warning(string|Stringable $message, array $context = []): void { $this->log('WARNING', $message, $context); }
    public function error(string|Stringable $message, array $context = []): void { $this->log('ERROR', $message, $context); }
}
