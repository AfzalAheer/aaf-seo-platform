<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AnalyticsService;
use App\Services\DatabaseAnalyticsService;

final class AdminController extends AdminControllerBase
{
    public function liveAnalytics(Request $request): Response
    {
        try {
            return (new Response())->json((new DatabaseAnalyticsService($this->pdo, (string) (getenv('APP_KEY') ?: '')))->summary());
        } catch (\Throwable) {
            return (new Response())->json((new AnalyticsService(dirname(__DIR__, 3) . '/storage/analytics/events.json'))->summary());
        }
    }

    public function dashboard(Request $request): Response
    {
        $count = static function (\PDO $pdo, string $table): int {
            try { return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn(); } catch (\Throwable) { return 0; }
        };
        $kpis = [
            'users' => $count($this->pdo, 'users'),
            'tools' => $count($this->pdo, 'tools'),
            'audit' => $count($this->pdo, 'admin_audit_logs'),
        ];
        $recentAudit = [];
        try {
            $recentAudit = $this->pdo->query('SELECT action, entity_type, created_at FROM admin_audit_logs ORDER BY created_at DESC LIMIT 8')->fetchAll();
        } catch (\Throwable) {}
        try {
            $analytics = (new DatabaseAnalyticsService($this->pdo, (string) (getenv('APP_KEY') ?: '')))->summary();
        } catch (\Throwable) {
            $analytics = (new AnalyticsService(dirname(__DIR__, 3) . '/storage/analytics/events.json'))->summary();
        }
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/dashboard.php';
        return $this->html('Dashboard', 'dashboard', (string) ob_get_clean());
    }
}
