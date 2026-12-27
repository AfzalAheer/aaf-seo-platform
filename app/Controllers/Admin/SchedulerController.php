<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class SchedulerController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $pendingJobs = (int) $this->pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn();
        $failedJobs = (int) $this->pdo->query('SELECT COUNT(*) FROM failed_jobs')->fetchColumn();
        $runs = $this->pdo->query(
            'SELECT id, task_name, status, started_at, finished_at, duration_ms, details_json
             FROM scheduler_runs ORDER BY id DESC LIMIT 20'
        )->fetchAll(\PDO::FETCH_ASSOC);
        $latest = $runs[0] ?? null;
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/scheduler.php';
        return $this->html('Scheduled Tasks', 'scheduler', (string) ob_get_clean());
    }
}
