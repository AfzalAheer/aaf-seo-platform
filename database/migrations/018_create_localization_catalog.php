<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE locales (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            locale_code VARCHAR(35) NOT NULL UNIQUE,
            name VARCHAR(80) NOT NULL,
            is_default TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_locales_active (is_active, is_default)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE locale_strings (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            locale_id BIGINT UNSIGNED NOT NULL,
            message_key VARCHAR(120) NOT NULL,
            translation VARCHAR(4000) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_locale_message (locale_id, message_key),
            CONSTRAINT fk_locale_string_locale FOREIGN KEY (locale_id) REFERENCES locales(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("INSERT INTO locales (locale_code, name, is_default, is_active) VALUES ('en', 'English', 1, 1)");
        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View language catalog', 'localization.view']);
        $permission->execute(['Manage language catalog', 'localization.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS locale_strings');
        $pdo->exec('DROP TABLE IF EXISTS locales');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['localization.view', 'localization.manage']);
    },
];
