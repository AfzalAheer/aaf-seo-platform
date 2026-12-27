<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $statement = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $statement->execute(['View safe theme builder', 'themes.builder.view']);
        $statement->execute(['Manage safe theme builder', 'themes.builder.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['themes.builder.view', 'themes.builder.manage']);
    },
];
