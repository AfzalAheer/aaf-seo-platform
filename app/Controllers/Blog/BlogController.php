<?php

declare(strict_types=1);

namespace App\Controllers\Blog;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\SecurityManager;
use App\Controllers\CommentController;
use App\Services\ToolContentSanitizer;
use Closure;
use PDO;
use Throwable;

final class BlogController
{
    private readonly Closure $resolveTemplate;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $basePath,
        private readonly ?SecurityManager $security,
        callable $resolveTemplate
    ) {
        $this->resolveTemplate = Closure::fromCallable($resolveTemplate);
    }

    private function publicContext(): void
    {
        $GLOBALS['AAF_PUBLIC_PDO'] = $this->pdo;
        try { $GLOBALS['AAF_SITE_SETTINGS'] = \App\Services\SiteSettingsRepository::read($this->pdo); }
        catch (Throwable) { $GLOBALS['AAF_SITE_SETTINGS'] = []; }
    }

    private function clearPublicContext(): void
    {
        unset($GLOBALS['AAF_PUBLIC_PDO'], $GLOBALS['AAF_SITE_SETTINGS']);
    }

    public function index(Request $request): Response
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = 12;
        $total = (int)$this->pdo->query("SELECT COUNT(*) FROM posts WHERE status='published' AND deleted_at IS NULL AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP())")->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $statement = $this->pdo->prepare(
            "SELECT p.id,p.slug,p.title,p.excerpt,p.featured_image,p.featured_alt,p.meta_title,p.meta_description,p.published_at,p.created_at,
                    c.name AS category_name,u.name AS author_name
             FROM posts p
             LEFT JOIN blog_categories c ON c.id=p.category_id
             LEFT JOIN users u ON u.id=p.author_id
             WHERE p.status='published' AND p.deleted_at IS NULL AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             ORDER BY COALESCE(p.published_at,p.created_at) DESC,p.id DESC
             LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage)
        );
        $statement->execute();
        $posts = $statement->fetchAll(PDO::FETCH_ASSOC);
        $title = 'Journal';
        $description = 'Practical guidance on SEO, accessibility, development and content operations.';
        $meta = ['canonical_url' => $page > 1 ? '/blog?page=' . $page : '/blog'];
        $schema = ['@context'=>'https://schema.org','@type'=>'Blog','name'=>'SeoXTools Journal','description'=>$description];
        $this->publicContext();
        ob_start();
        try { $templatePath = ($this->resolveTemplate)('blog-index.php'); include $templatePath; $html = (string)ob_get_clean(); }
        catch (Throwable $exception) { ob_end_clean(); $this->clearPublicContext(); throw $exception; }
        $this->clearPublicContext();
        return (new Response())->header('Content-Type','text/html; charset=utf-8')
            ->header('Cache-Control','public, max-age=60')->body($html);
    }

    public function post(Request $request): Response
    {
        $slug = trim((string)$request->query('slug', ''));
        if ($slug === '' && preg_match('~^/blog/([a-z0-9]+(?:-[a-z0-9]+)*)$~D', $request->path(), $match) === 1) $slug = $match[1];
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) {
            return (new Response())->status(404)->header('Content-Type','text/plain; charset=utf-8')->body('Article not found.');
        }
        $statement = $this->pdo->prepare(
            "SELECT p.*,c.name AS category_name,u.name AS author_name
             FROM posts p LEFT JOIN blog_categories c ON c.id=p.category_id
             LEFT JOIN users u ON u.id=p.author_id
             WHERE p.slug=? AND p.status='published' AND p.deleted_at IS NULL
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP()) LIMIT 1"
        );
        $statement->execute([$slug]);
        $post = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($post)) {
            $sourcePath = '/blog/' . $slug;
            $redirect = $this->pdo->prepare('SELECT target_url,status_code FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
            $redirect->execute([$sourcePath]);
            $target = $redirect->fetch(PDO::FETCH_ASSOC);
            if (is_array($target)) {
                $destination = trim((string)($target['target_url'] ?? ''));
                $safe = str_starts_with($destination, '/') && !str_starts_with($destination, '//');
                $seen = [$sourcePath => true]; $cursor = $destination; $loop = false;
                for ($depth=0; $safe && $depth<12; $depth++) {
                    if (isset($seen[$cursor])) { $loop=true; break; }
                    $seen[$cursor]=true;
                    $nextQuery=$this->pdo->prepare('SELECT target_url FROM redirects WHERE source_path=? AND is_active=1 LIMIT 1');
                    $nextQuery->execute([$cursor]);$nextTarget=$nextQuery->fetchColumn();
                    if(!is_string($nextTarget)||$nextTarget==='')break;
                    if(!str_starts_with($nextTarget,'/')||str_starts_with($nextTarget,'//')){$safe=false;break;}
                    $cursor=$nextTarget;
                }
                if($safe&&!$loop&&$destination!==$sourcePath){
                    $status=in_array((int)$target['status_code'],[301,302],true)?(int)$target['status_code']:301;
                    return(new Response())->header('Location',$destination)->status($status)->body('');
                }
            }
            return (new Response())->status(404)->header('Content-Type','text/plain; charset=utf-8')->body('Article not found.');
        }
        try {
            $contentHtml = ToolContentSanitizer::sanitize((string)$post['content_html']);
        } catch (Throwable $exception) {
            error_log('[AAF blog] Content sanitization failed: ' . $exception->getMessage());
            return (new Response())->status(503)->header('Content-Type','text/plain; charset=utf-8')->body('Article is temporarily unavailable.');
        }
        $wordCount = str_word_count(strip_tags($contentHtml));
        $readingMinutes = max(1, (int)ceil($wordCount / 220));
        $tocItems = [];
        $seenIds = [];
        $contentHtml = preg_replace_callback('/<h2(?:\s+[^>]*)?>(.*?)<\/h2>/is', static function (array $match) use (&$tocItems, &$seenIds): string {
            $headingText = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $base = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $headingText), '-')) ?: 'section';
            $id = $base; $suffix = 2;
            while (isset($seenIds[$id])) $id = $base . '-' . $suffix++;
            $seenIds[$id] = true;
            $tocItems[] = ['id'=>$id,'title'=>$headingText];
            return '<h2 id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '">' . $match[1] . '</h2>';
        }, $contentHtml) ?? $contentHtml;
        $tagsStatement = $this->pdo->prepare('SELECT t.name,t.slug FROM post_tags pt INNER JOIN blog_tags t ON t.id=pt.tag_id WHERE pt.post_id=? ORDER BY t.name');
        $tagsStatement->execute([(int)$post['id']]);
        $tags = $tagsStatement->fetchAll(PDO::FETCH_ASSOC);
        $relatedStatement = $this->pdo->prepare(
            "SELECT slug,title,excerpt,featured_image FROM posts
             WHERE status='published' AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP())
               AND category_id <=> ? AND id<>? ORDER BY COALESCE(published_at,created_at) DESC LIMIT 3"
        );
        $relatedStatement->execute([$post['category_id'],(int)$post['id']]);
        $relatedPosts = $relatedStatement->fetchAll(PDO::FETCH_ASSOC);
        $title = trim((string)($post['meta_title'] ?? '')) ?: (string)$post['title'];
        $description = trim((string)($post['meta_description'] ?? '')) ?: (string)($post['excerpt'] ?? '');
        $canonical = trim((string)($post['canonical_url'] ?? ''));
        $meta = ['canonical_url'=>$canonical !== '' ? $canonical : '/blog/' . rawurlencode($slug),'noindex'=>(bool)($post['noindex'] ?? false),'og_title'=>trim((string)($post['og_title'] ?? '')) ?: $title,'og_description'=>trim((string)($post['og_description'] ?? '')) ?: $description,'og_image'=>trim((string)($post['og_image'] ?? '')) ?: (string)($post['featured_image'] ?? '')];
        $schema = [
            '@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>(string)$post['title'],
            'description'=>$description,'datePublished'=>(string)($post['published_at'] ?: $post['created_at']),
            'dateModified'=>(string)($post['updated_at'] ?: ($post['published_at'] ?: $post['created_at'])),
            'image'=>trim((string)($post['og_image'] ?? '')) ?: (trim((string)($post['featured_image'] ?? '')) ?: null),
            'author'=>['@type'=>'Person','name'=>(string)($post['author_name'] ?: 'SeoXTools Editorial')],
            'publisher'=>['@type'=>'Organization','name'=>'SeoXTools'],
            'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$canonical !== '' ? $canonical : aaf_base_url() . '/blog/' . rawurlencode($slug)],
        ];
        $communityMarkup = '';
        if ($this->security !== null) {
            try { $communityMarkup = (new CommentController($this->pdo, $this->security, new \AAF\Security\RateLimiter($this->basePath . '/storage/rate-limits')))->renderSection('article', $slug); }
            catch (Throwable) { $communityMarkup = ''; }
        }
        $this->publicContext();
        ob_start();
        try { $templatePath = ($this->resolveTemplate)('blog-post.php'); include $templatePath; $html = (string)ob_get_clean(); }
        catch (Throwable $exception) { ob_end_clean(); $this->clearPublicContext(); error_log('[AAF blog] Render failed: ' . $exception->getMessage()); return (new Response())->status(503)->body('Article is temporarily unavailable.'); }
        $this->clearPublicContext();
        return (new Response())->header('Content-Type','text/html; charset=utf-8')
            ->header('Cache-Control','public, max-age=60')->body($html);
    }

    public function feed(Request $request): Response
    {
        $rows = $this->pdo->query(
            "SELECT slug,title,excerpt,content_html,published_at,created_at
             FROM posts WHERE status='published' AND deleted_at IS NULL AND (published_at IS NULL OR published_at<=UTC_TIMESTAMP())
             ORDER BY COALESCE(published_at,created_at) DESC LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
        $base = rtrim((string)(getenv('APP_URL') ?: 'http://localhost'), '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/"><channel>'
            . '<title>SeoXTools Journal</title><link>' . htmlspecialchars($base . '/blog', ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</link>'
            . '<description>Practical guidance on SEO, accessibility, development and content operations.</description>'
            . '<language>en</language>';
        foreach ($rows as $row) {
            $link = $base . '/blog/' . rawurlencode((string)$row['slug']);
            $date = (string)($row['published_at'] ?: $row['created_at']);
            $content = ToolContentSanitizer::sanitize((string)$row['content_html']);
            $content = str_replace(']]>', ']]]]><![CDATA[>', $content);
            $xml .= '<item><title>' . htmlspecialchars((string)$row['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</title>'
                . '<link>' . htmlspecialchars($link, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</link>'
                . '<guid isPermaLink="true">' . htmlspecialchars($link, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</guid>'
                . '<pubDate>' . gmdate(DATE_RSS, strtotime($date . ' UTC')) . '</pubDate>'
                . '<description>' . htmlspecialchars((string)($row['excerpt'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</description>'
                . '<content:encoded><![CDATA[' . $content . ']]></content:encoded></item>';
        }
        $xml .= '</channel></rss>';
        return (new Response())->header('Content-Type','application/rss+xml; charset=utf-8')
            ->header('Cache-Control','public, max-age=300')->body($xml);
    }

    public function related(Request $request): Response
    {
        $slug = trim((string)$request->query('slug', ''));
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) return (new Response())->status(422)->json(['error'=>'Invalid article slug.']);
        $statement = $this->pdo->prepare("SELECT id,category_id FROM posts WHERE slug=? AND status='published' AND deleted_at IS NULL AND (published_at IS NULL OR published_at<=UTC_TIMESTAMP()) LIMIT 1");
        $statement->execute([$slug]);
        $post = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($post)) return (new Response())->status(404)->json(['error'=>'Article not found.']);
        $related = $this->pdo->prepare("SELECT slug,title,excerpt FROM posts WHERE status='published' AND deleted_at IS NULL AND (published_at IS NULL OR published_at<=UTC_TIMESTAMP()) AND category_id <=> ? AND id<>? ORDER BY COALESCE(published_at,created_at) DESC LIMIT 5");
        $related->execute([$post['category_id'],(int)$post['id']]);
        return (new Response())->json(['related'=>$related->fetchAll(PDO::FETCH_ASSOC)]);
    }
}
