<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class ToolsController extends AdminControllerBase
{
    private const PAGE_SIZE = 25;
    private const ACCESS_LEVELS = ['public', 'login', 'premium'];
    private array $addonSyncReport = ['registered' => 0, 'disabled' => 0, 'errors' => []];

    public function index(Request $request): Response
    {
        try {
            $sync = new \App\Services\AddonToolSynchronizer(
                $this->pdo,
                dirname(__DIR__, 3) . '/addons',
                \AAF\Addons\TrustedKeyring::fromEnvironment()
            );
            $this->addonSyncReport = $sync->synchronize();
        } catch (\Throwable $exception) {
            $this->addonSyncReport = ['registered' => 0, 'disabled' => 0, 'errors' => ['registry' => $exception->getMessage()]];
            error_log('[AAF tools management] Add-on discovery failed: ' . $exception->getMessage());
        }
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $category = max(0, (int) $request->query('category', 0));
        $page = max(1, (int) $request->query('page', 1));
        $where = [];
        $params = [];
        if ($query !== '') {
            // PDO MySQL native prepares do not permit reusing one named
            // placeholder multiple times in the same statement.
            $where[] = '(t.name LIKE :q_name OR t.slug LIKE :q_slug OR t.class_name LIKE :q_class OR c.name LIKE :q_category)';
            $searchTerm = '%' . $query . '%';
            $params['q_name'] = $searchTerm;
            $params['q_slug'] = $searchTerm;
            $params['q_class'] = $searchTerm;
            $params['q_category'] = $searchTerm;
        }
        if ($status === 'active' || $status === 'inactive') {
            $where[] = 't.is_active = :active';
            $params['active'] = $status === 'active' ? 1 : 0;
        } elseif ($status === 'featured') {
            $where[] = 't.is_featured = 1';
        } elseif ($status === 'pro-only') {
            $where[] = "t.access_level = 'premium'";
        }
        if ($category > 0) {
            $where[] = 't.category_id = :category';
            $params['category'] = $category;
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM tools t LEFT JOIN tool_categories c ON c.id=t.category_id' . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $sql = 'SELECT t.id,t.category_id,t.slug,t.name,t.class_name,t.addon_slug,t.addon_tool_key,t.sort_order,t.icon,t.is_featured,t.is_active,t.maintenance_mode,t.captcha_enabled,t.access_level,t.daily_limit,t.meta_title,t.meta_description,t.meta_keywords,t.canonical_url,t.long_article_html,c.name AS category_name FROM tools t INNER JOIN tool_categories c ON c.id=t.category_id'
            . $clause . ' ORDER BY t.sort_order ASC,t.name ASC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $tools = $stmt->fetchAll();
        $categories = $this->pdo->query('SELECT id,name FROM tool_categories ORDER BY sort_order,name')->fetchAll();
        $addonSyncReport = $this->addonSyncReport;
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $returnFilters = [];
        if ($query !== '') $returnFilters['q'] = $query;
        if (in_array($status, ['active', 'inactive', 'featured', 'pro-only'], true)) $returnFilters['status'] = $status;
        if ($category > 0) $returnFilters['category'] = $category;
        if ($page > 1) $returnFilters['page'] = $page;
        $returnTo = $this->applicationBasePath() . '/admin/tools' . ($returnFilters ? '?' . http_build_query($returnFilters) : '');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/tools-management.php';
        return $this->html('Tools Management', 'tools', (string) ob_get_clean());
    }

    public function edit(Request $request): Response
    {
        $id = filter_var($request->query('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            return (new Response())->status(400)->body('A valid tool ID is required.');
        }
        $statement = $this->pdo->prepare(
            'SELECT t.*, c.name AS category_name
             FROM tools t INNER JOIN tool_categories c ON c.id=t.category_id
             WHERE t.id=? LIMIT 1'
        );
        $statement->execute([$id]);
        $tool = $statement->fetch();
        if (!is_array($tool)) {
            return (new Response())->status(404)->body('Tool not found.');
        }
        $tool['long_article_html'] = $this->sanitizeAbout((string) ($tool['long_article_html'] ?? ''));
        $categories = $this->pdo->query('SELECT id,name FROM tool_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $returnTo = (string) $request->query('return_to', $this->applicationBasePath() . '/admin/tools');
        $returnPath = parse_url($returnTo, PHP_URL_PATH);
        if (!is_string($returnPath) || $returnPath !== $this->applicationBasePath() . '/admin/tools' || str_starts_with($returnTo, '//')) {
            $returnTo = $this->applicationBasePath() . '/admin/tools';
        }
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/tool-edit.php';
        return $this->html('Edit ' . (string) $tool['name'], 'tools', (string) ob_get_clean());
    }

    public function update(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $field = (string) $request->input('field', 'is_active');
        $enabled = $this->checked($request->input('enabled', false));
        $allowedFields = ['is_active', 'is_featured', 'captcha_enabled'];
        if (!$id) {
            return (new Response())->status(422)->json(['error' => 'A valid tool ID is required.']);
        }
        if (!in_array($field, $allowedFields, true)) {
            return (new Response())->status(422)->json(['error' => 'Unsupported tool setting.']);
        }
        if ($field === 'captcha_enabled' && $enabled === 1
            && (trim((string) getenv('TURNSTILE_SITE_KEY')) === ''
                || trim((string) getenv('TURNSTILE_SECRET_KEY')) === ''
                || trim((string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: '')) === '')) {
            return (new Response())->status(422)->json(['error' => 'Configure Turnstile keys and APP_URL before enabling CAPTCHA.']);
        }
        $statement = $this->pdo->prepare('UPDATE tools SET ' . $field . ' = ? WHERE id = ?');
        $statement->execute([$enabled, $id]);
        if ($statement->rowCount() < 1) {
            $exists = $this->pdo->prepare('SELECT id FROM tools WHERE id = ? LIMIT 1');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) {
                return (new Response())->status(404)->json(['error' => 'Tool not found.']);
            }
        }
        $this->audit($field . ($enabled === 1 ? '_enabled' : '_disabled'), 'tool', (int) $id);
        return (new Response())
            ->header('Cache-Control', 'no-store')
            ->json(['success' => true, 'id' => (int) $id, 'field' => $field, 'enabled' => $enabled === 1]);
    }

    public function bulk(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $action = (string) $request->input('action', '');
        $ids = $request->input('tool_ids', []);
        if (!in_array($action, ['enable', 'disable', 'category'], true) || !is_array($ids) || count($ids) < 1 || count($ids) > 100) {
            return (new Response())->status(422)->json(['error' => 'Choose up to 100 tools and a valid bulk action.']);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if (!$ids) {
            return (new Response())->status(422)->json(['error' => 'No valid tools were selected.']);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        if ($action === 'category') {
            $categoryId = filter_var($request->input('category_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$categoryId) {
                return (new Response())->status(422)->json(['error' => 'Choose a valid category.']);
            }
            $categoryExists = $this->pdo->prepare('SELECT id FROM tool_categories WHERE id = ? AND is_active = 1');
            $categoryExists->execute([$categoryId]);
            if (!$categoryExists->fetchColumn()) {
                return (new Response())->status(422)->json(['error' => 'Choose an active category.']);
            }
            $stmt = $this->pdo->prepare('UPDATE tools SET category_id = ? WHERE id IN (' . $placeholders . ')');
            $stmt->execute(array_merge([$categoryId], $ids));
        } else {
            $stmt = $this->pdo->prepare('UPDATE tools SET is_active = ? WHERE id IN (' . $placeholders . ')');
            $stmt->execute(array_merge([$action === 'enable' ? 1 : 0], $ids));
        }
        $this->audit('bulk_' . $action, 'tool', null);
        return $this->toolsRedirect($request);
    }

    private function toolsRedirect(Request $request): Response
    {
        $target = (string) $request->input('return_to', $this->applicationBasePath() . '/admin/tools');
        $path = parse_url($target, PHP_URL_PATH);
        if (!is_string($path) || $path !== $this->applicationBasePath() . '/admin/tools' || str_starts_with($target, '//')
            || str_contains($target, '\\') || preg_match('/[\r\n]/', $target)) {
            $target = $this->applicationBasePath() . '/admin/tools';
        }
        return (new Response())->header('Location', $target)->status(303)->body('');
    }

    private function applicationBasePath(): string
    {
        $path = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
        return $path !== '' && preg_match('~^(?:/[A-Za-z0-9._~-]+)+$~D', $path) === 1 ? $path : '';
    }

    private function checked(mixed $value): int
    {
        return in_array($value, [1, '1', true, 'on'], true) ? 1 : 0;
    }

    private function sanitizeAbout(string $html): string
    {
        return \App\Services\ToolContentSanitizer::sanitize($html);
    }
}
