<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE installed_addons (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(150) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            version VARCHAR(50) NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'inactive',
            license_key_encrypted TEXT NULL,
            license_status VARCHAR(30) NULL,
            license_verified_at DATETIME NULL,
            manifest_json JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE addon_history_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            addon_id BIGINT UNSIGNED NULL,
            slug VARCHAR(150) NOT NULL,
            action VARCHAR(100) NOT NULL,
            details_json JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_addon_history_slug_created (slug, created_at),
            CONSTRAINT fk_addon_history_addon FOREIGN KEY (addon_id) REFERENCES installed_addons(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE installed_themes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(150) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            version VARCHAR(50) NOT NULL,
            parent_slug VARCHAR(150) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 0,
            settings_json JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_themes_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE navigation_menus (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            location VARCHAR(100) NOT NULL,
            label VARCHAR(150) NOT NULL,
            url VARCHAR(500) NOT NULL,
            parent_id BIGINT UNSIGNED NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            INDEX idx_navigation_location_sort (location, sort_order),
            CONSTRAINT fk_navigation_parent FOREIGN KEY (parent_id) REFERENCES navigation_menus(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
