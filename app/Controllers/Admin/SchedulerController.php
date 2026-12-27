<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\ScheduledTaskCatalog;
use PDO;

final class SchedulerController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $pendingJobs = (int) $this->pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn();
        $failedJobs = (int) $this->pdo->query('SELECT COUNT(*) FROM failed_jobs')->fetchColumn();
        $runs = $this->pdo->query(
            'SELECT id, task_name, status, started_at, finished_at, duration_ms, details_json
             FROM scheduler_runs ORDER BY id DESC LIMIT 20'
        )->fetchAll(PDO::FETCH_ASSOC);
        $tasks = $this->pdo->query(
            'SELECT task_key, cron_expression, enabled, last_run_at, last_status FROM scheduled_tasks ORDER BY task_key'
        )->fetchAll(PDO::FETCH_ASSOC);
        $taskDefinitions = ScheduledTaskCatalog::TASKS;
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $latest = $this->pdo->query(
            "SELECT id, task_name, status, started_at, finished_at, duration_ms, details_json
             FROM scheduler_runs WHERE task_name = 'heartbeat' ORDER BY id DESC LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC) ?: null;
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/scheduler.php';
        return $this->html('Scheduled Tasks', 'scheduler', (string) ob_get_clean());
    }

    public function saveTask(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $taskKey = trim((string)$request->input('task_key', ''));
        $expression = trim((string)$request->input('cron_expression', ''));
        $enabled = (string)$request->input('enabled', '0');
        $catalog = new ScheduledTaskCatalog();
        if (!$catalog->isAllowed($taskKey) || !$catalog->validExpression($expression) || !in_array($enabled, ['0', '1'], true)) {
            return (new Response())->status(422)->json(['error' => 'Choose an allowed task and a valid five-field UTC cron expression.']);
        }
        $exists = $this->pdo->prepare('SELECT id FROM scheduled_tasks WHERE task_key = ? LIMIT 1');
        $exists->execute([$taskKey]);
        if (!$exists->fetchColumn()) return (new Response())->status(404)->json(['error' => 'Scheduled task not found.']);
        $this->pdo->prepare('UPDATE scheduled_tasks SET cron_expression = ?, enabled = ? WHERE task_key = ?')
            ->execute([$expression, (int)$enabled, $taskKey]);
        $this->audit('update_schedule', 'scheduled_task');
        return (new Response())->header('Location', '/admin/scheduler?saved=1')->status(302)->body('');
    }
}
