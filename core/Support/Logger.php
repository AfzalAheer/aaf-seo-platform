<?php

/**
 * core/Support/Logger.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Support;

use Stringable;

/**
 * Logger class implementation.
 */
final class Logger
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
    }

    /**
     * Execute the log operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the debug operation.
     *
     * @return mixed
     */
    public function debug(string|Stringable $message, array $context = []): void { $this->log('DEBUG', $message, $context); }
    /**
     * Execute the info operation.
     *
     * @return mixed
     */
    public function info(string|Stringable $message, array $context = []): void { $this->log('INFO', $message, $context); }
    /**
     * Execute the warning operation.
     *
     * @return mixed
     */
    public function warning(string|Stringable $message, array $context = []): void { $this->log('WARNING', $message, $context); }
    /**
     * Execute the error operation.
     *
     * @return mixed
     */
    public function error(string|Stringable $message, array $context = []): void { $this->log('ERROR', $message, $context); }
}
