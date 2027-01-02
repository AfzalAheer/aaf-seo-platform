<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $insert = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $definitions = [
            ['View private File Manager', 'filemanager.view'],
            ['Manage private File Manager files', 'filemanager.manage'],
            ['Download private File Manager files', 'filemanager.download'],
            ['Recover File Manager files and snapshots', 'filemanager.recover'],
        ];
        foreach ($definitions as [$name, $slug]) $insert->execute([$name, $slug]);

        $permissions = $pdo->query("SELECT id, slug FROM permissions WHERE slug LIKE 'filemanager.%'")->fetchAll(PDO::FETCH_KEY_PAIR);
        $roles = $pdo->query(
            "SELECT DISTINCT rp.role_id
             FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = 'dashboard.view'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        foreach ($roles as $roleId) foreach ($permissions as $permissionId) $grant->execute([(int)$roleId, (int)$permissionId]);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE slug LIKE 'filemanager.%')");
        $pdo->exec("DELETE FROM permissions WHERE slug LIKE 'filemanager.%'");
    },
];
