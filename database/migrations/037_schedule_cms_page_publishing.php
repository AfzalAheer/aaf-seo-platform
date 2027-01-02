<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->prepare('INSERT IGNORE INTO scheduled_tasks (task_key, cron_expression, enabled) VALUES (?, ?, 1)')
            ->execute(['publish_scheduled_pages', '* * * * *']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->prepare('DELETE FROM scheduled_tasks WHERE task_key=?')->execute(['publish_scheduled_pages']);
    },
];
