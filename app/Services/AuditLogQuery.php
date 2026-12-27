<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class AuditLogQuery
{
    /** @return array{events:array,total:int,page:int,pages:int,per_page:int} */
    public function paginate(PDO $pdo, string $query = '', string $entity = '', int $page = 1): array
    {
        $query = mb_substr(trim($query), 0, 100, 'UTF-8');
        $entity = mb_substr(trim($entity), 0, 80, 'UTF-8');
        $page = max(1, min(10000, $page));
        $where = [];
        $params = [];
        if ($query !== '') {
            $where[] = '(a.action LIKE ? OR a.entity_type LIKE ? OR u.name LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if ($entity !== '') {
            $where[] = 'a.entity_type = ?';
            $params[] = $entity;
        }
        $clause = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $count = $pdo->prepare('SELECT COUNT(*) FROM admin_audit_logs a LEFT JOIN users u ON u.id = a.actor_id' . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $perPage = 50;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $statement = $pdo->prepare(
            'SELECT a.id, a.actor_id, a.action, a.entity_type, a.entity_id, a.created_at, u.name AS actor_name
             FROM admin_audit_logs a LEFT JOIN users u ON u.id = a.actor_id'
             . $clause . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $statement->execute($params);
        return [
            'events' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }
}
