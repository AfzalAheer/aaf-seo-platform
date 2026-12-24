<?php

declare(strict_types=1);

return ['up' => static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE analytics_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        path VARCHAR(300) NOT NULL,
        tool_slug VARCHAR(150) NULL,
        country_code CHAR(2) NULL,
        device_type VARCHAR(16) NOT NULL,
        visitor_hash CHAR(64) NOT NULL,
        referrer_host VARCHAR(253) NULL,
        INDEX idx_analytics_created (created_at),
        INDEX idx_analytics_visitor_created (visitor_hash, created_at),
        INDEX idx_analytics_tool_created (tool_slug, created_at),
        INDEX idx_analytics_country_created (country_code, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}];
