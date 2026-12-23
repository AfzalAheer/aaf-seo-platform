<?php

/**
 * app/Services/SeoMetaBuilder.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Services;

/**
 * SeoMetaBuilder class implementation.
 */
final class SeoMetaBuilder
{
    /**
     * Execute the build operation.
     *
     * @return mixed
     */
    public function build(array $page): array
    {
        $title = trim((string) ($page['title'] ?? ''));
        $description = trim((string) ($page['description'] ?? ''));
        $canonical = trim((string) ($page['canonical'] ?? ''));
        return [
            'title' => $title,
            'description' => mb_substr($description, 0, 160),
            'canonical' => $canonical,
            'robots' => ($page['noindex'] ?? false) ? 'noindex,nofollow' : 'index,follow',
            'open_graph' => [
                'og:title' => $title,
                'og:description' => mb_substr($description, 0, 200),
                'og:url' => $canonical,
            ],
        ];
    }

    /**
     * Execute the html operation.
     *
     * @return mixed
     */
    public function html(array $page): string
    {
        $meta = $this->build($page);
        $lines = [
            '<title>' . htmlspecialchars($meta['title']) . '</title>',
            '<meta name="description" content="' . htmlspecialchars($meta['description']) . '">',
            '<meta name="robots" content="' . htmlspecialchars($meta['robots']) . '">',
        ];
        if ($meta['canonical'] !== '') {
            $lines[] = '<link rel="canonical" href="' . htmlspecialchars($meta['canonical']) . '">';
        }
        foreach ($meta['open_graph'] as $property => $content) {
            $lines[] = '<meta property="' . htmlspecialchars($property) . '" content="' . htmlspecialchars((string) $content) . '">';
        }
        return implode("\n", $lines);
    }
}
