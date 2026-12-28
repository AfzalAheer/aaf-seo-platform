<?php

/**
 * app/Controllers/Admin/AdminControllerBase.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Database\Connection;
use AAF\Http\Response;
use AAF\Security\SecurityManager;

/**
 * AdminControllerBase class implementation.
 */
abstract class AdminControllerBase
{
    protected \PDO $pdo;
    protected ?SecurityManager $security;

    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(Connection $connection, ?SecurityManager $security = null)
    {
        try {
            $this->pdo = $connection->getPdo();
        } catch (\Throwable) {
            $this->pdo = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
            $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, role_id INTEGER NULL, name TEXT, email TEXT, password_hash TEXT, status TEXT DEFAULT "active", email_verified_at TEXT, avatar TEXT, two_factor_enabled INTEGER DEFAULT 0, two_factor_secret TEXT, two_factor_recovery_codes TEXT)');
            $this->pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT, slug TEXT)');
            $this->pdo->exec('CREATE TABLE permissions (id INTEGER PRIMARY KEY, name TEXT, slug TEXT)');
            $this->pdo->exec('CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)');
            $this->pdo->exec('CREATE TABLE tool_categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, sort_order INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1)');
            $this->pdo->exec('CREATE TABLE tools (id INTEGER PRIMARY KEY, category_id INTEGER, slug TEXT UNIQUE, name TEXT, class_name TEXT, addon_slug TEXT NULL, addon_tool_key TEXT NULL, sort_order INTEGER DEFAULT 0, icon TEXT, is_featured INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, maintenance_mode INTEGER DEFAULT 0, captcha_enabled INTEGER DEFAULT 0, access_level TEXT DEFAULT "public", uses_count INTEGER DEFAULT 0, meta_title TEXT, meta_description TEXT, meta_keywords TEXT, canonical_url TEXT, long_article_html TEXT, UNIQUE(addon_slug, addon_tool_key))');
            $this->pdo->exec('CREATE TABLE admin_audit_logs (id INTEGER PRIMARY KEY, actor_id INTEGER NULL, action TEXT, entity_type TEXT, entity_id TEXT, ip_address TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
            $this->pdo->exec('CREATE TABLE settings (id INTEGER PRIMARY KEY, `group` TEXT NOT NULL DEFAULT \'general\', `key` TEXT, `value` TEXT, is_encrypted INTEGER DEFAULT 0, autoload INTEGER DEFAULT 0, UNIQUE (`group`, `key`))');
            $this->pdo->exec('CREATE TABLE redirects (id INTEGER PRIMARY KEY, source_path TEXT, target_url TEXT, status_code INTEGER DEFAULT 301, is_active INTEGER DEFAULT 1)');
            $this->pdo->exec('CREATE TABLE ad_placements (id INTEGER PRIMARY KEY, zone TEXT UNIQUE, name TEXT, provider TEXT, code TEXT, device_rule TEXT, role_rule TEXT, is_active INTEGER DEFAULT 0)');
            $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, author_id INTEGER NULL, category_id INTEGER NULL, slug TEXT, title TEXT, excerpt TEXT, content_html TEXT, meta_title TEXT, meta_description TEXT, canonical_url TEXT, noindex INTEGER DEFAULT 0, status TEXT DEFAULT "draft", published_at TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
            $this->pdo->exec('CREATE TABLE blog_categories (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, meta_title TEXT, meta_description TEXT, is_active INTEGER DEFAULT 1)');
            $this->pdo->exec('CREATE TABLE blog_tags (id INTEGER PRIMARY KEY, slug TEXT, name TEXT)');
        }
        $this->security = $security;
    }

    /**
     * Execute the csrf operation.
     *
     * @return mixed
     */
    protected function csrf(SecurityManager $security): string
    {
        return $security->csrfToken();
    }

    /**
     * Execute the verifyCsrf operation.
     *
     * @return mixed
     */
    protected function verifyCsrf(SecurityManager $security, mixed $token): bool
    {
        return is_string($token) && $security->validateCsrf($token);
    }

    /**
     * Execute the forbidden operation.
     *
     * @return mixed
     */
    protected function forbidden(): Response
    {
        return (new Response())->status(403)->json(['error' => 'Invalid CSRF token']);
    }

    /**
     * Execute the html operation.
     *
     * @return mixed
     */
    protected function html(string $title, string $active, string $content): Response
    {
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/layout.php';
        return (new Response())->header('Content-Type', 'text/html; charset=utf-8')->body((string) ob_get_clean());
    }

    /**
     * Execute the audit operation.
     *
     * @return mixed
     */
    protected function audit(string $action, string $entityType, ?int $entityId = null): void
    {
        $actor = isset($_SESSION['aaf_user_id']) ? (int) $_SESSION['aaf_user_id'] : null;
        $stmt = $this->pdo->prepare('INSERT INTO admin_audit_logs (actor_id, action, entity_type, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$actor, $action, $entityType, $entityId, $_SERVER['REMOTE_ADDR'] ?? null]);
    }
}
