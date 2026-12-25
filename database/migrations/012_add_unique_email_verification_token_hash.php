<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec('ALTER TABLE email_verification_tokens ADD UNIQUE KEY uq_email_verification_token_hash (token_hash)');
    },
];
