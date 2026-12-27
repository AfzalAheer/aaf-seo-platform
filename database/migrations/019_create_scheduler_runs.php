<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE scheduler_runs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            task_name VARCHAR(80) NOT NULL,
            status VARCHAR(24) NOT NULL,
            started_at DATETIME NOT NULL,
            finished_at DATETIME NULL,
            duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
            details_json JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_scheduler_runs_task_started (task_name, started_at),
            INDEX idx_scheduler_runs_status_started (status, started_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View scheduled task health', 'scheduler.view']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS scheduler_runs');
        $pdo->prepare('DELETE FROM permissions WHERE slug = ?')->execute(['scheduler.view']);
    },
];
