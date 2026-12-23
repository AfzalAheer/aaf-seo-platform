<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE settings (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `group` VARCHAR(100) NOT NULL,
            `key` VARCHAR(150) NOT NULL,
            `value` LONGTEXT NULL,
            is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
            autoload TINYINT(1) NOT NULL DEFAULT 0,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_setting ( `group`, `key`),
            INDEX idx_settings_autoload (autoload)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE feature_flags (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL UNIQUE,
            enabled TINYINT(1) NOT NULL DEFAULT 0,
            conditions_json JSON NULL,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE admin_audit_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            actor_id BIGINT UNSIGNED NULL,
            action VARCHAR(150) NOT NULL,
            entity_type VARCHAR(100) NOT NULL,
            entity_id VARCHAR(190) NULL,
            old_values JSON NULL,
            new_values JSON NULL,
            ip_address VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_actor_created (actor_id, created_at),
            INDEX idx_audit_entity (entity_type, entity_id),
            CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
