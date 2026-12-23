<?php

/**
 * core/Database/Connection.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Database;

use PDO;
use PDOException;

/**
 * Connection class implementation.
 */
final class Connection
{
    private ?PDO $pdo = null;

    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Execute the getPdo operation.
     *
     * @return mixed
     */
    public function getPdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['host'],
            $this->config['port'] ?? 3306,
            $this->config['database'],
            $this->config['charset'] ?? 'utf8mb4'
        );
        try {
            $this->pdo = new PDO($dsn, (string) $this->config['username'], (string) ($this->config['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new PDOException('Database connection failed: ' . $exception->getMessage(), (int) $exception->getCode(), $exception);
        }
        return $this->pdo;
    }
}
