<?php

declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;

final class AuditLogger
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function log(?int $actorId, string $action, string $entityType, string|int|null $entityId, mixed $old = null, mixed $new = null, ?string $ip = null): void
    {
        $statement = $this->connection->getPdo()->prepare(
            'INSERT INTO admin_audit_logs (actor_id, action, entity_type, entity_id, old_values, new_values, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $actorId, $action, $entityType, $entityId === null ? null : (string) $entityId,
            $old === null ? null : json_encode($old, JSON_UNESCAPED_SLASHES),
            $new === null ? null : json_encode($new, JSON_UNESCAPED_SLASHES),
            $ip,
        ]);
    }
}
