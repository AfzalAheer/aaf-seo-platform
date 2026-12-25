<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Records and reads privacy-minimized authentication events for administrators.
 * Raw IP addresses, submitted identifiers and full user-agent strings are never
 * persisted in this dedicated event stream.
 */
final class AdminLoginHistoryService
{
    private const EVENT_TYPES = ['login_success', 'login_failure', 'mfa_failure', 'logout'];

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $appKey
    ) {
    }

    public function recordLogin(
        ?int $userId,
        string $email,
        string $ip,
        string $userAgent,
        bool $successful,
        string $eventType = '',
        string $authMethod = 'password'
    ): void {
        $type = $eventType !== '' ? $eventType : ($successful ? 'login_success' : 'login_failure');
        $this->record($userId, $email, $ip, $userAgent, $type, $authMethod);
    }

    public function recordLogout(int $userId, string $ip, string $userAgent): void
    {
        $this->record($userId, '', $ip, $userAgent, 'logout', 'session');
    }

    /** @return list<array{name:string,event:string,method:string,browser:string,created_at:string}> */
    public function latest(int $limit = 9): array
    {
        $limit = max(1, min(9, $limit));
        $statement = $this->pdo->prepare(
            "SELECT COALESCE(u.name, 'Administrator account') AS name,
                    e.event_type, e.auth_method, e.browser_family, e.occurred_at
             FROM admin_auth_events e
             LEFT JOIN users u ON u.id = e.user_id
             WHERE e.user_id IS NULL OR EXISTS (
                 SELECT 1 FROM role_permissions rp
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE rp.role_id = u.role_id AND p.slug IN ('dashboard.view', 'admin.*')
             )
             ORDER BY e.occurred_at DESC, e.id DESC
             LIMIT {$limit}"
        );
        $statement->execute();

        $rows = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = [
                'name' => (string) ($row['name'] ?? 'Administrator account'),
                'event' => match ((string) ($row['event_type'] ?? '')) {
                    'login_success' => 'Successful sign-in',
                    'login_failure' => 'Failed sign-in',
                    'mfa_failure' => 'Multi-factor verification failed',
                    'logout' => 'Signed out',
                    default => 'Authentication event',
                },
                'method' => self::safeAuthMethod((string) ($row['auth_method'] ?? '')),
                'browser' => (string) ($row['browser_family'] ?? 'Unknown browser'),
                'created_at' => (string) ($row['occurred_at'] ?? ''),
            ];
        }
        return $rows;
    }

    public function pruneOlderThan(int $retentionDays = 90): int
    {
        $days = max(1, min(365, $retentionDays));
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $statement = $this->pdo->prepare('DELETE FROM admin_auth_events WHERE occurred_at < ?');
        $statement->execute([$cutoff]);
        return $statement->rowCount();
    }

    private function record(
        ?int $userId,
        string $email,
        string $ip,
        string $userAgent,
        string $eventType,
        string $authMethod
    ): void {
        if (!in_array($eventType, self::EVENT_TYPES, true)) {
            return;
        }
        $adminId = $this->resolveAdminId($userId, $email);
        if ($adminId === null) {
            return;
        }

        $key = $this->appKey;
        $identifier = trim(strtolower($email));
        $identifierFingerprint = $key !== '' && $identifier !== ''
            ? hash_hmac('sha256', $identifier, $key)
            : null;
        $validIp = filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '';
        $sourceFingerprint = $key !== '' && $validIp !== ''
            ? hash_hmac('sha256', $validIp, $key)
            : null;

        $statement = $this->pdo->prepare(
            'INSERT INTO admin_auth_events
                (user_id, identifier_fingerprint, event_type, auth_method, source_fingerprint, browser_family, occurred_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $adminId,
            $identifierFingerprint,
            $eventType,
            self::safeAuthMethod($authMethod),
            $sourceFingerprint,
            self::browserFamily($userAgent),
            gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function resolveAdminId(?int $userId, string $email): ?int
    {
        if ($userId !== null && $userId > 0) {
            $statement = $this->pdo->prepare(
                "SELECT u.id FROM users u
                 INNER JOIN role_permissions rp ON rp.role_id = u.role_id
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE u.id = ? AND p.slug IN ('dashboard.view', 'admin.*')
                 LIMIT 1"
            );
            $statement->execute([$userId]);
        } elseif (trim($email) !== '') {
            $statement = $this->pdo->prepare(
                "SELECT u.id FROM users u
                 INNER JOIN role_permissions rp ON rp.role_id = u.role_id
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE LOWER(u.email) = LOWER(?) AND p.slug IN ('dashboard.view', 'admin.*')
                 LIMIT 1"
            );
            $statement->execute([trim($email)]);
        } else {
            return null;
        }
        $id = $statement->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    private static function browserFamily(string $userAgent): string
    {
        $ua = strtolower(substr($userAgent, 0, 255));
        if ($ua === '') return 'Unknown';
        if (str_contains($ua, 'edg/')) return 'Edge';
        if (str_contains($ua, 'opr/') || str_contains($ua, 'opera')) return 'Opera';
        if (str_contains($ua, 'firefox/')) return 'Firefox';
        if (str_contains($ua, 'chrome/') && !str_contains($ua, 'chromium/')) return 'Chrome';
        if (str_contains($ua, 'safari/') && !str_contains($ua, 'chrome/')) return 'Safari';
        return 'Other';
    }

    private static function safeAuthMethod(string $method): string
    {
        return in_array($method, ['password', 'password+totp', 'password+recovery', 'session'], true)
            ? $method
            : 'other';
    }
}
