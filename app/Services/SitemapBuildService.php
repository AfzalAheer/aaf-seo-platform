<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;

final class SitemapBuildService
{
    private const ROUTABLE_CATEGORIES = ['seo', 'text', 'image', 'developer', 'calculator', 'marketing'];

    public function __construct(private readonly PDO $pdo, private readonly string $blogPostsFile)
    {
    }

    /** @return array{xml:string,gzip:string,url_count:int} */
    public function build(string $baseUrl): array
    {
        $parts = parse_url(trim($baseUrl));
        if (!is_array($parts)
            || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array((string)($parts['path'] ?? ''), ['', '/'], true)) {
            throw new InvalidArgumentException('APP_URL must be an absolute HTTP or HTTPS origin.');
        }
        $origin = strtolower((string)$parts['scheme']) . '://' . strtolower((string)$parts['host']);
        if (isset($parts['port'])) $origin .= ':' . (int)$parts['port'];
        $nowExpression = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? "datetime('now')" : 'UTC_TIMESTAMP()';

        $urls = [$origin . '/', $origin . '/tools', $origin . '/blog'];
        $categories = $this->pdo->query('SELECT slug FROM tool_categories WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($categories as $slug) {
            $slug = (string)$slug;
            if (in_array($slug, self::ROUTABLE_CATEGORIES, true)) $urls[] = $origin . '/category/' . rawurlencode($slug);
        }

        $tools = $this->pdo->query(
            'SELECT t.slug FROM tools t
             INNER JOIN tool_categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND t.maintenance_mode = 0 AND c.is_active = 1
             ORDER BY t.slug ASC LIMIT 10000'
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tools as $slug) {
            $slug = (string)$slug;
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1) {
                $urls[] = $origin . '/tools/' . rawurlencode($slug);
            }
        }

        $pages = $this->pdo->query(
            "SELECT slug FROM pages
             WHERE status='published' AND deleted_at IS NULL AND (published_at IS NULL OR published_at <= {$nowExpression})
               AND deleted_at IS NULL
             ORDER BY slug ASC LIMIT 10000"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pages as $slug) {
            $slug = (string)$slug;
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1) {
                $urls[] = $origin . '/page/' . rawurlencode($slug);
            }
        }

        $posts = $this->pdo->query(
            "SELECT slug FROM posts
             WHERE status='published' AND (published_at IS NULL OR published_at <= {$nowExpression})
             ORDER BY slug ASC LIMIT 10000"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($posts as $slug) {
            $slug = (string)$slug;
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1) {
                $urls[] = $origin . '/blog/' . rawurlencode($slug);
            }
        }

        $urls = array_slice(array_values(array_unique($urls)), 0, 10000);
        $xml = (new SitemapGenerator())->urls($urls);
        $gzip = gzencode($xml, 9);
        if (!is_string($gzip)) throw new InvalidArgumentException('Unable to compress sitemap output.');
        return [
            'xml' => $xml,
            'gzip' => $gzip,
            'url_count' => count($urls),
        ];
    }
}
