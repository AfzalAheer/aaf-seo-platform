<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class AdminController extends AdminControllerBase
{
    public function dashboard(Request $request): Response
    {
        $count = static function (\PDO $pdo, string $table): int {
            try { return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn(); } catch (\Throwable) { return 0; }
        };
        $users = $count($this->pdo, 'users');
        $tools = $count($this->pdo, 'tools');
        $audit = $count($this->pdo, 'admin_audit_logs');
        $content = '<div class="cards">'
            . '<section class="card"><span>Users</span><strong>' . $users . '</strong></section>'
            . '<section class="card"><span>Tools</span><strong>' . $tools . '</strong></section>'
            . '<section class="card"><span>Audit events</span><strong>' . $audit . '</strong></section>'
            . '<section class="card"><span>System</span><strong>Ready</strong></section></div>'
            . '<section class="panel" style="margin-top:1rem"><h2>Quick actions</h2><p><a class="btn" href="/admin/users">Manage users</a> <a class="btn" href="/admin/tools">Configure tools</a> <a class="btn" href="/admin/backup">Create backup</a></p></section>';
        return $this->html('Dashboard', 'dashboard', $content);
    }
}
