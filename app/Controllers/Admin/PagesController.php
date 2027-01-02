<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\ToolContentSanitizer;
use DateTimeImmutable;
use Throwable;

final class PagesController extends AdminControllerBase
{
    private const PAGE_SIZE = 25;

    private function slugify(string $value): string
    {
        if (function_exists('iconv')) $value = (string)(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value);
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
        return substr($slug, 0, 190);
    }

    private function validSlug(string $slug): bool
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) === 1;
    }

    private function csrfValid(Request $request): bool
    {
        return $this->security !== null && $this->verifyCsrf($this->security, $request->input('_csrf', ''));
    }

    private function redirectToList(string $status = 'all'): Response
    {
        return (new Response())->header('Location', '/admin/pages?status=' . rawurlencode($status))->status(303)->body('');
    }

    private function assertNoRedirectLoop(string $source, string $target, ?int $ignoreId = null): void
    {
        if ($source === $target) throw new \InvalidArgumentException('A page cannot redirect to itself.');
        $seen = [$source => true];
        $cursor = $target;
        for ($depth = 0; $depth < 12; $depth++) {
            if (isset($seen[$cursor])) throw new \InvalidArgumentException('This redirect would create a redirect loop.');
            $seen[$cursor] = true;
            $sql = 'SELECT target_url FROM redirects WHERE source_path = ? AND is_active = 1';
            $params = [$cursor];
            if ($ignoreId !== null) { $sql .= ' AND id <> ?'; $params[] = $ignoreId; }
            $statement = $this->pdo->prepare($sql . ' LIMIT 1');
            $statement->execute($params);
            $next = $statement->fetchColumn();
            if (!is_string($next) || $next === '') return;
            if (!str_starts_with($next, '/') || str_starts_with($next, '//')) return;
            $cursor = $next;
        }
        throw new \InvalidArgumentException('Redirect chain is too long to validate safely.');
    }

    public function index(Request $request): Response
    {
        $status = (string)$request->query('status', 'all');
        if (!in_array($status, ['all','draft','scheduled','published','archived','trash'], true)) $status = 'all';
        $query = trim((string)$request->query('q', ''));
        $pageNum = max(1, (int)$request->query('page', 1));
        $where = ' WHERE 1=1';
        $params = [];
        if ($status !== 'all') { $where .= ' AND status = :status'; $params['status'] = $status; }
        if ($query !== '') { $where .= ' AND (title LIKE :q1 OR slug LIKE :q2)'; $params['q1'] = '%' . mb_substr($query, 0, 100) . '%'; $params['q2'] = $params['q1']; }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM pages' . $where);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($total / self::PAGE_SIZE));
        $pageNum = min($pageNum, $totalPages);
        $list = $this->pdo->prepare('SELECT id,title,slug,status,published_at,menu_location,menu_order,updated_at FROM pages'
            . $where . ' ORDER BY updated_at DESC, id DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . (($pageNum - 1) * self::PAGE_SIZE));
        $list->execute($params);
        $pages = $list->fetchAll(\PDO::FETCH_ASSOC);
        $editId = filter_var($request->query('edit'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $editing = null;
        if ($editId) {
            $one = $this->pdo->prepare('SELECT * FROM pages WHERE id=? LIMIT 1');
            $one->execute([$editId]);
            $editing = $one->fetch(\PDO::FETCH_ASSOC) ?: null;
        }
        $menuPages = $this->pdo->query("SELECT id,title,slug,menu_location,menu_order FROM pages WHERE status='published' AND menu_location IN ('header','footer') ORDER BY menu_location,menu_order,title")->fetchAll(\PDO::FETCH_ASSOC);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/pages.php';
        return $this->html('Pages CMS', 'pages', (string)ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        $id = filter_var($request->input('id', 0), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if ($id === false) return (new Response())->status(422)->json(['error'=>'Invalid page ID.']);
        $title = trim((string)$request->input('title', ''));
        $slug = $this->slugify(trim((string)$request->input('slug', '')) ?: $title);
        $excerpt = trim((string)$request->input('excerpt', ''));
        $rawContent = (string)$request->input('content_html', '');
        $metaTitle = trim((string)$request->input('meta_title', ''));
        $metaDescription = trim((string)$request->input('meta_description', ''));
        $canonical = trim((string)$request->input('canonical_url', ''));
        $noindex = $request->input('noindex') === '1' ? 1 : 0;
        $menuLocation = (string)$request->input('menu_location', 'none');
        $menuOrder = max(0, min(9999, (int)$request->input('menu_order', 0)));
        if ($title === '' || mb_strlen($title) > 255 || !$this->validSlug($slug) || mb_strlen($excerpt) > 500
            || mb_strlen($metaTitle) > 255 || mb_strlen($metaDescription) > 500 || mb_strlen($canonical) > 500
            || !in_array($menuLocation, ['none','header','footer'], true)) {
            return (new Response())->status(422)->json(['error'=>'Enter a valid title, slug, SEO metadata and menu placement.']);
        }
        if ($canonical !== '' && (!filter_var($canonical, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string)parse_url($canonical, PHP_URL_SCHEME)), ['http','https'], true))) {
            return (new Response())->status(422)->json(['error'=>'Canonical URL must be a valid HTTP or HTTPS URL.']);
        }
        try {
            $content = ToolContentSanitizer::sanitize($rawContent);
            $this->pdo->beginTransaction();
            $oldSlug = null;
            $oldStatus = 'draft';
            $oldPublishedAt = null;
            if ($id > 0) {
                $existing = $this->pdo->prepare('SELECT slug,status,published_at FROM pages WHERE id=? LIMIT 1');
                $existing->execute([$id]);
                $row = $existing->fetch(\PDO::FETCH_ASSOC);
                if (!is_array($row)) { $this->pdo->rollBack(); return (new Response())->status(404)->json(['error'=>'Page not found.']); }
                $oldSlug = (string)$row['slug'];
                $oldStatus = (string)$row['status'];
                $oldPublishedAt = $row['published_at'];
                $statement = $this->pdo->prepare('UPDATE pages SET title=?,slug=?,excerpt=?,content_html=?,meta_title=?,meta_description=?,canonical_url=?,noindex=?,menu_location=?,menu_order=? WHERE id=?');
                $statement->execute([$title,$slug,$excerpt,$content,$metaTitle,$metaDescription,$canonical,$noindex,$menuLocation,$menuOrder,$id]);
            } else {
                $statement = $this->pdo->prepare('INSERT INTO pages (title,slug,excerpt,content_html,meta_title,meta_description,canonical_url,noindex,status,menu_location,menu_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                $statement->execute([$title,$slug,$excerpt,$content,$metaTitle,$metaDescription,$canonical,$noindex,'draft','none',0]);
                $id = (int)$this->pdo->lastInsertId();
            }
            if (is_string($oldSlug) && $oldSlug !== $slug && $oldStatus === 'published') {
                $source = '/page/' . $oldSlug;
                $target = '/page/' . $slug;
                $this->assertNoRedirectLoop($source, $target);
                $this->pdo->prepare('INSERT INTO redirects (source_path,target_url,status_code,is_active) VALUES (?,?,301,1) ON DUPLICATE KEY UPDATE target_url=VALUES(target_url),status_code=301,is_active=1')
                    ->execute([$source,$target]);
            }
            $this->audit($id > 0 && $oldSlug !== null ? 'update' : 'create', 'page', (int)$id);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[AAF pages] Save failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error'=>'Page could not be saved. Check slug uniqueness and content limits.']);
        }
        return (new Response())->header('Location', '/admin/pages?edit=' . (int)$id)->status(303)->body('');
    }

    public function publish(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $scheduled = trim((string)$request->input('published_at', ''));
        if (!$id) return (new Response())->status(422)->json(['error'=>'Invalid page ID.']);
        try {
            $date = $scheduled !== '' ? new DateTimeImmutable($scheduled, new \DateTimeZone('UTC')) : new DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $status = $date > new DateTimeImmutable('now', new \DateTimeZone('UTC')) ? 'scheduled' : 'published';
            $publishedAt = $date->format('Y-m-d H:i:s');
            $update = $this->pdo->prepare('UPDATE pages SET status=?,published_at=?,deleted_at=NULL WHERE id=?');
            $update->execute([$status,$publishedAt,$id]);
            if ($update->rowCount() === 0) {
                $exists = $this->pdo->prepare('SELECT id FROM pages WHERE id=? LIMIT 1');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) return (new Response())->status(404)->json(['error'=>'Page not found.']);
            }
            $this->audit($status === 'scheduled' ? 'schedule' : 'publish', 'page', (int)$id);
        } catch (Throwable $exception) {
            error_log('[AAF pages] Publish failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error'=>'Page could not be published or scheduled.']);
        }
        return $this->redirectToList($status);
    }

    public function archive(Request $request): Response
    {
        return $this->changeStatus($request, 'archived', 'archive');
    }

    public function trash(Request $request): Response
    {
        return $this->changeStatus($request, 'trash', 'trash');
    }

    public function restore(Request $request): Response
    {
        return $this->changeStatus($request, 'draft', 'restore');
    }

    private function changeStatus(Request $request, string $status, string $action): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$id) return (new Response())->status(422)->json(['error'=>'Invalid page ID.']);
        $sql = $status === 'trash'
            ? "UPDATE pages SET status='trash',deleted_at=UTC_TIMESTAMP(),menu_location='none' WHERE id=?"
            : ($status === 'draft'
                ? "UPDATE pages SET status='draft',deleted_at=NULL,published_at=NULL,menu_location='none' WHERE id=?"
                : "UPDATE pages SET status='archived',menu_location='none' WHERE id=?");
        try {
            $update = $this->pdo->prepare($sql);
            $update->execute([$id]);
            if ($update->rowCount() === 0) {
                $exists = $this->pdo->prepare('SELECT id FROM pages WHERE id=? LIMIT 1');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) return (new Response())->status(404)->json(['error'=>'Page not found.']);
            }
            $this->audit($action, 'page', (int)$id);
        } catch (Throwable $exception) {
            error_log('[AAF pages] Status change failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error'=>'Page status could not be changed.']);
        }
        return $this->redirectToList($status);
    }

    public function menuOrder(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        $ids = $request->input('ids', []);
        if (!is_array($ids) || count($ids) > 100) return (new Response())->status(422)->json(['error'=>'Invalid menu ordering.']);
        try {
            $this->pdo->beginTransaction();
            $update = $this->pdo->prepare("UPDATE pages SET menu_order=? WHERE id=? AND status='published' AND menu_location IN ('header','footer')");
            foreach (array_values($ids) as $order => $id) {
                $pageId = filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                if (!$pageId) throw new \InvalidArgumentException('Invalid page in menu ordering.');
                $update->execute([$order + 1, $pageId]);
            }
            $this->audit('reorder_menu', 'pages');
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('[AAF pages] Menu reorder failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error'=>'Menu order could not be saved.']);
        }
        return $this->redirectToList('published');
    }
}
