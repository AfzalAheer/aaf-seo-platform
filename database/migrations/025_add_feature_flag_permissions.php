<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $flags = $pdo->prepare('INSERT IGNORE INTO feature_flags (name, enabled) VALUES (?, ?)');
        foreach ([
            ['user_registration', 1],
            ['guest_tool_access', 1],
            ['premium_tools_enabled', 1],
        ] as $flag) $flags->execute($flag);
        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View platform feature controls', 'features.view']);
        $permission->execute(['Manage platform feature controls', 'features.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->prepare('DELETE FROM feature_flags WHERE name IN (?, ?, ?)')->execute(['user_registration', 'guest_tool_access', 'premium_tools_enabled']);
        $pdo->exec('DELETE FROM permissions WHERE slug IN (\'features.view\', \'features.manage\')');
    },
];
