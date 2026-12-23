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
        if (!$this->rateLimiter->allow('login:' . strtolower($email) . ':' . $ip, 5, 900)) {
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
        return $user;
    }

    /**
     * Execute the hashPassword operation.
     *
     * @return mixed
     */
    public function hashPassword(string $password): string
    {
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        if (!is_string($hash)) {
            throw new \RuntimeException('Password hashing failed');
        }
        return $hash;
    }
}
