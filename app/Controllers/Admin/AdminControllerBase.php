<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Database\Connection;
use AAF\Http\Response;
use AAF\Security\SecurityManager;

abstract class AdminControllerBase
{
    protected \PDO $pdo;
    protected ?SecurityManager $security;

    public function __construct(Connection $connection, ?SecurityManager $security = null)
    {
        $this->pdo = $connection->getPdo();
        $this->security = $security;
    }

    protected function csrf(SecurityManager $security): string
    {
        return $security->csrfToken();
    }

    protected function verifyCsrf(SecurityManager $security, mixed $token): bool
    {
        return is_string($token) && $security->validateCsrf($token);
    }

    protected function forbidden(): Response
    {
        return (new Response())->status(403)->json(['error' => 'Invalid CSRF token']);
    }

    protected function html(string $title, string $active, string $content): Response
    {
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/layout.php';
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    }

    protected function audit(string $action, string $entityType, ?int $entityId = null): void
    {
        $actor = isset($_SESSION['aaf_user_id']) ? (int) $_SESSION['aaf_user_id'] : null;
        $stmt = $this->pdo->prepare('INSERT INTO admin_audit_logs (actor_id, action, entity_type, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$actor, $action, $entityType, $entityId, $_SERVER['REMOTE_ADDR'] ?? null]);
    }
}
