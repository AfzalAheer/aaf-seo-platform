<?php

/**
 * core/Database/SlowQueryMonitor.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Database;

/**
 * SlowQueryMonitor class implementation.
 */
final class SlowQueryMonitor
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $logFile, private readonly float $thresholdMs = 100.0)
    {
    }

    /**
     * Execute the record operation.
     *
     * @return mixed
     */
    public function record(string $sql, array $parameters, float $elapsedMs): void
    {
        if ($elapsedMs < $this->thresholdMs) {
            return;
        }
        $entry = [
            'timestamp' => gmdate('c'),
            'elapsed_ms' => round($elapsedMs, 3),
            'sql' => $sql,
            'parameters' => $parameters,
        ];
        file_put_contents($this->logFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
