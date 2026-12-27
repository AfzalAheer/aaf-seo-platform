<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("ALTER TABLE tools ADD COLUMN addon_slug VARCHAR(150) NULL AFTER class_name");
        $pdo->exec("ALTER TABLE tools ADD COLUMN addon_tool_key VARCHAR(150) NULL AFTER addon_slug");
        $pdo->exec("CREATE UNIQUE INDEX uq_tools_addon_source ON tools (addon_slug, addon_tool_key)");
        $pdo->exec("CREATE INDEX idx_tools_addon_slug ON tools (addon_slug)");
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DROP INDEX uq_tools_addon_source ON tools");
        $pdo->exec("DROP INDEX idx_tools_addon_slug ON tools");
        $pdo->exec("ALTER TABLE tools DROP COLUMN addon_tool_key, DROP COLUMN addon_slug");
    },
];
