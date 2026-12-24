<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND index_name = ?'
        );
        $statement->execute(['password_reset_tokens', 'uq_password_reset_token_hash']);
        if ((int) $statement->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE password_reset_tokens ADD UNIQUE KEY uq_password_reset_token_hash (token_hash)');
        }
    },
];
