<?php

declare(strict_types=1);

namespace App\Services;

use AAF\Queue\CronScheduler;
use PDO;
use RuntimeException;
use Throwable;

final class ScheduledTaskRunner
{
    /** @return list<string> */
    public function runDue(PDO $pdo, string $basePath, ?int $timestamp = null): array
    {
        $timestamp ??= time();
        $currentMinute = gmdate('Y-m-d H:i', $timestamp);
        $catalog = new ScheduledTaskCatalog();
        $rows = $pdo->query('SELECT task_key, cron_expression, last_run_at FROM scheduled_tasks WHERE enabled = 1')->fetchAll(PDO::FETCH_ASSOC);
        $tasks = [];
        foreach ($rows as $row) {
            $key = (string)$row['task_key'];
            $expression = (string)$row['cron_expression'];
            if (!$catalog->isAllowed($key) || !$catalog->validExpression($expression)) continue;
            $lastRun = isset($row['last_run_at']) && $row['last_run_at'] !== null
                ? strtotime((string)$row['last_run_at'] . ' UTC')
                : false;
            if (is_int($lastRun) && gmdate('Y-m-d H:i', $lastRun) === $currentMinute) continue;
            $tasks[$key] = [
                'expression' => $expression,
                'task' => function () use ($pdo, $basePath, $key): void {
                    $startedAt = gmdate('Y-m-d H:i:s');
                    $startedTick = hrtime(true);
                    $status = 'success';
                    $details = [];
                    try {
                        $details = $this->execute($pdo, $basePath, $key);
                    } catch (Throwable $exception) {
                        $status = 'failed';
                        error_log('[AAF scheduled task:' . $key . '] ' . $exception->getMessage());
                        $details = ['error' => 'Task failed; inspect application logs.'];
                    }
                    $finishedAt = gmdate('Y-m-d H:i:s');
                    $duration = (int)((hrtime(true) - $startedTick) / 1_000_000);
                    $pdo->prepare(
                        'INSERT INTO scheduler_runs (task_name, status, started_at, finished_at, duration_ms, details_json)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([$key, $status, $startedAt, $finishedAt, $duration, json_encode($details, JSON_THROW_ON_ERROR)]);
                    $pdo->prepare('UPDATE scheduled_tasks SET last_run_at = ?, last_status = ? WHERE task_key = ?')
                        ->execute([$finishedAt, $status, $key]);
                },
            ];
        }
        return (new CronScheduler($tasks))->run($timestamp);
    }

    private function execute(PDO $pdo, string $basePath, string $taskKey): array
    {
        if ($taskKey === 'sitemap_rebuild') {
            $base = (string)(getenv('APP_URL') ?: 'http://localhost');
            if (strtolower((string)(getenv('APP_ENV') ?: '')) === 'production'
                && strtolower((string)parse_url($base, PHP_URL_SCHEME)) !== 'https') {
                throw new RuntimeException('Production sitemap URL must use HTTPS.');
            }
            $result = (new SitemapBuildService($pdo, $basePath . '/storage/blog/posts.json'))->build($base);
            $publicRoot = $basePath . '/public';
            if (is_link($publicRoot) || !is_dir($publicRoot) || realpath($publicRoot) !== $publicRoot) throw new RuntimeException('Public document root is not safe.');
            $xmlTarget = $publicRoot . '/sitemap.xml';
            $gzipTarget = $publicRoot . '/sitemap.xml.gz';
            if (is_link($xmlTarget) || is_link($gzipTarget)) throw new RuntimeException('Sitemap target is not safe.');
            $suffix = '.' . bin2hex(random_bytes(8)) . '.tmp';
            $xmlTemporary = $xmlTarget . $suffix;
            $gzipTemporary = $gzipTarget . $suffix;
            if (@file_put_contents($xmlTemporary, $result['xml'], LOCK_EX) === false
                || @file_put_contents($gzipTemporary, $result['gzip'], LOCK_EX) === false
                || !@chmod($xmlTemporary, 0644) || !@chmod($gzipTemporary, 0644)
                || !@rename($gzipTemporary, $gzipTarget) || !@rename($xmlTemporary, $xmlTarget)) {
                foreach ([$xmlTemporary, $gzipTemporary] as $temporary) if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
                throw new RuntimeException('Unable to publish XML and gzip sitemaps.');
            }
            return ['url_count' => $result['url_count'], 'gzip_bytes' => strlen($result['gzip'])];
        }

        if ($taskKey === 'cleanup_tokens') {
            $pdo->exec("DELETE FROM password_reset_tokens WHERE expires_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) OR used_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)");
            $pdo->exec("DELETE FROM email_verification_tokens WHERE expires_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) OR used_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)");
            $pdo->exec("DELETE FROM user_sessions WHERE revoked_at IS NOT NULL AND revoked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)");
            $pdo->exec("DELETE FROM api_tokens WHERE (revoked_at IS NOT NULL AND revoked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)) OR (expires_at IS NOT NULL AND expires_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY))");
            return ['retention_days' => 30];
        }

        if ($taskKey === 'publish_scheduled_posts') {
            $statement = $pdo->prepare("UPDATE posts SET status='published' WHERE status='scheduled' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP() AND deleted_at IS NULL");
            $statement->execute();
            return ['published_posts' => $statement->rowCount(), 'timezone' => 'UTC'];
        }

        if ($taskKey === 'publish_scheduled_pages') {
            $statement = $pdo->prepare("UPDATE pages SET status='published' WHERE status='scheduled' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP() AND deleted_at IS NULL");
            $statement->execute();
            return ['published_pages' => $statement->rowCount(), 'timezone' => 'UTC'];
        }

        if ($taskKey === 'cache_cleanup') {
            $result = (new SafeCleanupService($basePath))->clean();
            return [
                'deleted_files' => (int)($result['deleted'] ?? 0),
                'deleted_bytes' => (int)($result['deleted_bytes'] ?? 0),
                'retention_days' => (int)($result['retention_days'] ?? 7),
                'truncated' => (bool)($result['truncated'] ?? false),
            ];
        }

        throw new RuntimeException('Scheduled task is not allowlisted.');
    }
}
