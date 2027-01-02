<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)')
            ->execute(['Manage safe system cleanup', 'system.cleanup.manage']);
        $permissionId = (int)$pdo->query("SELECT id FROM permissions WHERE slug = 'system.cleanup.manage' LIMIT 1")->fetchColumn();
        if ($permissionId < 1) return;
        $roles = $pdo->query(
            "SELECT DISTINCT rp.role_id FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = 'dashboard.view'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        foreach ($roles as $roleId) $grant->execute([(int)$roleId, $permissionId]);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE slug = 'system.cleanup.manage')");
        $pdo->exec("DELETE FROM permissions WHERE slug = 'system.cleanup.manage'");
    },
];
