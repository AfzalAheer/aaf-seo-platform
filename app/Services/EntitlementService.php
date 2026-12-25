<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use InvalidArgumentException;

final class EntitlementService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function hasActive(int $userId, string $entitlementKey): bool
    {
        if ($userId < 1 || !preg_match('/^[a-z0-9][a-z0-9._:-]{0,99}$/', $entitlementKey)) {
            return false;
        }
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM user_entitlements
             WHERE user_id = ? AND entitlement_key = ? AND status = 'active'
               AND starts_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
             LIMIT 1"
        );
        $statement->execute([$userId, $entitlementKey]);
        return $statement->fetchColumn() !== false;
    }

    /**
     * Grant only from trusted server-side payment/admin workflows.
     * Never call this method directly from an unauthenticated public route.
     */
    public function grant(
        int $userId,
        string $entitlementKey,
        string $source,
        ?string $externalReference = null,
        ?string $expiresAt = null
    ): void {
        if ($userId < 1 || !preg_match('/^[a-z0-9][a-z0-9._:-]{0,99}$/', $entitlementKey)
            || !preg_match('/^[a-z0-9][a-z0-9._-]{0,39}$/', $source)) {
            throw new InvalidArgumentException('Invalid entitlement grant details.');
        }
        if ($externalReference !== null && (trim($externalReference) === '' || strlen($externalReference) > 191)) {
            throw new InvalidArgumentException('Invalid entitlement provider reference.');
        }
        if ($expiresAt !== null) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expiresAt, new \DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d H:i:s') !== $expiresAt) {
                throw new InvalidArgumentException('Entitlement expiry must use UTC Y-m-d H:i:s.');
            }
        }

        if ($externalReference === null) {
            $statement = $this->pdo->prepare(
                "INSERT INTO user_entitlements (user_id, entitlement_key, status, source, starts_at, expires_at)
                 VALUES (?, ?, 'active', ?, UTC_TIMESTAMP(), ?)"
            );
            $statement->execute([$userId, $entitlementKey, $source, $expiresAt]);
            return;
        }

        $statement = $this->pdo->prepare(
            "INSERT INTO user_entitlements (user_id, entitlement_key, status, source, external_reference, starts_at, expires_at)
             VALUES (?, ?, 'active', ?, ?, UTC_TIMESTAMP(), ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), entitlement_key = VALUES(entitlement_key),
                 status = 'active', starts_at = UTC_TIMESTAMP(), expires_at = VALUES(expires_at), updated_at = UTC_TIMESTAMP()"
        );
        $statement->execute([$userId, $entitlementKey, $source, $externalReference, $expiresAt]);
    }

    public function revoke(int $userId, string $entitlementKey, string $source, ?string $externalReference = null): int
    {
        if ($userId < 1 || !preg_match('/^[a-z0-9][a-z0-9._:-]{0,99}$/', $entitlementKey)
            || !preg_match('/^[a-z0-9][a-z0-9._-]{0,39}$/', $source)) {
            return 0;
        }
        $sql = "UPDATE user_entitlements SET status = 'revoked', updated_at = UTC_TIMESTAMP()
                WHERE user_id = ? AND entitlement_key = ? AND source = ?";
        $params = [$userId, $entitlementKey, $source];
        if ($externalReference !== null) {
            $sql .= ' AND external_reference = ?';
            $params[] = $externalReference;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }
}
