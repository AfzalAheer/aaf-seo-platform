<?php

/**
 * core/Database/QueryBuilder.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Database;

use InvalidArgumentException;
use PDO;

/**
 * QueryBuilder class implementation.
 */
final class QueryBuilder
{
    private const ALLOWED_TABLES = [
        'roles', 'permissions', 'role_permissions', 'users', 'user_login_logs',
        'user_oauth_accounts', 'user_sessions', 'password_reset_tokens',
        'email_verification_tokens', 'api_tokens', 'settings', 'feature_flags',
        'admin_audit_logs',
    ];

    private const ALLOWED_COLUMNS = [
        'id', 'name', 'slug', 'description', 'email', 'password_hash', 'role_id',
        'two_factor_secret', 'two_factor_enabled', 'two_factor_recovery_codes',
        'avatar', 'email_verified_at', 'status', 'created_at', 'updated_at',
        'permission_id', 'role_id', 'user_id', 'provider', 'provider_user_id',
        'access_token_encrypted', 'refresh_token_encrypted', 'token_expires_at',
        'session_id_hash', 'ip_address', 'device_label', 'last_active_at',
        'token_hash', 'expires_at', 'used_at', 'bearer_key_hash', 'scopes',
        'group', 'key', 'value', 'is_encrypted', 'autoload', 'actor_id',
        'action', 'entity_type', 'entity_id', 'old_values', 'new_values',
    ];

    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly PDO $pdo, private readonly ?SlowQueryMonitor $monitor = null)
    {
    }

    /**
     * Execute the select operation.
     *
     * @return mixed
     */
    public function select(string $table, array $columns = ['*'], array $where = [], string $orderBy = '', int $limit = 0): array
    {
        $this->assertTable($table);
        $columnSql = $columns === ['*'] ? '*' : implode(', ', array_map(fn(string $column): string => $this->quoteColumn($column), $columns));
        [$whereSql, $parameters] = $this->whereClause($where);
        $sql = 'SELECT ' . $columnSql . ' FROM `' . $table . '`' . ($whereSql !== '' ? ' WHERE ' . $whereSql : '');
        if ($orderBy !== '') {
            $parts = preg_split('/\s+/', trim($orderBy));
            if ($parts === false || count($parts) > 2 || !in_array($parts[0], self::ALLOWED_COLUMNS, true)) {
                throw new InvalidArgumentException('Invalid order column');
            }
            $direction = strtoupper($parts[1] ?? 'ASC');
            if (!in_array($direction, ['ASC', 'DESC'], true)) {
                throw new InvalidArgumentException('Invalid sort direction');
            }
            $sql .= ' ORDER BY ' . $this->quoteColumn($parts[0]) . ' ' . $direction;
        }
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return $this->fetchAllTimed($sql, $parameters);
    }

    /**
     * Execute the insert operation.
     *
     * @return mixed
     */
    public function insert(string $table, array $values): int
    {
        $this->assertTable($table);
        $columns = array_keys($values);
        foreach ($columns as $column) {
            $this->assertColumn((string) $column);
        }
        $sql = 'INSERT INTO `' . $table . '` (' . implode(', ', array_map(fn(string $column): string => $this->quoteColumn($column), $columns)) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $this->executeTimed($sql, array_values($values));
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Execute the update operation.
     *
     * @return mixed
     */
    public function update(string $table, array $values, array $where): int
    {
        $this->assertTable($table);
        foreach (array_keys($values) as $column) {
            $this->assertColumn((string) $column);
        }
        [$whereSql, $whereParams] = $this->whereClause($where);
        if ($whereSql === '') {
            throw new InvalidArgumentException('UPDATE requires a WHERE clause');
        }
        $setSql = implode(', ', array_map(fn(string $column): string => $this->quoteColumn($column) . ' = ?', array_keys($values)));
        $statement = $this->executeTimed('UPDATE `' . $table . '` SET ' . $setSql . ' WHERE ' . $whereSql, array_merge(array_values($values), $whereParams));
        return $statement->rowCount();
    }

    /**
     * Execute the delete operation.
     *
     * @return mixed
     */
    public function delete(string $table, array $where): int
    {
        $this->assertTable($table);
        [$whereSql, $parameters] = $this->whereClause($where);
        if ($whereSql === '') {
            throw new InvalidArgumentException('DELETE requires a WHERE clause');
        }
        return $this->executeTimed('DELETE FROM `' . $table . '` WHERE ' . $whereSql, $parameters)->rowCount();
    }

    /**
     * Execute the fetchAllTimed operation.
     *
     * @return mixed
     */
    private function fetchAllTimed(string $sql, array $parameters): array
    {
        $start = hrtime(true);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        $result = $statement->fetchAll();
        $this->monitor?->record($sql, $parameters, (hrtime(true) - $start) / 1_000_000);
        return $result;
    }

    /**
     * Execute the executeTimed operation.
     *
     * @return mixed
     */
    private function executeTimed(string $sql, array $parameters): \PDOStatement
    {
        $start = hrtime(true);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        $this->monitor?->record($sql, $parameters, (hrtime(true) - $start) / 1_000_000);
        return $statement;
    }

    /**
     * Execute the whereClause operation.
     *
     * @return mixed
     */
    private function whereClause(array $where): array
    {
        $clauses = [];
        $parameters = [];
        foreach ($where as $column => $value) {
            $this->assertColumn((string) $column);
            $clauses[] = $this->quoteColumn((string) $column) . ' = ?';
            $parameters[] = $value;
        }
        return [implode(' AND ', $clauses), $parameters];
    }

    /**
     * Execute the assertTable operation.
     *
     * @return mixed
     */
    private function assertTable(string $table): void
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            throw new InvalidArgumentException('Table is not allowlisted');
        }
    }

    /**
     * Execute the assertColumn operation.
     *
     * @return mixed
     */
    private function assertColumn(string $column): void
    {
        if (!in_array($column, self::ALLOWED_COLUMNS, true)) {
            throw new InvalidArgumentException('Column is not allowlisted');
        }
    }

    /**
     * Execute the quoteColumn operation.
     *
     * @return mixed
     */
    private function quoteColumn(string $column): string
    {
        $this->assertColumn($column);
        return '`' . trim($column, '`') . '`';
    }
}
