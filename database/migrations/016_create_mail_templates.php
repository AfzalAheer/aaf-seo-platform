<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("CREATE TABLE mail_templates (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            template_key VARCHAR(64) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            subject VARCHAR(180) NOT NULL,
            body_text TEXT NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $templates = [
            ['password_reset', 'Password reset', 'Reset your {{app_name}} password', "A password reset was requested for your account.\n\nOpen this link within {{expires_minutes}} minutes:\n{{reset_url}}\n\nIf you did not request this, ignore this email."],
            ['email_verification', 'Email verification', 'Verify your {{app_name}} email address', "A new account was created with this email address.\n\nVerify your email within {{expires_minutes}} minutes:\n{{verification_url}}\n\nIf you did not create this account, ignore this email."],
            ['admin_notice', 'Administrator notice', 'A notice from {{app_name}}', "This is an administrative notice from {{app_name}}.\n\nFor assistance, contact {{support_email}}."],
        ];
        $insert = $pdo->prepare(
            'INSERT INTO mail_templates (template_key, name, subject, body_text, is_active) VALUES (?, ?, ?, ?, 1)'
        );
        foreach ($templates as $template) {
            $insert->execute($template);
        }

        $permission = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        $permission->execute(['View mail templates', 'mail.templates.view']);
        $permission->execute(['Manage mail templates', 'mail.templates.manage']);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS mail_templates');
        $pdo->prepare('DELETE FROM permissions WHERE slug IN (?, ?)')->execute(['mail.templates.view', 'mail.templates.manage']);
    },
];
