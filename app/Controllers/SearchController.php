<?php

declare(strict_types=1);

namespace App\Controllers;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\RateLimiter;
use AAF\Security\SecretVault;
use App\Services\GoogleCustomSearchService;
use App\Services\GoogleSearchSettingsRepository;
use PDO;
use Throwable;

final class SearchController
{
    public function __construct(private readonly PDO $pdo, private readonly string $basePath)
    {
    }

    public function index(Request $request): Response
    {
        $query = trim((string)$request->query('q', ''));
        $results = [];
        $totalResults = '0';
        $searchError = '';
        if ($query !== '') {
            if (mb_strlen($query, 'UTF-8') < 3 || mb_strlen($query, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/u', $query)) {
                $searchError = 'Enter a search phrase between 3 and 100 characters.';
            } else {
                $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                $limiter = new RateLimiter($this->basePath . '/storage/rate-limits');
                if (!$limiter->allow('public-google-search:' . $ipHash, 10, 60)) {
                    $searchError = 'Search limit reached. Please wait before trying again.';
                } else {
                    $settings = (new GoogleSearchSettingsRepository())->get($this->pdo);
                    if (!is_array($settings)) {
                        $searchError = 'Site search is not configured yet.';
                    } else {
                        try {
                            $apiKey = (new SecretVault())->decrypt([
                                'ciphertext' => (string)$settings['api_key_ciphertext'],
                                'nonce' => (string)$settings['api_key_nonce'],
                                'tag' => (string)$settings['api_key_tag'],
                            ]);
                            $cache = $this->cached($query, (string)$settings['search_engine_id']);
                            if ($cache !== null) {
                                $data = $cache;
                            } else {
                                $data = (new GoogleCustomSearchService())->search($query, $apiKey, (string)$settings['search_engine_id'], 10);
                                $this->storeCache($query, (string)$settings['search_engine_id'], $data);
                            }
                            $results = $data['items'];
                            $totalResults = $data['total_results'];
                        } catch (Throwable $exception) {
                            error_log('[AAF public search] ' . $exception->getMessage());
                            $searchError = 'Search is temporarily unavailable. Please try again later.';
                        }
                    }
                }
            }
        }

        require_once $this->basePath . '/themes/aaf-default/templates/layout.php';
        ob_start();
        include $this->basePath . '/resources/views/search.php';
        $content = (string)ob_get_clean();
        return (new Response())
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-store')
            ->body(aaf_default_layout('Search', $content, 'Search the site using Google Custom Search.'));
    }

    private function cached(string $query, string $engineId): ?array
    {
        $path = $this->cachePath($query, $engineId);
        if ($path === null || is_link($path) || !is_file($path) || filemtime($path) < time() - 300) return null;
        $data = json_decode((string)file_get_contents($path), true);
        if (!is_array($data) || !isset($data['items'], $data['total_results']) || !is_array($data['items'])) return null;
        return GoogleCustomSearchService::formatResponse([
            'searchInformation' => ['totalResults' => (string)$data['total_results']],
            'items' => $data['items'],
        ]);
    }

    private function storeCache(string $query, string $engineId, array $data): void
    {
        $path = $this->cachePath($query, $engineId, true);
        if ($path === null || is_link($path)) return;
        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (@file_put_contents($temporary, $json, LOCK_EX) !== false && @chmod($temporary, 0600) && @rename($temporary, $path)) return;
        if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
    }

    private function cachePath(string $query, string $engineId, bool $create = false): ?string
    {
        $storage = $this->basePath . '/storage';
        $cacheRoot = $storage . '/cache';
        $directory = $cacheRoot . '/google-search';
        if (is_link($storage) || is_link($cacheRoot) || is_link($directory)) return null;
        if ($create && !is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) return null;
        if (!is_dir($directory)) return null;
        $realRoot = realpath($directory);
        if ($realRoot === false) return null;
        return $realRoot . '/' . hash('sha256', $engineId . "\0" . mb_strtolower($query, 'UTF-8')) . '.json';
    }
}
