<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $statement = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $statement->execute(['Send a single administrative email', 'mail.send']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->prepare('DELETE FROM permissions WHERE slug = ?')->execute(['mail.send']);
    },
];
