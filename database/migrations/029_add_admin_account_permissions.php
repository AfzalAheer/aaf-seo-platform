<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $insert = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $insert->execute(['View own administrator account', 'auth.account.view']);
        $insert->execute(['Manage own administrator account', 'auth.account.manage']);

        $viewId = (int) $pdo->query("SELECT id FROM permissions WHERE slug = 'auth.account.view' LIMIT 1")->fetchColumn();
        $manageId = (int) $pdo->query("SELECT id FROM permissions WHERE slug = 'auth.account.manage' LIMIT 1")->fetchColumn();
        if ($viewId > 0 && $manageId > 0) {
            $admins = $pdo->query(
                "SELECT DISTINCT rp.role_id
                 FROM role_permissions rp
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE p.slug IN ('dashboard.view', 'admin.*')"
            )->fetchAll(PDO::FETCH_COLUMN);
            $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($admins as $roleId) {
                $grant->execute([(int) $roleId, $viewId]);
                $grant->execute([(int) $roleId, $manageId]);
            }
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE rp FROM role_permissions rp INNER JOIN permissions p ON p.id = rp.permission_id WHERE p.slug IN ('auth.account.view', 'auth.account.manage')");
        $statement = $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)');
        $statement->execute(['auth.account.view', 'auth.account.manage']);
    },
];
