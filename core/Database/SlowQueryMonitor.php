<?php

declare(strict_types=1);

namespace AAF\Database;

final class SlowQueryMonitor
{
    public function __construct(private readonly string $logFile, private readonly float $thresholdMs = 100.0)
    {
    }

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
