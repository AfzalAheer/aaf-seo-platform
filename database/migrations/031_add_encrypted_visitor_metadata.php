<?php

declare(strict_types=1);

return ['up' => static function (PDO $pdo): void {
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $columns = [
        'ip_encrypted' => $driver === 'mysql' ? 'TEXT NULL' : 'TEXT NULL',
        'browser_name' => $driver === 'mysql' ? 'VARCHAR(80) NOT NULL DEFAULT \'Unknown\'' : 'TEXT NOT NULL DEFAULT \'Unknown\'',
        'platform_name' => $driver === 'mysql' ? 'VARCHAR(80) NOT NULL DEFAULT \'Unknown\'' : 'TEXT NOT NULL DEFAULT \'Unknown\'',
    ];
    foreach ($columns as $column => $definition) {
        try {
            $pdo->exec('ALTER TABLE analytics_events ADD COLUMN ' . $column . ' ' . $definition);
        } catch (Throwable $exception) {
            $message = strtolower($exception->getMessage());
            if (!str_contains($message, 'duplicate column') && !str_contains($message, 'already exists')) throw $exception;
        }
    }
}];
