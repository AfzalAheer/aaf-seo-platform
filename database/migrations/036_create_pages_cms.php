<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE pages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            excerpt VARCHAR(500) NULL,
            content_html LONGTEXT NOT NULL,
            meta_title VARCHAR(255) NULL,
            meta_description VARCHAR(500) NULL,
            canonical_url VARCHAR(500) NULL,
            noindex TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            published_at DATETIME NULL,
            menu_location VARCHAR(16) NOT NULL DEFAULT 'none',
            menu_order INT NOT NULL DEFAULT 0,
            deleted_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_pages_status_published (status, published_at),
            INDEX idx_pages_menu (menu_location, status, menu_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $insert = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $insert->execute(['View CMS pages', 'pages.view']);
        $insert->execute(['Manage CMS pages', 'pages.manage']);
        $insert->execute(['Publish and schedule CMS pages', 'pages.publish']);
        $permissions = $pdo->query("SELECT id, slug FROM permissions WHERE slug IN ('pages.view','pages.manage','pages.publish')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $roles = $pdo->query(
            "SELECT DISTINCT rp.role_id FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = 'dashboard.view'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        foreach ($roles as $roleId) foreach ($permissions as $permissionId) $grant->execute([(int)$roleId, (int)$permissionId]);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE slug IN ('pages.view','pages.manage','pages.publish'))");
        $pdo->exec("DELETE FROM permissions WHERE slug IN ('pages.view','pages.manage','pages.publish')");
        $pdo->exec('DROP TABLE IF EXISTS pages');
    },
];
