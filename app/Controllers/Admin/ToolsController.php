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
        $categories = $this->pdo->query('SELECT id,name FROM tool_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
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
        $categoryId = filter_var($request->input('category_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string) $request->input('name', ''));
        $slug = strtolower(trim((string) $request->input('slug', '')));
        $icon = trim((string) $request->input('icon', ''));
        $sortOrder = filter_var($request->input('sort_order', 0), FILTER_VALIDATE_INT);
        $access = (string) $request->input('access_level', 'public');
        $dailyLimit = filter_var($request->input('daily_limit', 0), FILTER_VALIDATE_INT);
        $metaTitle = trim((string) $request->input('meta_title', ''));
        $metaDescription = trim((string) $request->input('meta_description', ''));
        $metaKeywords = trim((string) $request->input('meta_keywords', ''));
        $canonical = trim((string) $request->input('canonical_url', ''));
        $rawAbout = (string) $request->input('long_article_html', '');
        if (strlen($rawAbout) > 100000) {
            return (new Response())->status(422)->json(['error' => 'Tool article content must be 100 KB or less.']);
        }
        $about = $this->sanitizeAbout($rawAbout);
        $captchaEnabled = $this->checked($request->input('captcha_enabled', false));
        $isFeatured = $this->checked($request->input('is_featured', false));
        $isActive = $this->checked($request->input('is_active', false));
        $maintenanceMode = $this->checked($request->input('maintenance_mode', false));
        if ($captchaEnabled === 1 && (trim((string) getenv('TURNSTILE_SITE_KEY')) === ''
            || trim((string) getenv('TURNSTILE_SECRET_KEY')) === ''
            || trim((string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: '')) === '')) {
            return (new Response())->status(422)->json(['error' => 'Configure APP_URL, TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY before enabling CAPTCHA.']);
        }

        if (!$id || !$categoryId || $name === '' || mb_strlen($name) > 150 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 150
            || $sortOrder === false || $sortOrder < 0 || $sortOrder > 1000000
            || $dailyLimit === false || $dailyLimit < 0 || $dailyLimit > 1000000
            || !in_array($access, self::ACCESS_LEVELS, true)
            || mb_strlen($icon) > 100 || mb_strlen($metaTitle) > 255
            || mb_strlen($metaDescription) > 500 || mb_strlen($metaKeywords) > 500
            || mb_strlen($canonical) > 500 || mb_strlen($about) > 100000) {
            return (new Response())->status(422)->json(['error' => 'Please check the tool fields and try again.']);
        }
        if ($canonical !== '' && (!str_starts_with($canonical, '/') || str_starts_with($canonical, '//') || str_contains($canonical, "\\") || preg_match('/[\r\n]/', $canonical))) {
            return (new Response())->status(422)->json(['error' => 'Canonical URL must be a safe site-relative path.']);
        }
        $categoryExists = $this->pdo->prepare('SELECT id FROM tool_categories WHERE id=? AND is_active=1');
        $categoryExists->execute([$categoryId]);
        if (!$categoryExists->fetchColumn()) {
            return (new Response())->status(422)->json(['error' => 'Choose an active tool category.']);
        }
        $exists = $this->pdo->prepare('SELECT id,slug FROM tools WHERE id=?');
        $exists->execute([$id]);
        $current = $exists->fetch();
        if (!$current) {
            return (new Response())->status(404)->json(['error' => 'Tool not found.']);
        }
        $duplicate = $this->pdo->prepare('SELECT id FROM tools WHERE slug=? AND id<>?');
        $duplicate->execute([$slug, $id]);
        if ($duplicate->fetchColumn()) {
            return (new Response())->status(409)->json(['error' => 'That public slug is already assigned to another tool.']);
        }

        $this->pdo->beginTransaction();
        try {
            if ($current['slug'] !== $slug) {
                $history = $this->pdo->prepare('INSERT INTO tool_slug_history (tool_id,old_slug,new_slug) VALUES (?,?,?)');
                $history->execute([$id, $current['slug'], $slug]);
                $redirect = $this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,301,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=301,is_active=1');
                $redirect->execute(['/tools/' . $current['slug'], '/tools/' . $slug]);
            }
            $save = $this->pdo->prepare('UPDATE tools SET category_id=?,name=?,slug=?,icon=?,sort_order=?,is_featured=?,is_active=?,maintenance_mode=?,captcha_enabled=?,access_level=?,daily_limit=?,meta_title=?,meta_description=?,meta_keywords=?,canonical_url=?,long_article_html=? WHERE id=?');
            $save->execute([
                $categoryId, $name, $slug, $icon !== '' ? $icon : null, $sortOrder,
                $isFeatured, $isActive, $maintenanceMode, $captchaEnabled,
                $access, $dailyLimit, $metaTitle, $metaDescription, $metaKeywords,
                $canonical !== '' ? $canonical : null, $about, $id,
            ]);
            $this->audit('update', 'tool', (int) $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception instanceof \PDOException && (string) $exception->getCode() === '23000') {
                return (new Response())->status(409)->json(['error' => 'The slug conflicts with an existing route.']);
            }
            throw $exception;
        }
        return $this->toolsRedirect($request);
    }

    public function toggle(Request $request): Response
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
        $scriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
        if (is_string($scriptPath) && preg_match('~^(.*?)/index\.php$~D', $scriptPath, $matches) === 1) {
            $path = rtrim((string) $matches[1], '/');
        } else {
            $path = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
        }

        return $path !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $path) === 1 ? $path : '';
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
