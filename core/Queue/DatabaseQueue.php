<?php

/**
 * core/Queue/DatabaseQueue.php component for the AAF platform.
 */
declare(strict_types=1);
namespace AAF\Queue;
use PDO;
/**
 * DatabaseQueue class implementation.
 */
final class DatabaseQueue {
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly PDO $pdo){}
    /**
     * Execute the push operation.
     *
     * @return mixed
     */
    public function push(string $queue,array $payload,?int $availableAt=null): int{$s=$this->pdo->prepare('INSERT INTO jobs (queue,payload,attempts,available_at) VALUES (?,?,0,FROM_UNIXTIME(?))');$s->execute([$queue,json_encode($payload,JSON_THROW_ON_ERROR),$availableAt??time()]);return (int)$this->pdo->lastInsertId();}
    /**
     * Execute the pop operation.
     *
     * @return mixed
     */
    public function pop(string $queue): ?array{$this->pdo->beginTransaction();$s=$this->pdo->prepare("SELECT * FROM jobs WHERE queue=? AND available_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 1 FOR UPDATE");$s->execute([$queue]);$job=$s->fetch(PDO::FETCH_ASSOC);if(!is_array($job)){ $this->pdo->rollBack();return null;} $d=$this->pdo->prepare('DELETE FROM jobs WHERE id=?');$d->execute([$job['id']]);$this->pdo->commit();return $job;}
}
