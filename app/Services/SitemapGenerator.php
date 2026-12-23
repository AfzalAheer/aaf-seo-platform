<?php

/**
 * app/Services/SitemapGenerator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Services;

/**
 * SitemapGenerator class implementation.
 */
final class SitemapGenerator
{
    /**
     * Execute the urls operation.
     *
     * @return mixed
     */
    public function urls(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>' . htmlspecialchars((string) $url, ENT_XML1) . '</loc></url>';
        }
        return $xml . '</urlset>';
    }

    /**
     * Execute the index operation.
     *
     * @return mixed
     */
    public function index(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<sitemap><loc>' . htmlspecialchars((string) $url, ENT_XML1) . '</loc></sitemap>';
        }
        return $xml . '</sitemapindex>';
    }
}
