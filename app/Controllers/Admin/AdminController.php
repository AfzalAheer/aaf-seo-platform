<?php

/**
 * app/Controllers/Admin/AdminController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

/**
 * AdminController class implementation.
 */
final class AdminController extends AdminControllerBase
{
    /**
     * Execute the dashboard operation.
     *
     * @return mixed
     */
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
        $catalog = [];
        try {
            $recentAudit = $this->pdo->query('SELECT action, entity_type, created_at FROM admin_audit_logs ORDER BY created_at DESC LIMIT 8')->fetchAll();
        } catch (\Throwable) {}
        try {
            $catalog = $this->pdo->query('SELECT name, slug, is_active FROM tools ORDER BY name LIMIT 25')->fetchAll();
        } catch (\Throwable) {}
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/dashboard.php';
        return $this->html('Dashboard', 'dashboard', (string) ob_get_clean());
    }
}
