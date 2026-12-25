<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("ALTER TABLE tools ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER name");
        $pdo->exec("ALTER TABLE tools ADD COLUMN meta_keywords VARCHAR(500) NULL AFTER meta_description");
        $pdo->exec("CREATE TABLE tool_slug_history (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tool_id BIGINT UNSIGNED NOT NULL,
            old_slug VARCHAR(150) NOT NULL,
            new_slug VARCHAR(150) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tool_old_slug (old_slug),
            INDEX idx_tool_slug_history_tool (tool_id, created_at),
            CONSTRAINT fk_tool_slug_history_tool FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("UPDATE tools SET sort_order = id WHERE sort_order = 0");
        $pdo->exec("CREATE INDEX idx_tools_active_sort ON tools (is_active, sort_order, name)");
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DROP TABLE IF EXISTS tool_slug_history");
        $pdo->exec("DROP INDEX idx_tools_active_sort ON tools");
        $pdo->exec("ALTER TABLE tools DROP COLUMN meta_keywords, DROP COLUMN sort_order");
    },
];
