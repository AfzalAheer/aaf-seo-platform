<?php

/**
 * core/Security/RbacManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;
use PDO;

/**
 * RbacManager class implementation.
 */
final class RbacManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly Connection|\PDO $connection)
    {
    }

    /**
     * Execute the hasPermission operation.
     *
     * @return mixed
     */
    public function hasPermission(int $roleId, string $permission): bool
    {
        $sql = 'SELECT 1 FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id = ? AND p.slug = ? LIMIT 1';
        $pdo = $this->connection instanceof Connection ? $this->connection->getPdo() : $this->connection;
        $statement = $pdo->prepare($sql);
        $statement->execute([$roleId, $permission]);
        return (bool) $statement->fetchColumn();
    }
}
