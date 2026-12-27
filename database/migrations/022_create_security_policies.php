<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE security_policies (
            policy_key VARCHAR(64) PRIMARY KEY,
            policy_value SMALLINT UNSIGNED NOT NULL,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $insert = $pdo->prepare('INSERT INTO security_policies (policy_key, policy_value) VALUES (?, ?)');
        foreach ([
            ['login_ip_attempts', 20],
            ['login_email_ip_attempts', 5],
            ['registration_per_hour', 5],
            ['password_reset_per_hour', 5],
            ['two_factor_attempts', 5],
        ] as $policy) $insert->execute($policy);

        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View security rate limits', 'security.policy.view']);
        $permission->execute(['Manage security rate limits', 'security.policy.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS security_policies');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['security.policy.view', 'security.policy.manage']);
    },
];
