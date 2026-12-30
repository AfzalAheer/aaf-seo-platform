<?php

declare(strict_types=1);

namespace App\Controllers\Tools;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Tools\ToolRegistry;
use App\Services\EntitlementService;
use App\Services\FeatureFlagService;
use App\Services\TurnstileVerifier;
use PDO;
use Throwable;

final class ToolController
{
    /** @var array<string, object>|null */
    private ?array $registry = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, object> */
    private function registry(): array
    {
        if ($this->registry === null) {
            $this->registry = [];
            foreach (ToolRegistry::all() as $tool) {
                $this->registry[get_class($tool)] = $tool;
            }
        }
        return $this->registry;
    }

    public function directory(Request $request): Response
    {
        $stmt = $this->pdo->query(
            'SELECT t.slug, t.name, t.class_name FROM tools t INNER JOIN tool_categories c ON c.id = t.category_id WHERE t.is_active = 1 AND t.maintenance_mode = 0 AND c.is_active = 1 ORDER BY t.sort_order ASC, t.name ASC'
        );
        $tools = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tool = $this->registry()[(string) $row['class_name']] ?? null;
            if (!$tool) {
                continue;
            }
            $tools[] = [
                'name' => (string) $row['name'],
                'slug' => (string) $row['slug'],
                'inputSchema' => $tool->inputSchema(),
            ];
        }
        return (new Response())->json(['tools' => $tools]);
    }

    public function execute(Request $request): Response
    {
        $slug = trim((string) $request->input('slug', $request->input('tool', '')));
        if ($slug === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return (new Response())->json(['error' => 'A valid tool slug is required'], 422);
        }

        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.slug, t.name, t.class_name, t.is_active, t.maintenance_mode, t.access_level, t.captcha_enabled, t.daily_limit
             FROM tools t INNER JOIN tool_categories c ON c.id = t.category_id WHERE t.slug = ? AND c.is_active = 1 LIMIT 1'
        );
        $stmt->execute([$slug]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($record) || (int) $record['is_active'] !== 1) {
            return (new Response())->json(['error' => 'Tool not found'], 404);
        }
        if ((int) $record['maintenance_mode'] === 1) {
            return (new Response())->json(['error' => 'This tool is temporarily unavailable'], 503);
        }
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $featureFlags = new FeatureFlagService();
        if ($userId < 1 && $record['access_level'] === 'public' && !$featureFlags->isEnabled($this->pdo, 'guest_tool_access')) {
            return (new Response())->json(['error' => 'Guest tool access is currently disabled'], 401);
        }
        if ($record['access_level'] === 'premium' && !$featureFlags->isEnabled($this->pdo, 'premium_tools_enabled')) {
            return (new Response())->json(['error' => 'Premium tools are currently unavailable'], 503);
        }
        if ($record['access_level'] === 'login' && $userId < 1) {
            return (new Response())->json(['error' => 'Authentication required'], 401);
        }
        if ($record['access_level'] === 'premium') {
            if ($userId < 1) {
                return (new Response())->json(['error' => 'Authentication required for premium tools'], 401);
            }
            try {
                if (!(new EntitlementService($this->pdo))->hasActive($userId, 'tools.premium')) {
                    return (new Response())->json(['error' => 'An active premium entitlement is required'], 403);
                }
            } catch (Throwable) {
                return (new Response())->json(['error' => 'Premium entitlement service is temporarily unavailable'], 503);
            }
        }
        if ((int) $record['captcha_enabled'] === 1) {
            $appHost = (string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: '');
            $siteKey = trim((string) (getenv('TURNSTILE_SITE_KEY') ?: ''));
            $verifier = new TurnstileVerifier((string) (getenv('TURNSTILE_SECRET_KEY') ?: ''), $appHost !== '' ? $appHost : null);
            if ($siteKey === '' || $appHost === '' || !$verifier->isConfigured()) {
                return (new Response())->json(['error' => 'CAPTCHA verification is not configured'], 503);
            }
            $captchaToken = (string) $request->input('cf-turnstile-response', $request->input('captcha_token', ''));
            if (!$verifier->verify($captchaToken, (string) ($_SERVER['REMOTE_ADDR'] ?? ''))) {
                return (new Response())->json(['error' => 'CAPTCHA verification failed; please try again'], 422);
            }
        }

        $dailyLimit = max(0, (int) ($record['daily_limit'] ?? 0));
        $guestUsageHash = null;
        if ($dailyLimit > 0) {
            $appKey = (string) (getenv('APP_KEY') ?: '');
            $remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
            if ($appKey === '' || ($userId < 1 && $remoteAddress === '')) {
                return (new Response())->status(503)->json(['error' => 'Daily usage limits are temporarily unavailable.']);
            }
            $guestUsageHash = $remoteAddress !== ''
                ? substr(hash_hmac('sha256', 'tool-usage:' . $slug . ':' . $remoteAddress, $appKey), 0, 40)
                : null;
            if ($userId > 0) {
                $usageCount = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM tool_usage_logs WHERE tool_id = ? AND user_id = ? AND created_at >= CURDATE()'
                );
                $usageCount->execute([(int) $record['id'], $userId]);
            } else {
                $usageCount = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM tool_usage_logs WHERE tool_id = ? AND user_id IS NULL AND ip_address = ? AND created_at >= CURDATE()'
                );
                $usageCount->execute([(int) $record['id'], $guestUsageHash]);
            }
            if ((int) $usageCount->fetchColumn() >= $dailyLimit) {
                return (new Response())->status(429)->json(['error' => 'You have reached today’s usage limit for this tool. Please try again tomorrow.']);
            }
        }

        $tool = $this->registry()[(string) $record['class_name']] ?? null;
        if (!$tool) {
            return (new Response())->json(['error' => 'Tool implementation is unavailable'], 503);
        }

        $nested = $request->input('input', null);
        $input = is_array($nested) ? $nested : [];
        if ($nested === null) {
            $input = $_POST;
            unset($input['slug'], $input['tool'], $input['_csrf']);
        }

        try {
            $result = $tool->execute($input);
            if ($result->success) {
                $usage = $this->pdo->prepare('UPDATE tools SET uses_count = uses_count + 1 WHERE id = ?');
                $usage->execute([(int) $record['id']]);
                $log = $this->pdo->prepare(
                    'INSERT INTO tool_usage_logs (user_id, tool_id, ip_address) VALUES (?, ?, ?)'
                );
                $appKey = (string) (getenv('APP_KEY') ?: '');
                $remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
                $privacyHash = $appKey !== '' && $remoteAddress !== ''
                    ? substr(hash_hmac('sha256', 'tool-usage:' . $slug . ':' . $remoteAddress, $appKey), 0, 40)
                    : null;
                $log->execute([
                    $userId > 0 ? $userId : null,
                    (int) $record['id'],
                    $privacyHash,
                ]);
            }
            return (new Response())->json($result->toArray(), $result->success ? 200 : 422);
        } catch (Throwable) {
            return (new Response())->json(['error' => 'Tool execution failed'], 500);
        }
    }

    public function favorite(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Authentication required'], 401);
        }
        $slug = trim((string) $request->input('slug', ''));
        $find = $this->pdo->prepare('SELECT id FROM tools WHERE slug = ? AND is_active = 1');
        $find->execute([$slug]);
        $toolId = $find->fetchColumn();
        if (!$toolId) {
            return (new Response())->json(['error' => 'Tool not found'], 404);
        }
        $save = $this->pdo->prepare(
            'INSERT INTO user_favorite_tools (user_id, tool_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP'
        );
        $save->execute([$userId, (int) $toolId]);
        return (new Response())->json(['status' => 'saved']);
    }

    public function stats(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Authentication required'], 401);
        }
        $stmt = $this->pdo->prepare(
            'SELECT t.slug, t.name, COUNT(l.id) AS uses
             FROM tools t LEFT JOIN tool_usage_logs l ON l.tool_id = t.id AND l.user_id = ?
             GROUP BY t.id, t.slug, t.name ORDER BY uses DESC, t.name ASC'
        );
        $stmt->execute([$userId]);
        return (new Response())->json(['usage' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
}
