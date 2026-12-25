<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use RuntimeException;

/** Manages roles and their explicit permission assignments. */
final class RolesController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $roles = $this->pdo->query(
            'SELECT r.*,
                (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
             FROM roles r ORDER BY r.name'
        )->fetchAll();
        $permissions = $this->pdo->query('SELECT id, name, slug FROM permissions ORDER BY name')->fetchAll();
        $rolePermissionMap = [];
        $assignments = $this->pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll();
        foreach ($assignments as $assignment) {
            $rolePermissionMap[(int) $assignment['role_id']][] = (int) $assignment['permission_id'];
        }

        $query = (string) $request->query('q', '');
        $page = max(1, (int) $request->query('page', 1));
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/roles.php';
        return $this->html('Roles', 'roles', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $id = (int) $request->input('id', 0);
        $name = trim((string) $request->input('name', ''));
        $slug = trim((string) $request->input('slug', ''));
        $description = trim((string) $request->input('description', ''));
        $permissionIds = $request->input('permissions', []);
        if ($name === '' || strlen($name) > 100 || !preg_match('/^[a-z0-9-]+$/', $slug)
            || strlen($description) > 1000 || !is_array($permissionIds)) {
            return (new Response())->status(422)->json(['error' => 'Valid role name, slug, description and permissions are required']);
        }

        $permissionIds = array_values(array_unique(array_filter(
            array_map(static fn(mixed $value): int => filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : 0, $permissionIds),
            static fn(int $value): bool => $value > 0
        )));
        if (count($permissionIds) !== count($request->input('permissions', []))) {
            return (new Response())->status(422)->json(['error' => 'Permission identifiers must be positive integers']);
        }

        $existing = null;
        if ($id > 0) {
            $statement = $this->pdo->prepare('SELECT id, slug FROM roles WHERE id = ? LIMIT 1');
            $statement->execute([$id]);
            $existing = $statement->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                return (new Response())->status(404)->json(['error' => 'Role not found']);
            }
        }
        $isSuperAdmin = is_array($existing) && ($existing['slug'] ?? '') === 'super-admin';
        if (($slug === 'super-admin' && !$isSuperAdmin) || ($isSuperAdmin && $slug !== 'super-admin')) {
            return (new Response())->status(422)->json(['error' => 'The built-in Super Admin role slug is reserved']);
        }

        $adminWildcardId = (int) $this->pdo->query("SELECT id FROM permissions WHERE slug = 'admin.*' LIMIT 1")->fetchColumn();
        if ($slug === 'super-admin' && $adminWildcardId > 0 && !in_array($adminWildcardId, $permissionIds, true)) {
            $permissionIds[] = $adminWildcardId;
        }
        if ($slug !== 'super-admin' && $adminWildcardId > 0 && in_array($adminWildcardId, $permissionIds, true)) {
            return (new Response())->status(403)->json(['error' => 'Only the built-in Super Admin role may receive full administrative access']);
        }

        if ($permissionIds !== []) {
            $placeholders = implode(',', array_fill(0, count($permissionIds), '?'));
            $statement = $this->pdo->prepare("SELECT COUNT(*) FROM permissions WHERE id IN ({$placeholders})");
            $statement->execute($permissionIds);
            if ((int) $statement->fetchColumn() !== count($permissionIds)) {
                return (new Response())->status(422)->json(['error' => 'One or more permissions do not exist']);
            }
        }

        // A delegated role manager may only grant permissions they already
        // hold. This prevents editing their own role to self-escalate.
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $actorStatement = $this->pdo->prepare("SELECT role_id FROM users WHERE id = ? AND status = 'active' LIMIT 1");
        $actorStatement->execute([$actorId]);
        $actorRoleId = (int) $actorStatement->fetchColumn();
        $rbac = new \\AAF\\Security\\RbacManager($this->pdo);
        if ($actorRoleId < 1 || !$rbac->hasPermission($actorRoleId, 'admin.*')) {
            if ($permissionIds !== []) {
                $placeholders = implode(',', array_fill(0, count($permissionIds), '?'));
                $statement = $this->pdo->prepare("SELECT slug FROM permissions WHERE id IN ({$placeholders})");
                $statement->execute($permissionIds);
                foreach ($statement->fetchAll(\\PDO::FETCH_COLUMN) as $permissionSlug) {
                    if (!$rbac->hasPermission($actorRoleId, (string) $permissionSlug)) {
                        return (new Response())->status(403)->json(['error' => 'You cannot grant permissions you do not hold']);
                    }
                }
            }
        }

        $this->pdo->beginTransaction();
        try {
            if ($id > 0) {
                $statement = $this->pdo->prepare('UPDATE roles SET name = ?, slug = ?, description = ? WHERE id = ?');
                $statement->execute([$name, $slug, $description !== '' ? $description : null, $id]);
                $roleId = $id;
                $action = 'update';
            } else {
                $statement = $this->pdo->prepare('INSERT INTO roles (name, slug, description) VALUES (?, ?, ?)');
                $statement->execute([$name, $slug, $description !== '' ? $description : null]);
                $roleId = (int) $this->pdo->lastInsertId();
                $action = 'create';
            }

            $this->pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
            $insert = $this->pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($permissionIds as $permissionId) {
                $insert->execute([$roleId, $permissionId]);
            }
            $this->pdo->commit();
            $this->audit($action, 'role', $roleId);
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }
            return (new Response())->status(422)->json(['error' => 'Unable to save role and permissions']);
        }

        return (new Response())->header('Location', '/admin/roles')->status(302)->body('');
    }

    public function delete(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $id = (int) $request->input('id', 0);
        if ($id < 1) {
            return (new Response())->status(422)->json(['error' => 'Invalid role']);
        }

        $statement = $this->pdo->prepare(
            'SELECT r.slug, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count
             FROM roles r WHERE r.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $role = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($role)) {
            return (new Response())->status(404)->json(['error' => 'Role not found']);
        }
        if (($role['slug'] ?? '') === 'super-admin' || (int) ($role['user_count'] ?? 0) > 0) {
            return (new Response())->status(409)->json(['error' => 'The Super Admin role or a role assigned to users cannot be deleted']);
        }

        $this->pdo->prepare('DELETE FROM roles WHERE id = ?')->execute([$id]);
        $this->audit('delete', 'role', $id);
        return (new Response())->header('Location', '/admin/roles')->status(302)->body('');
    }
}
