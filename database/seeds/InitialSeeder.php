<?php

declare(strict_types=1);

namespace Database\Seeds;

use PDO;

final class InitialSeeder
{
    public function run(PDO $pdo, string $adminName, string $adminEmail, string $passwordHash): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->exec("INSERT IGNORE INTO roles (name, slug) VALUES ('Super Admin','super-admin'), ('Administrator','administrator'), ('User','user')");
            $pdo->exec("INSERT IGNORE INTO permissions (name, slug) VALUES ('Full administration','admin.*')");
            $roleId = (int) $pdo->query("SELECT id FROM roles WHERE slug='super-admin' LIMIT 1")->fetchColumn();
            $permissionId = (int) $pdo->query("SELECT id FROM permissions WHERE slug='admin.*' LIMIT 1")->fetchColumn();
            $statement = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            $statement->execute([$roleId, $permissionId]);
            $statement = $pdo->prepare('INSERT INTO users (role_id,name,email,password_hash,status,email_verified_at) VALUES (?, ?, ?, ?, "active", UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name), password_hash=VALUES(password_hash), role_id=VALUES(role_id)');
            $statement->execute([$roleId, $adminName, strtolower(trim($adminEmail)), $passwordHash]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}
