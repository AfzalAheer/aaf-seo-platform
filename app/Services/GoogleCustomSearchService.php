<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class GoogleCustomSearchService
{
    /** @return array{total_results:string} */
    public function test(string $apiKey, string $searchEngineId): array
    {
        if (!function_exists('curl_init')) throw new RuntimeException('The cURL extension is required.');
        $url = 'https://www.googleapis.com/customsearch/v1?' . http_build_query([
            'key' => $apiKey,
            'cx' => $searchEngineId,
            'q' => 'site:developers.google.com custom search',
            'num' => 1,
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
            throw new RuntimeException('Google Custom Search test failed. Check the API key, engine ID, quota and API access.');
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded) || !isset($decoded['searchInformation']['totalResults'])) {
            throw new RuntimeException('Google Custom Search returned an unexpected response.');
        }
        return ['total_results' => (string)$decoded['searchInformation']['totalResults']];
    }
}
