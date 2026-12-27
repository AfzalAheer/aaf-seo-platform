<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class GoogleCustomSearchService
{
    /** @return array{total_results:string} */
    public function test(string $apiKey, string $searchEngineId): array
    {
        $result = $this->search('site:developers.google.com custom search', $apiKey, $searchEngineId, 1);
        return ['total_results' => $result['total_results']];
    }

    /** @return array{total_results:string,items:list<array{title:string,link:string,snippet:string}>} */
    public function search(string $query, string $apiKey, string $searchEngineId, int $num = 10): array
    {
        $query = trim($query);
        $num = max(1, min(10, $num));
        if (mb_strlen($query, 'UTF-8') < 3 || mb_strlen($query, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/u', $query)) {
            throw new RuntimeException('Search query is invalid.');
        }
        if (!function_exists('curl_init')) throw new RuntimeException('The cURL extension is required.');
        $url = 'https://www.googleapis.com/customsearch/v1?' . http_build_query([
            'key' => $apiKey,
            'cx' => $searchEngineId,
            'q' => $query,
            'num' => $num,
        ]);
        $handle = curl_init($url);
        if ($handle === false) throw new RuntimeException('Unable to initialize the HTTPS request.');
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        if (!is_string($response) || $status !== 200) {
            throw new RuntimeException('Google Custom Search request failed. Check API access and quota.');
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) throw new RuntimeException('Google Custom Search returned an unexpected response.');
        return self::formatResponse($decoded);
    }

    /** @return array{total_results:string,items:list<array{title:string,link:string,snippet:string}>} */
    public static function formatResponse(array $decoded): array
    {
        $items = [];
        foreach (($decoded['items'] ?? []) as $item) {
            if (!is_array($item)) continue;
            $link = trim((string)($item['link'] ?? ''));
            $parts = parse_url($link);
            if (!is_array($parts)
                || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
                || empty($parts['host'])
                || isset($parts['user']) || isset($parts['pass'])) continue;
            $title = html_entity_decode(strip_tags((string)($item['title'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $snippet = html_entity_decode(strip_tags((string)($item['snippet'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $items[] = [
                'title' => mb_substr(trim($title), 0, 200, 'UTF-8'),
                'link' => $link,
                'snippet' => mb_substr(trim($snippet), 0, 500, 'UTF-8'),
            ];
            if (count($items) >= 10) break;
        }
        return [
            'total_results' => (string)($decoded['searchInformation']['totalResults'] ?? '0'),
            'items' => $items,
        ];
    }
}
