<?php

declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;
use PDO;

/** Tracks hashed session identifiers and supports per-session revocation. */
final class SessionManager
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function track(int $userId, string $sessionId, string $ipAddress, string $deviceLabel): void
    {
        if ($userId < 1 || $sessionId === '') {
            throw new \InvalidArgumentException('A user and session identifier are required.');
        }
        $statement = $this->connection->getPdo()->prepare(
            'INSERT INTO user_sessions (user_id, session_id_hash, ip_address, device_label, last_active_at)
             VALUES (?, ?, ?, ?, ' . $this->utcNowExpression() . ')'
        );
        // A revoked session hash is never reactivated. Login must rotate to a
        // fresh PHP session ID before a new row is inserted.
        $statement->execute([$userId, hash('sha256', $sessionId), $ipAddress, $deviceLabel]);
    }

    public function touch(string $sessionId): void
    {
        $statement = $this->connection->getPdo()->prepare(
            'UPDATE user_sessions SET last_active_at = ' . $this->utcNowExpression()
            . ' WHERE session_id_hash = ? AND revoked_at IS NULL'
        );
        $statement->execute([hash('sha256', $sessionId)]);
    }

    public function revoke(int $userId, ?int $sessionDatabaseId = null): void
    {
        $pdo = $this->connection->getPdo();
        if ($sessionDatabaseId !== null) {
            $statement = $pdo->prepare(
                'UPDATE user_sessions SET revoked_at = ' . $this->utcNowExpression() . ' WHERE id = ? AND user_id = ?'
            );
            $statement->execute([$sessionDatabaseId, $userId]);
            return;
        }
        $statement = $pdo->prepare(
            'UPDATE user_sessions SET revoked_at = ' . $this->utcNowExpression() . ' WHERE user_id = ?'
        );
        $statement->execute([$userId]);
    }

    public function revokeCurrent(int $userId, string $sessionId): void
    {
        $statement = $this->connection->getPdo()->prepare(
            'UPDATE user_sessions SET revoked_at = ' . $this->utcNowExpression()
            . ' WHERE user_id = ? AND session_id_hash = ? AND revoked_at IS NULL'
        );
        $statement->execute([$userId, hash('sha256', $sessionId)]);
    }

    public function isActive(int $userId, string $sessionId): bool
    {
        $statement = $this->connection->getPdo()->prepare(
            'SELECT 1 FROM user_sessions WHERE user_id = ? AND session_id_hash = ? AND revoked_at IS NULL LIMIT 1'
        );
        $statement->execute([$userId, hash('sha256', $sessionId)]);
        return (bool) $statement->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public function activeSessions(int $userId): array
    {
        $statement = $this->connection->getPdo()->prepare(
            'SELECT id, ip_address, device_label, last_active_at, created_at FROM user_sessions
             WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_active_at DESC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function utcNowExpression(): string
    {
        return $this->connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'UTC_TIMESTAMP()'
            : 'CURRENT_TIMESTAMP';
    }
}
