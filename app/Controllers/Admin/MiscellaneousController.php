<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class MiscellaneousController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $root = dirname(__DIR__, 3);
        $cachePath = $root . '/storage/cache';
        $cacheFiles = 0;
        $cacheBytes = 0;
        if (is_dir($cachePath) && !is_link($cachePath)) {
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($cachePath, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $item) {
                    if ($cacheFiles >= 10000) break;
                    if ($item->isFile() && !$item->isLink()) {
                        $cacheFiles++;
                        $cacheBytes += (int) $item->getSize();
                    }
                }
            } catch (\Throwable) {
                // A partial cache summary is safer than failing the admin page.
            }
        }

        $taskCount = 0;
        $latestRun = null;
        try {
            $taskCount = (int) $this->pdo->query('SELECT COUNT(*) FROM scheduled_tasks WHERE enabled = 1')->fetchColumn();
            $latestRun = $this->pdo->query('SELECT status, finished_at FROM scheduler_runs ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable) {
            // Scheduler migrations may not yet be applied on an older installation.
        }

        $maintenance = is_file($root . '/storage/maintenance.lock');
        $recovery = is_file($root . '/storage/recovery.lock');
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $content = '<section class="page-header"><div><h1>Miscellaneous operations</h1><p>Central access to operational tools, runtime diagnostics, and administrative utilities.</p></div></section>'
            . '<section class="kpi-grid">'
            . '<article class="card kpi"><span class="kpi-label">Cache files</span><strong class="kpi-value">' . $cacheFiles . '</strong><span class="kpi-change">' . number_format($cacheBytes / 1048576, 2) . ' MB measured (10,000-file cap)</span></article>'
            . '<article class="card kpi"><span class="kpi-label">Enabled scheduled tasks</span><strong class="kpi-value">' . $taskCount . '</strong><span class="kpi-change">Allowlisted tasks only</span></article>'
            . '<article class="card kpi"><span class="kpi-label">Maintenance</span><strong class="kpi-value">' . ($maintenance ? 'On' : 'Off') . '</strong><span class="kpi-change">Public traffic state</span></article>'
            . '<article class="card kpi"><span class="kpi-label">Recovery</span><strong class="kpi-value">' . ($recovery ? 'On' : 'Off') . '</strong><span class="kpi-change">Restricted recovery state</span></article>'
            . '</section><section class="panel" style="margin-top:16px"><header class="panel-header"><h2>Operational tools</h2></header><div class="panel-body grid-2">'
            . '<p><a href="/admin/cache">Cache management</a><br>Inspect and clear application cache files.</p>'
            . '<p><a href="/admin/scheduler">Scheduled tasks</a><br>Review UTC schedules, heartbeat, and run history.</p>'
            . '<p><a href="/admin/logs">Error logs</a><br>Review bounded, redacted application logs.</p>'
            . '<p><a href="/admin/diagnostics">System diagnostics</a><br>Review runtime health, security, and integrity.</p>'
            . '<p><a href="/admin/adblock-diagnostics">Ad delivery diagnostics</a><br>Check the current administrator browser locally; no visitor tracking.</p>'
            . '<p><a href="/admin/backups">Backups</a><br>Create and manage database recovery points.</p>'
            . '</div></section><section class="panel" style="margin-top:16px"><header class="panel-header"><h2>Latest scheduler result</h2></header><div class="panel-body">'
            . htmlspecialchars(is_array($latestRun) ? (string)($latestRun['status'] ?? 'Unknown') . ' · ' . (string)($latestRun['finished_at'] ?? 'No finish time') : 'No scheduler run recorded yet', ENT_QUOTES, 'UTF-8')
            . '</div></section>';
        return $this->html('Miscellaneous Operations', 'miscellaneous', $content);
    }
}
