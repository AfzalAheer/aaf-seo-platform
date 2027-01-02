<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Database\Connection;
use PDO;
use Throwable;

final class DatabaseEditorController extends AdminControllerBase
{
    private Connection $connection;

    public function __construct(Connection $connection, ?\AAF\Security\SecurityManager $security = null)
    {
        parent::__construct($connection, $security);
        $this->connection = $connection;
    }

    private const TABLES = [
        'tools' => 'SEO tools',
        'tool_categories' => 'Tool categories',
        'redirects' => 'Redirect rules',
        'blog_categories' => 'Blog categories',
        'blog_tags' => 'Blog tags',
    ];
    private const PAGE_SIZE = 25;
    private const EDITABLE_COLUMNS = [
        'tools' => ['name','slug','description','category_id','icon','is_featured','is_active','maintenance_mode','captcha_enabled','access_level','meta_title','meta_description','canonical_url','long_article_html'],
        'tool_categories' => ['name','slug','icon','description','meta_title','meta_description','is_active','sort_order'],
        'redirects' => ['source_path','target_url','status_code','is_active'],
        'blog_categories' => ['name','slug','meta_title','meta_description','is_active'],
        'blog_tags' => ['name','slug'],
    ];
    private const HIDDEN_COLUMN = '/(?:password|passwd|secret|token|credential|private[_-]?key|api[_-]?key|recovery|two[_-]?factor|mfa|authenticator|hash|salt|signature|nonce|cookie|session|settings_json|config_json|options_json)/i';

