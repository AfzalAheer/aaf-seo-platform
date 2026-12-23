<?php

declare(strict_types=1);

namespace App\Services;

final class JsonLdBuilder
{
    public function webApplication(array $page): string
    {
        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => (string) ($page['name'] ?? ''),
            'url' => (string) ($page['url'] ?? ''),
        ], JSON_UNESCAPED_SLASHES);
    }

    public function article(array $post): string
    {
        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => (string) ($post['title'] ?? ''),
            'description' => (string) ($post['excerpt'] ?? ''),
            'datePublished' => (string) ($post['published_at'] ?? ''),
            'author' => ['@type' => 'Person', 'name' => (string) ($post['author'] ?? '')],
        ], JSON_UNESCAPED_SLASHES);
    }

    public function script(string $json): string
    {
        return '<script type="application/ld+json">' . $json . '</script>';
    }
}
