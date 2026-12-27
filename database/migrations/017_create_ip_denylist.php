<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE ip_denylist (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_fingerprint CHAR(64) NOT NULL UNIQUE,
            label VARCHAR(100) NOT NULL,
            reason VARCHAR(255) NULL,
            expires_at DATETIME NULL,
            created_by BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ip_denylist_expiry (expires_at),
            CONSTRAINT fk_ip_denylist_actor FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View IP access rules', 'security.ip.view']);
        $permission->execute(['Manage IP access rules', 'security.ip.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS ip_denylist');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['security.ip.view', 'security.ip.manage']);
    },
];