    private function validTable(string $table): bool { return isset(self::TABLES[$table]); }
    private function identifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name)) throw new \RuntimeException('Invalid database identifier.');
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /** @return array<int,array<string,mixed>> */
    private function columns(string $table): array
    {
        $stmt = $this->pdo->query('SHOW COLUMNS FROM ' . $this->identifier($table));
        $columns = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        return array_values(array_filter($columns, static function (array $column): bool {
            $field = (string) ($column['Field'] ?? '');
            return $field !== '' && !preg_match(self::HIDDEN_COLUMN, $field);
        }));
    }

    /** @return array<int,array<string,mixed>> */
    private function writableColumns(string $table): array
    {
        $allowed = self::EDITABLE_COLUMNS[$table] ?? [];
        return array_values(array_filter($this->columns($table), static fn(array $column): bool =>
            in_array((string)($column['Field'] ?? ''), $allowed, true)
        ));
    }

    private function primaryKey(string $table): string
    {
        $stmt = $this->pdo->query('SHOW KEYS FROM ' . $this->identifier($table) . " WHERE Key_name = 'PRIMARY'");
        $key = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        $field = is_array($key) ? (string) ($key['Column_name'] ?? '') : '';
        if ($field !== 'id') throw new \RuntimeException('This table does not have a supported primary key.');
        return $field;
    }

    public function index(Request $request): Response
    {
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            return (new Response())->status(503)->body('Database Editor requires the MySQL or MariaDB driver.');
        }
        $table = (string) $request->query('table', 'tools');
        if (!$this->validTable($table)) $table = 'tools';
        $columns = $this->columns($table);
        $primary = $this->primaryKey($table);
        $query = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $where = '';
        $params = [];
        if ($query !== '') {
            $searchable = array_values(array_filter($columns, static fn(array $c): bool =>
                !in_array(strtolower((string) $c['Field']), ['id','created_at','updated_at'], true)
                && preg_match('/char|text|enum|set/i', (string) ($c['Type'] ?? ''))));
            if ($searchable) {
                $parts = [];
                foreach ($searchable as $i => $column) {
                    $key = 'q' . $i;
                    $parts[] = $this->identifier((string) $column['Field']) . ' LIKE :' . $key;
                    $params[$key] = '%' . mb_substr($query, 0, 100) . '%';
                }
                $where = ' WHERE (' . implode(' OR ', $parts) . ')';
            }
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM ' . $this->identifier($table) . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $visible = array_map(static fn(array $c): string => (string) $c['Field'], $columns);
        $select = implode(',', array_map(fn(string $c): string => $this->identifier($c), $visible));
        $stmt = $this->pdo->prepare('SELECT ' . $select . ' FROM ' . $this->identifier($table) . $where
            . ' ORDER BY ' . $this->identifier($primary) . ' DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $editId = filter_var($request->query('edit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $editing = null;
        if ($editId) {
            $one = $this->pdo->prepare('SELECT ' . $select . ' FROM ' . $this->identifier($table) . ' WHERE ' . $this->identifier($primary) . '=? LIMIT 1');
            $one->execute([$editId]);
            $editing = $one->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $tableLabels = self::TABLES;
        $columnMeta = $columns;
        $writableColumns = $this->writableColumns($table);
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/database-editor.php';
        return $this->html('Database Editor', 'database-editor', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $table = (string) $request->input('table', '');
        $mode = (string) $request->input('mode', 'create');
        if (!$this->validTable($table) || !in_array($mode, ['create','update'], true)) {
            return (new Response())->status(422)->body('Unsupported database operation.');
        }
        $columns = $this->writableColumns($table);
        $allowed = [];
        foreach ($columns as $column) {
            $name = (string) $column['Field'];
            if ($name === 'id' || in_array(strtolower($name), ['created_at','updated_at'], true)
                || stripos((string) ($column['Extra'] ?? ''), 'auto_increment') !== false) continue;
            $allowed[$name] = $column;
        }
        $values = $request->input('values', []);
        if (!is_array($values) || count($values) > 60) return (new Response())->status(422)->body('Invalid field values.');
        $data = [];
        foreach ($values as $name => $value) {
            if (!is_string($name) || !isset($allowed[$name]) || is_array($value) || is_object($value)) {
                return (new Response())->status(422)->body('An unsupported field was submitted.');
            }
            $value = is_string($value) ? trim($value) : $value;
            if (is_string($value) && strlen($value) > 100000) return (new Response())->status(422)->body('A field exceeds the 100 KB limit.');
            $data[$name] = $value === '' ? null : $value;
        }
        if (!$data) return (new Response())->status(422)->body('Provide at least one field value.');
        $updateId = null;
        if ($mode === 'update') {
            $updateId = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$updateId) return (new Response())->status(422)->body('A valid row ID is required.');
        }
        try {
            if ($mode === 'update') {
                // Preserve the previous row state before an update that can overwrite buyer data.
                (new BackupController($this->connection, $this->security))->createSafetySnapshotForDatabaseEditor();
            }
            $this->pdo->beginTransaction();
            if ($mode === 'create') {
                $names = array_keys($data);
                $sql = 'INSERT INTO ' . $this->identifier($table) . ' (' . implode(',', array_map(fn(string $n): string => $this->identifier($n), $names))
                    . ') VALUES (' . implode(',', array_fill(0, count($names), '?')) . ')';
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute(array_values($data));
                $id = (int) $this->pdo->lastInsertId();
                $this->audit('create', 'database:' . $table, $id > 0 ? $id : null);
            } else {
                $id = $updateId;
                $sets = [];
                foreach (array_keys($data) as $name) $sets[] = $this->identifier($name) . '=?';
                $stmt = $this->pdo->prepare('UPDATE ' . $this->identifier($table) . ' SET ' . implode(',', $sets)
                    . ' WHERE ' . $this->identifier('id') . '=?');
                $stmt->execute([...array_values($data), $id]);
                $this->audit('update', 'database:' . $table, (int) $id);
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[AAF database editor] Save failed: ' . $exception->getMessage());
            return (new Response())->status(422)->body('The database change could not be saved. Check required fields and unique values.');
        }
        return (new Response())->header('Location', '/admin/database-editor?table=' . rawurlencode($table))->status(302)->body('');
    }

    public function delete(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $table = (string) $request->input('table', '');
        $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$this->validTable($table) || !$id || $request->input('confirm') !== 'DELETE') {
            return (new Response())->status(422)->body('Confirm the row deletion and select a supported table.');
        }
        try {
            // A signed local safety snapshot is mandatory before every destructive row deletion.
            (new BackupController($this->connection, $this->security))->createSafetySnapshotForDatabaseEditor();
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare('DELETE FROM ' . $this->identifier($table) . ' WHERE ' . $this->identifier('id') . '=?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) { $this->pdo->rollBack(); return (new Response())->status(404)->body('Row not found.'); }
            $this->audit('delete', 'database:' . $table, (int) $id);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[AAF database editor] Delete failed: ' . $exception->getMessage());
            return (new Response())->status(503)->body('Deletion was blocked because a verified safety backup could not be created or the row could not be deleted.');
        }
        return (new Response())->header('Location', '/admin/database-editor?table=' . rawurlencode($table))->status(302)->body('');
    }
}
