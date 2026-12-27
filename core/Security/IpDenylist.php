<?php

declare(strict_types=1);

namespace AAF\\Security;

use PDO;

final class IpDenylist
{
    public function isDenied(PDO $pdo, string $appKey, string $ipAddress): bool
    {
        if (strlen($appKey) < 32 || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $packed = inet_pton($ipAddress);
        if ($packed === false) {
            return false;
        }

        $fingerprint = hash_hmac('sha256', $packed, $appKey);
        $statement = $pdo->prepare(
            'SELECT 1 FROM ip_denylist
             WHERE ip_fingerprint = ? AND (expires_at IS NULL OR expires_at > ?)
             LIMIT 1'
        );
        $statement->execute([$fingerprint, gmdate('Y-m-d H:i:s')]);
        return (bool) $statement->fetchColumn();
    }
}
