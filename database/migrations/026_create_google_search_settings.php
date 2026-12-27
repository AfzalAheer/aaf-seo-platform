<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE google_search_settings (
            id TINYINT UNSIGNED PRIMARY KEY,
            api_key_ciphertext TEXT NOT NULL,
            api_key_nonce VARCHAR(64) NOT NULL,
            api_key_tag VARCHAR(64) NOT NULL,
            search_engine_id VARCHAR(255) NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View Google Custom Search settings', 'google_search.view']);
        $permission->execute(['Manage Google Custom Search settings', 'google_search.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS google_search_settings');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['google_search.view', 'google_search.manage']);
    },
];
