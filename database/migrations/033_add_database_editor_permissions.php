<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $insert = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $insert->execute(['View approved database tables', 'database.view']);
        $insert->execute(['Manage approved database records', 'database.manage']);

        $viewId = (int) $pdo->query("SELECT id FROM permissions WHERE slug = 'database.view' LIMIT 1")->fetchColumn();
        $manageId = (int) $pdo->query("SELECT id FROM permissions WHERE slug = 'database.manage' LIMIT 1")->fetchColumn();
        if ($viewId < 1 || $manageId < 1) return;

        $roles = $pdo->query(
            "SELECT DISTINCT rp.role_id
             FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = 'dashboard.view'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        foreach ($roles as $roleId) {
            $grant->execute([(int) $roleId, $viewId]);
            $grant->execute([(int) $roleId, $manageId]);
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE slug IN ('database.view', 'database.manage'))");
        $statement = $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)');
        $statement->execute(['database.view', 'database.manage']);
    },
];
