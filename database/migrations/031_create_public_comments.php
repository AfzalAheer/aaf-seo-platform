<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS public_comments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            content_type VARCHAR(16) NOT NULL,
            content_key VARCHAR(191) NOT NULL,
            author_name VARCHAR(80) NOT NULL,
            author_email VARCHAR(190) NULL,
            body TEXT NOT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'pending',
            ip_hash CHAR(64) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_public_comments_page_status (content_type, content_key, status, created_at),
            INDEX idx_public_comments_status_created (status, created_at),
            CONSTRAINT chk_public_comments_type CHECK (content_type IN ('tool', 'article')),
            CONSTRAINT chk_public_comments_status CHECK (status IN ('pending', 'approved', 'rejected'))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS public_comments');
    },
];
