<?php

/**
 * core/Security/RbacManager.php component for the AAF platform.
 */
declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;
use PDO;

/** Resolves exact permissions and explicit global/domain wildcards. */
final class RbacManager
{
    public function __construct(private readonly Connection|PDO $connection)
    {
    }

    public function hasPermission(int $roleId, string $permission): bool
    {
        $validExact = preg_match('/^[a-z0-9_-]+(?:\.[a-z0-9_-]+)*$/', $permission) === 1;
        $validWildcard = preg_match('/^[a-z0-9_-]+\.\*$/', $permission) === 1;
        if ($roleId < 1 || (!$validExact && !$validWildcard)) {
            return false;
        }

        $candidates = [$permission, 'admin.*'];
        $segments = explode('.', $permission);
        if (count($segments) > 1) {
            $candidates[] = $segments[0] . '.*';
        }
        $candidates = array_values(array_unique($candidates));
        $placeholders = implode(', ', array_fill(0, count($candidates), '?'));

        $pdo = $this->connection instanceof Connection ? $this->connection->getPdo() : $this->connection;
        $statement = $pdo->prepare(
            "SELECT 1 FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND p.slug IN ({$placeholders})
             LIMIT 1"
        );
        $statement->execute(array_merge([$roleId], $candidates));
        return (bool) $statement->fetchColumn();
    }
}
