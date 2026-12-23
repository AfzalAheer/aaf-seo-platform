<?php

/**
 * app/Tools/Seo/SeoHttpSupport.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

/**
 * SeoHttpSupport class implementation.
 */
final class SeoHttpSupport
{
    /**
     * Execute the inspect operation.
     *
     * @return mixed
     */
    public static function inspect(string $url): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            return ['error' => 'URL must use HTTP or HTTPS.', 'status' => 0, 'headers' => [], 'meta' => []];
        }
        $context = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'AAF-SEO-Tool/1.0', 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $context);
        $headers = [];
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\\S+\\s+(\\d{3})#', $line, $match)) {
                $headers['_status'] = (int) $match[1];
            } elseif (str_contains($line, ':')) {
                [$name, $value] = array_map('trim', explode(':', $line, 2));
                $headers[strtolower($name)] = $value;
            }
        }
        $html = is_string($body) ? $body : '';
        $meta = [];
        if (preg_match_all('#<meta[^>]+(?:name|property)=["\']([^"\']+)["\'][^>]+content=["\']([^"\']*)["\'][^>]*>#i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $meta[strtolower($match[1])] = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        $title = '';
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $match)) {
            $title = trim(strip_tags($match[1]));
        }
        return ['status' => $headers['_status'] ?? 0, 'headers' => $headers, 'meta' => $meta, 'title' => $title, 'body' => $html];
    }
}
