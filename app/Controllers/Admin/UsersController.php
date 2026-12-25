<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;
use AAF\\Security\\RbacManager;
use PDO;
use Throwable;

final class UsersController extends AdminControllerBase
{
    private const PAGE_SIZE = 25;

    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $page = max(1, min(1000000, (int) $request->query('page', 1)));

        if (!preg_match('/^\\d+$/', $roleFilter)) {
            $roleFilter = '';
        }
        if (!in_array($statusFilter, ['', 'active', 'suspended'], true)) {
            $statusFilter = '';
        }
        $where = [];
        $params = [];
        if ($query !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
            $needle = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
            $params[] = $needle;
            $params[] = $needle;
        }
        if ($roleFilter !== '') {
            $where[] = 'u.role_id = ?';
            $params[] = (int) $roleFilter;
        }
        if ($statusFilter !== '') {
            $where[] = 'u.status = ?';
            $params[] = $statusFilter;
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM users u' . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $statement = $this->pdo->prepare(
            'SELECT u.id, u.name, u.email, u.role_id, u.status, u.email_verified_at, u.created_at, r.name AS role_name
             FROM users u LEFT JOIN roles r ON r.id = u.role_id' . $clause .
            ' ORDER BY u.id DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset
        );
        $statement->execute($params);
        $users = $statement->fetchAll();
        $roles = $this->pdo->query('SELECT id, name, slug FROM roles ORDER BY name')->fetchAll();
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');

        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/users.php';
        return $this->html('Users', 'users', (string) ob_get_clean());
    }

    public function create(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $roleId = (int) $request->input('role_id', 0);
        if ($name === '' || mb_strlen($name) > 150 || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 12) {
            return (new Response())->status(422)->json(['error' => 'Valid name, email, and a password of at least 12 characters are required']);
        }
        if ($this->emailInUse($email)) return (new Response())->status(409)->json(['error' => 'That email address is already in use']);
        if ($roleId > 0 && !$this->canAssignRole($roleId)) {
            return (new Response())->status(403)->json(['error' => 'You cannot assign that role']);
        }

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO users (role_id, name, email, password_hash, status, email_verified_at) VALUES (?, ?, ?, ?, "active", ?)'
            );
            $statement->execute([
                $roleId ?: null,
                $name,
                $email,
                password_hash($password, PASSWORD_ARGON2ID),
                filter_var($request->input('email_verified', false), FILTER_VALIDATE_BOOLEAN) ? gmdate('Y-m-d H:i:s') : null,
            ]);
        } catch (\\PDOException $error) {
            if ($this->isUniqueViolation($error)) return (new Response())->status(409)->json(['error' => 'That email address is already in use']);
            throw $error;
        }
        $this->audit('create', 'user', (int) $this->pdo->lastInsertId());
        $_SESSION['_flash'] = 'User created successfully.';
        return (new Response())->header('Location', '/admin/users')->status(302)->body('');
    }

    public function update(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $id = (int) $request->input('id', 0);
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $roleValue = trim((string) $request->input('role_id', ''));
        if ($id < 1 || $name === '' || mb_strlen($name) > 150 || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || ($password !== '' && strlen($password) < 12)) {
            return (new Response())->status(422)->json(['error' => 'Valid user ID, name, email, and optional 12-character password are required']);
        }
        $target = $this->findUser($id);
        if (!$target) return (new Response())->status(404)->json(['error' => 'User not found']);
        if ($this->emailInUse($email, $id)) return (new Response())->status(409)->json(['error' => 'That email address is already in use']);
        $roleId = $roleValue === '' ? null : (int) $roleValue;
        if ($roleValue !== '' && ($roleId < 1 || !$this->canAssignRole($roleId))) {
            return (new Response())->status(403)->json(['error' => 'You cannot assign that role']);
        }
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($id === $actorId && $roleId !== (isset($target['role_id']) ? (int) $target['role_id'] : null)) {
            return (new Response())->status(403)->json(['error' => 'You cannot change your own administrative role']);
        }
        if ($this->isActiveSuperAdmin($id) && !$this->roleIsSuperAdmin($roleId) && $this->countActiveSuperAdmins() <= 1) {
            return (new Response())->status(409)->json(['error' => 'The last active Super Admin cannot be demoted']);
        }

        $sql = 'UPDATE users SET name = ?, email = ?, role_id = ?' . ($password !== '' ? ', password_hash = ?' : '') . ' WHERE id = ?';
        $params = [$name, $email, $roleId];
        if ($password !== '') $params[] = password_hash($password, PASSWORD_ARGON2ID);
        $params[] = $id;
        try {
            $this->pdo->prepare($sql)->execute($params);
        } catch (\\PDOException $error) {
            if ($this->isUniqueViolation($error)) return (new Response())->status(409)->json(['error' => 'That email address is already in use']);
            throw $error;
        }
        $this->audit('update', 'user', $id);
        $_SESSION['_flash'] = 'User updated successfully.';
        return (new Response())->header('Location', '/admin/users')->status(302)->body('');
    }

    public function status(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $id = (int) $request->input('id', 0);
        $status = (string) $request->input('status', '');
        if ($id < 1 || !in_array($status, ['active', 'suspended'], true)) return (new Response())->status(422)->json(['error' => 'Invalid status']);
        $target = $this->findUser($id);
        if (!$target) return (new Response())->status(404)->json(['error' => 'User not found']);
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($id === $actorId && $status === 'suspended') return (new Response())->status(403)->json(['error' => 'You cannot suspend your own account']);
        if ($status === 'suspended' && $this->isActiveSuperAdmin($id) && $this->countActiveSuperAdmins() <= 1) {
            return (new Response())->status(409)->json(['error' => 'The last active Super Admin cannot be suspended']);
        }
        $this->pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $id]);
        $this->audit('status_change', 'user', $id);
        $_SESSION['_flash'] = 'User status updated.';
        return (new Response())->header('Location', '/admin/users')->status(302)->body('');
    }

    private function findUser(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, role_id, status FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($user) ? $user : null;
    }

    private function emailInUse(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = ?' . ($exceptId !== null ? ' AND id <> ?' : '') . ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $params = [$email];
        if ($exceptId !== null) $params[] = $exceptId;
        $statement->execute($params);
        return (bool) $statement->fetchColumn();
    }

    private function canAssignRole(int $roleId): bool
    {
        $role = $this->pdo->prepare('SELECT slug FROM roles WHERE id = ? LIMIT 1');
        $role->execute([$roleId]);
        $slug = $role->fetchColumn();
        if (!is_string($slug)) return false;
        if ($slug === 'super-admin' && !$this->actorIsSuperAdmin()) return false;
        if ($this->actorIsSuperAdmin()) return true;
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $actorRole = $this->pdo->prepare("SELECT role_id FROM users WHERE id = ? AND status = 'active' LIMIT 1");
        $actorRole->execute([$actorId]);
        $actorRoleId = (int) $actorRole->fetchColumn();
        if ($actorRoleId < 1) return false;
        $permissions = $this->pdo->prepare('SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
        $permissions->execute([$roleId]);
        $rbac = new RbacManager($this->pdo);
        foreach ($permissions->fetchAll(PDO::FETCH_COLUMN) as $permission) {
            if (!$rbac->hasPermission($actorRoleId, (string) $permission)) return false;
        }
        return true;
    }

    private function actorIsSuperAdmin(): bool
    {
        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($actorId < 1) return false;
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.status = 'active' AND r.slug = 'super-admin' LIMIT 1"
        );
        $statement->execute([$actorId]);
        return (bool) $statement->fetchColumn();
    }

    private function roleIsSuperAdmin(?int $roleId): bool
    {
        if ($roleId === null) return false;
        $statement = $this->pdo->prepare("SELECT 1 FROM roles WHERE id = ? AND slug = 'super-admin' LIMIT 1");
        $statement->execute([$roleId]);
        return (bool) $statement->fetchColumn();
    }

    private function isActiveSuperAdmin(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.status = 'active' AND r.slug = 'super-admin' LIMIT 1"
        );
        $statement->execute([$userId]);
        return (bool) $statement->fetchColumn();
    }

    private function countActiveSuperAdmins(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE u.status = 'active' AND r.slug = 'super-admin'"
        )->fetchColumn();
    }

    private function isUniqueViolation(\\PDOException $error): bool
    {
        return (string) $error->getCode() === '23000' || (string) $error->getCode() === '23505';
    }
}
