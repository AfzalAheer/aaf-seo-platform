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
        $todayStart = gmdate('Y-m-d 00:00:00');
        $newUsersToday = 0;
        try {
            $todayUsers = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at >= ?');
            $todayUsers->execute([$todayStart]);
            $newUsersToday = (int) $todayUsers->fetchColumn();
        } catch (\\Throwable) {
        }

        $activeUsers = 0;
        try {
            $activeUsers = (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
        } catch (\\Throwable) {
            $activeUsers = $count($this->pdo, 'users');
        }

        $activeTools = 0;
        try {
            $activeTools = (int) $this->pdo->query('SELECT COUNT(*) FROM tools WHERE is_active = 1 AND maintenance_mode = 0')->fetchColumn();
        } catch (\\Throwable) {
            $activeTools = $count($this->pdo, 'tools');
        }

        $kpis = [
            'users' => $count($this->pdo, 'users'),
            'active_users' => $activeUsers,
            'new_users_today' => $newUsersToday,
            'tools' => $count($this->pdo, 'tools'),
            'active_tools' => $activeTools,
            'categories' => $count($this->pdo, 'tool_categories'),
            'posts' => $count($this->pdo, 'posts'),
            'audit' => $count($this->pdo, 'admin_audit_logs'),
        ];
        $recentUsers = [];
        try {
            $recentUsers = $this->pdo->query(
                'SELECT id, name, status, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 7'
            )->fetchAll(\\PDO::FETCH_ASSOC);
        } catch (\\Throwable) {
        }
        $serverSnapshot = [
            'php_version' => PHP_VERSION,
            'database_driver' => (string) $this->pdo->getAttribute(\\PDO::ATTR_DRIVER_NAME),
            'database_version' => '',
            'extensions' => [
                'PDO MySQL' => extension_loaded('pdo_mysql'),
                'cURL' => extension_loaded('curl'),
                'GD' => extension_loaded('gd'),
                'mbstring' => extension_loaded('mbstring'),
                'Sodium' => extension_loaded('sodium'),
            ],
        ];
        try {
            $serverSnapshot['database_version'] = (string) $this->pdo->getAttribute(\\PDO::ATTR_SERVER_VERSION);
        } catch (\\Throwable) {
            $serverSnapshot['database_version'] = 'Not reported by driver';
        }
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
