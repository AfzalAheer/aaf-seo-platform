<?php

declare(strict_types=1);

namespace AAF\Database;

use PDO;

final class Migrator
{
    public function __construct(private readonly PDO $pdo, private readonly string $directory)
    {
    }

    public function migrate(): array
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            id VARCHAR(190) PRIMARY KEY,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $applied = $this->pdo->query('SELECT id FROM migrations')->fetchAll(\PDO::FETCH_COLUMN);
        $ran = [];
        $files = glob(rtrim($this->directory, '/') . '/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $id = basename($file, '.php');
            if (in_array($id, $applied, true)) {
                continue;
            }
            $migration = require $file;
            if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                throw new \RuntimeException('Invalid migration: ' . $file);
            }
            $this->pdo->beginTransaction();
            try {
                ($migration['up'])($this->pdo);
                $statement = $this->pdo->prepare('INSERT INTO migrations (id) VALUES (?)');
                $statement->execute([$id]);
                $this->pdo->commit();
                $ran[] = $id;
            } catch (\Throwable $exception) {
                $this->pdo->rollBack();
                throw $exception;
            }
        }
        return $ran;
    }
}
