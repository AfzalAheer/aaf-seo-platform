<?php

/**
 * core/Security/AuthManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use AAF\Database\Connection;
use PDO;

/**
 * AuthManager class implementation.
 */
final class AuthManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly RateLimiter $rateLimiter,
        private readonly IpGuard $ipGuard
    ) {
    }

    /**
     * Execute the attempt operation.
     *
     * @return mixed
     */
    public function attempt(string $email, string $password, string $ip): ?array
    {
        if (!$this->ipGuard->allowed($ip)) {
            return null;
        }
        $pdo = $this->connection->getPdo();
        $policy = new SecurityPolicy();
        $ipLimit = $policy->getInt($pdo, 'login_ip_attempts');
        $emailIpLimit = $policy->getInt($pdo, 'login_email_ip_attempts');
        if (!$this->rateLimiter->allow('login-ip:' . $ip, $ipLimit, 900)
            || !$this->rateLimiter->allow('login:' . strtolower($email) . ':' . $ip, $emailIpLimit, 900)) {
            return null;
        }
        $statement = $this->connection->getPdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([strtolower(trim($email))]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($user) || !password_verify($password, (string) $user['password_hash'])) {
            return null;
        }
        if ((string) $user['status'] !== 'active') {
            return null;
        }

        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $options = defined('PASSWORD_ARGON2ID')
            ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]
            : ['cost' => 12];
        if (password_needs_rehash((string) $user['password_hash'], $algorithm, $options)) {
            $updatedHash = password_hash($password, $algorithm, $options);
            if (is_string($updatedHash)) {
                $update = $this->connection->getPdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $update->execute([$updatedHash, (int) $user['id']]);
                $user['password_hash'] = $updatedHash;
            }
        }
        return $user;
    }

    /**
     * Execute the hashPassword operation.
     *
     * @return mixed
     */
    public function hashPassword(string $password): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $options = defined('PASSWORD_ARGON2ID')
            ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]
            : ['cost' => 12];
        $hash = password_hash($password, $algorithm, $options);
        if (!is_string($hash)) {
            throw new \RuntimeException('Password hashing failed');
        }
        return $hash;
    }
}
