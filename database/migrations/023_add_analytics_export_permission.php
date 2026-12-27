<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)')->execute(['Export analytics reports', 'analytics.export']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->prepare('DELETE FROM permissions WHERE slug = ?')->execute(['analytics.export']);
    },
];
