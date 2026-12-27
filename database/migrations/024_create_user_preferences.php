<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE user_preferences (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            preference_key VARCHAR(64) NOT NULL,
            preference_value VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_preference (user_id, preference_key),
            CONSTRAINT fk_user_preference_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View user preferences', 'users.preferences.view']);
        $permission->execute(['Manage user preferences', 'users.preferences.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS user_preferences');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['users.preferences.view', 'users.preferences.manage']);
    },
];
