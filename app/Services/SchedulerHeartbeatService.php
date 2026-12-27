<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class SchedulerHeartbeatService
{
    /** @return array<string,int|string> */
    public function record(PDO $pdo, string $basePath): array
    {
        $startedAt = gmdate('Y-m-d H:i:s');
        $startedTick = hrtime(true);
        $pending = (int) $pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn();
        $failed = (int) $pdo->query('SELECT COUNT(*) FROM failed_jobs')->fetchColumn();
        $details = json_encode([
            'pending_jobs' => $pending,
            'failed_jobs' => $failed,
            'php_version' => PHP_VERSION,
        ], JSON_THROW_ON_ERROR);

        $statement = $pdo->prepare(
            'INSERT INTO scheduler_runs (task_name, status, started_at, duration_ms, details_json)
             VALUES (?, ?, ?, 0, ?)'
        );
        $statement->execute(['heartbeat', 'running', $startedAt, $details]);
        $runId = (int) $pdo->lastInsertId();

        $directory = $basePath . '/storage/scheduler';
        $storage = $basePath . '/storage';
        try {
            if (is_link($storage) || is_link($directory)) {
                throw new RuntimeException('Scheduler storage path is not safe.');
            }
            if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Unable to prepare scheduler storage.');
            }
            $target = $directory . '/heartbeat.json';
            if (is_link($target)) {
                throw new RuntimeException('Scheduler heartbeat target is not safe.');
            }
            $finishedAt = gmdate('Y-m-d H:i:s');
            $duration = (int) ((hrtime(true) - $startedTick) / 1_000_000);
            $payload = [
                'last_run_utc' => $finishedAt,
                'pending_jobs' => $pending,
                'failed_jobs' => $failed,
                'duration_ms' => $duration,
            ];
            $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
            $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            if (@file_put_contents($temporary, $json . "\n", LOCK_EX) === false
                || !@chmod($temporary, 0600)
                || !@rename($temporary, $target)) {
                if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
                throw new RuntimeException('Unable to write scheduler heartbeat.');
            }

            $pdo->prepare(
                "UPDATE scheduler_runs SET status = 'success', finished_at = ?, duration_ms = ?, details_json = ? WHERE id = ?"
            )->execute([$finishedAt, $duration, $details, $runId]);
            return $payload;
        } catch (\Throwable $exception) {
            $finishedAt = gmdate('Y-m-d H:i:s');
            $duration = (int) ((hrtime(true) - $startedTick) / 1_000_000);
            try {
                $pdo->prepare(
                    "UPDATE scheduler_runs SET status = 'failed', finished_at = ?, duration_ms = ? WHERE id = ?"
                )->execute([$finishedAt, $duration, $runId]);
            } catch (\Throwable) {
                // Preserve the original scheduler failure.
            }
            throw $exception;
        }
    }
}
