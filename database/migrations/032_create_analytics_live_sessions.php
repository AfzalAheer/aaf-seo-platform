<?php

declare(strict_types=1);

return ['up' => static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE analytics_live_sessions (
        visitor_hash CHAR(64) PRIMARY KEY,
        last_seen DATETIME NOT NULL,
        current_path VARCHAR(300) NOT NULL,
        country_code CHAR(2) NULL,
        device_type VARCHAR(16) NOT NULL,
        browser_name VARCHAR(80) NOT NULL DEFAULT 'Unknown',
        platform_name VARCHAR(80) NOT NULL DEFAULT 'Unknown',
        ip_encrypted TEXT NULL
    )");
    $pdo->exec('CREATE INDEX idx_live_sessions_seen ON analytics_live_sessions (last_seen)');
}];
