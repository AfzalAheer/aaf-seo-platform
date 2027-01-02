<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class AdminAjaxController extends AdminControllerBase
{
    public function health(Request $request): Response
    {
        $database = false;
        try {
            $database = (int) $this->pdo->query('SELECT 1')->fetchColumn() === 1;
        } catch (\Throwable) {
            $database = false;
        }
        $root = dirname(__DIR__, 3);
        return (new Response())->header('Cache-Control', 'no-store')->json([
            'database' => $database ? 'connected' : 'unavailable',
            'maintenance' => is_file($root . '/storage/maintenance.lock'),
            'recovery' => is_file($root . '/storage/recovery.lock'),
            'php_version' => PHP_VERSION,
            'checked_at' => gmdate(DATE_ATOM),
        ]);
    }

    public function cache(Request $request): Response
    {
        $root = dirname(__DIR__, 3) . '/storage/cache';
        $files = 0;
        $bytes = 0;
        $truncated = false;
        if (is_dir($root) && !is_link($root)) {
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $item) {
                    if ($files >= 10000) { $truncated = true; break; }
                    if ($item->isFile() && !$item->isLink()) {
                        $files++;
                        $bytes += (int) $item->getSize();
                    }
                }
            } catch (\Throwable) {
                return (new Response())->status(503)->header('Cache-Control', 'no-store')->json(['error' => 'Cache status is unavailable.']);
            }
        }
        return (new Response())->header('Cache-Control', 'no-store')->json([
            'files' => $files,
            'bytes' => $bytes,
            'truncated' => $truncated,
        ]);
    }

    public function scheduler(Request $request): Response
    {
        try {
            $enabled = (int) $this->pdo->query('SELECT COUNT(*) FROM scheduled_tasks WHERE enabled = 1')->fetchColumn();
            $latest = $this->pdo->query(
                'SELECT task_name, status, finished_at, duration_ms FROM scheduler_runs ORDER BY id DESC LIMIT 1'
            )->fetch(\PDO::FETCH_ASSOC) ?: null;
            $pending = (int) $this->pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn();
            $failed = (int) $this->pdo->query('SELECT COUNT(*) FROM failed_jobs')->fetchColumn();
        } catch (\Throwable) {
            return (new Response())->status(503)->header('Cache-Control', 'no-store')
                ->json(['error' => 'Scheduler status is unavailable; verify database migrations.']);
        }
        return (new Response())->header('Cache-Control', 'no-store')->json([
            'enabled_tasks' => $enabled,
            'latest_run' => $latest,
            'pending_jobs' => $pending,
            'failed_jobs' => $failed,
        ]);
    }
}
