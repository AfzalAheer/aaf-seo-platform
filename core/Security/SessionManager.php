<?php

declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;
use PDO;

final class SessionManager
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function track(int $userId, string $sessionId, string $ipAddress, string $deviceLabel): void
    {
        $hash = hash('sha256', $sessionId);
        $statement = $this->connection->getPdo()->prepare(
            'INSERT INTO user_sessions (user_id, session_id_hash, ip_address, device_label, last_active_at)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), device_label = VALUES(device_label), last_active_at = UTC_TIMESTAMP(), revoked_at = NULL'
        );
        $statement->execute([$userId, $hash, $ipAddress, $deviceLabel]);
    }

    public function touch(string $sessionId): void
    {
        $statement = $this->connection->getPdo()->prepare('UPDATE user_sessions SET last_active_at = UTC_TIMESTAMP() WHERE session_id_hash = ? AND revoked_at IS NULL');
        $statement->execute([hash('sha256', $sessionId)]);
    }

    public function revoke(int $userId, ?int $sessionDatabaseId = null): void
    {
        $pdo = $this->connection->getPdo();
        if ($sessionDatabaseId !== null) {
            $statement = $pdo->prepare('UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ?');
            $statement->execute([$sessionDatabaseId, $userId]);
            return;
        }
        $statement = $pdo->prepare('UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ?');
        $statement->execute([$userId]);
    }

    public function activeSessions(int $userId): array
    {
        $statement = $this->connection->getPdo()->prepare(
            'SELECT id, ip_address, device_label, last_active_at, created_at FROM user_sessions
             WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_active_at DESC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
