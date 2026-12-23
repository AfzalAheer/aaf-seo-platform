<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE tool_categories (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(150) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            icon VARCHAR(100) NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            meta_title VARCHAR(255) NULL,
            meta_description VARCHAR(500) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            INDEX idx_category_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE tools (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id BIGINT UNSIGNED NOT NULL,
            slug VARCHAR(150) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            class_name VARCHAR(255) NOT NULL,
            icon VARCHAR(100) NULL,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
            captcha_enabled TINYINT(1) NOT NULL DEFAULT 0,
            access_level VARCHAR(30) NOT NULL DEFAULT 'public',
            views_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            uses_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            meta_title VARCHAR(255) NULL,
            meta_description VARCHAR(500) NULL,
            canonical_url VARCHAR(500) NULL,
            long_article_html LONGTEXT NULL,
            settings_json JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tools_category_active (category_id, is_active),
            CONSTRAINT fk_tools_category FOREIGN KEY (category_id) REFERENCES tool_categories(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE tool_usage_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NULL,
            tool_id BIGINT UNSIGNED NOT NULL,
            ip_address VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_usage_tool_created (tool_id, created_at),
            CONSTRAINT fk_usage_tool FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE,
            CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE user_favorite_tools (
            user_id BIGINT UNSIGNED NOT NULL,
            tool_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, tool_id),
            CONSTRAINT fk_favorite_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_favorite_tool FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
