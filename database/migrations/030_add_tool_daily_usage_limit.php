<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("ALTER TABLE tools ADD COLUMN daily_limit INT UNSIGNED NOT NULL DEFAULT 0 AFTER access_level");
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("ALTER TABLE tools DROP COLUMN daily_limit");
    },
];
