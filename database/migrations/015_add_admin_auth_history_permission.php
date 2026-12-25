<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE admin_auth_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NULL,
            identifier_fingerprint CHAR(64) NULL,
            event_type VARCHAR(32) NOT NULL,
            auth_method VARCHAR(40) NOT NULL DEFAULT 'password',
            source_fingerprint CHAR(64) NULL,
            browser_family VARCHAR(40) NULL,
            occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_auth_occurred (occurred_at, id),
            INDEX idx_admin_auth_user_occurred (user_id, occurred_at),
            CONSTRAINT fk_admin_auth_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $statement = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $statement->execute(['View administrator sign-in history', 'auth.audit.view']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS admin_auth_events');
        $statement = $pdo->prepare('DELETE FROM permissions WHERE slug = ?');
        $statement->execute(['auth.audit.view']);
    },
];
