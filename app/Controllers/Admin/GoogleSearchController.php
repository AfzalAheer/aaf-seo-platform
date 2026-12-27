<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\RateLimiter;
use AAF\Security\SecretVault;
use App\Services\GoogleCustomSearchService;
use App\Services\GoogleSearchSettingsRepository;
use RuntimeException;
use Throwable;

final class GoogleSearchController extends AdminControllerBase
{
    private function repository(): GoogleSearchSettingsRepository
    {
        return new GoogleSearchSettingsRepository();
    }

    public function index(Request $request): Response
    {
        $settings = $this->repository()->get($this->pdo);
        $configured = is_array($settings);
        $maskedKey = '';
        if ($configured) {
            try {
                $key = (new SecretVault())->decrypt([
                    'ciphertext' => (string)$settings['api_key_ciphertext'],
                    'nonce' => (string)$settings['api_key_nonce'],
                    'tag' => (string)$settings['api_key_tag'],
                ]);
                $maskedKey = '••••' . substr($key, -4);
            } catch (Throwable) {
                $configured = false;
            }
        }
        $searchEngineId = (string)($settings['search_engine_id'] ?? '');
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/google-search.php';
        return $this->html('Google Custom Search', 'google-search', (string)ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $apiKey = trim((string)$request->input('api_key', ''));
        $searchEngineId = trim((string)$request->input('search_engine_id', ''));
        if (!preg_match('/^[A-Za-z0-9:_-]{5,255}$/', $searchEngineId)
            || ($apiKey !== '' && !preg_match('/^[A-Za-z0-9_-]{20,200}$/', $apiKey))) {
            return (new Response())->status(422)->json(['error' => 'API key or search engine ID format is invalid.']);
        }
        $existing = $this->repository()->get($this->pdo);
        if ($apiKey === '' && !is_array($existing)) {
            return (new Response())->status(422)->json(['error' => 'Enter an API key before saving the first configuration.']);
        }
        try {
            if ($apiKey !== '') {
                $secret = (new SecretVault())->encrypt($apiKey);
            } else {
                $secret = [
                    'ciphertext' => (string)$existing['api_key_ciphertext'],
                    'nonce' => (string)$existing['api_key_nonce'],
                    'tag' => (string)$existing['api_key_tag'],
                ];
            }
            $this->repository()->save($this->pdo, $secret, $searchEngineId);
        } catch (Throwable $exception) {
            error_log('[AAF Google Search settings] ' . $exception->getMessage());
            return (new Response())->status(503)->json(['error' => 'Unable to save encrypted search settings. Check APP_KEY and server configuration.']);
        }
        $this->audit('update', 'google_search_settings');
        return (new Response())->header('Location', '/admin/google-search?saved=1')->status(302)->body('');
    }

    public function test(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $actorId = (int)($_SESSION['aaf_user_id'] ?? 0);
        $limiter = new RateLimiter(dirname(__DIR__, 3) . '/storage/rate-limits');
        if ($actorId < 1 || !$limiter->allow('google-search-test:' . $actorId, 5, 3600)) {
            return (new Response())->status(429)->json(['error' => 'Search connection test limit reached.']);
        }
        $settings = $this->repository()->get($this->pdo);
        if (!is_array($settings)) return (new Response())->status(422)->json(['error' => 'Save the API configuration first.']);
        try {
            $key = (new SecretVault())->decrypt([
                'ciphertext' => (string)$settings['api_key_ciphertext'],
                'nonce' => (string)$settings['api_key_nonce'],
                'tag' => (string)$settings['api_key_tag'],
            ]);
            $result = (new GoogleCustomSearchService())->test($key, (string)$settings['search_engine_id']);
            $this->audit('test_connection', 'google_search_settings');
            return (new Response())->json(['status' => 'success', 'total_results' => $result['total_results']]);
        } catch (Throwable $exception) {
            error_log('[AAF Google Search test] ' . $exception->getMessage());
            return (new Response())->status(503)->json(['error' => 'Google Custom Search connection test failed. Check configuration and application logs.']);
        }
    }
}
