<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE scheduled_tasks (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            task_key VARCHAR(64) NOT NULL UNIQUE,
            cron_expression VARCHAR(100) NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            last_run_at DATETIME NULL,
            last_status VARCHAR(24) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $insert = $pdo->prepare('INSERT INTO scheduled_tasks (task_key, cron_expression, enabled) VALUES (?, ?, 1)');
        $insert->execute(['sitemap_rebuild', '0 2 * * *']);
        $insert->execute(['cleanup_tokens', '30 2 * * *']);
        $insert->execute(['cache_cleanup', '0 3 * * 0']);
        $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)')->execute(['Manage scheduled tasks', 'scheduler.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS scheduled_tasks');
        $pdo->prepare('DELETE FROM permissions WHERE slug = ?')->execute(['scheduler.manage']);
    },
];
