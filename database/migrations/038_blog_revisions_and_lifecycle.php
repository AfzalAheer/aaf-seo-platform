<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("ALTER TABLE posts
            ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            ADD COLUMN archived_at DATETIME NULL,
            ADD COLUMN deleted_at DATETIME NULL,
            ADD COLUMN og_title VARCHAR(255) NULL,
            ADD COLUMN og_description VARCHAR(500) NULL,
            ADD COLUMN og_image VARCHAR(500) NULL,
            ADD INDEX idx_posts_deleted_status (deleted_at,status)");
        $pdo->exec("CREATE TABLE post_revisions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            post_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL,
            excerpt VARCHAR(500) NULL,
            content_html LONGTEXT NOT NULL,
            metadata_json LONGTEXT NULL,
            created_by BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_post_revisions_post_created (post_id,created_at),
            CONSTRAINT fk_post_revisions_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE,
            CONSTRAINT fk_post_revisions_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS post_revisions');
        $pdo->exec("ALTER TABLE posts DROP INDEX idx_posts_deleted_status,
            DROP COLUMN updated_at,
            DROP COLUMN archived_at,
            DROP COLUMN deleted_at,
            DROP COLUMN og_title,
            DROP COLUMN og_description,
            DROP COLUMN og_image");
    },
];
