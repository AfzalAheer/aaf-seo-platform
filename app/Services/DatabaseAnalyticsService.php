<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use PDO;
use Throwable;

/**
 * Database-backed first-party analytics. Visitor IPs are encrypted at rest and
 * revealed only through the separately permissioned visitor-insights screen.
 */
final class DatabaseAnalyticsService
{
    public function __construct(private readonly PDO $pdo, private readonly string $appKey, private readonly ?Closure $clock = null)
    {
    }

    public function record(string $path, array $context = []): bool
    {
        if (($context['method'] ?? 'GET') !== 'GET' || $this->appKey === '' || empty($context['session_id'])) return false;
        if (!empty($context['authenticated_user'])) return false;
        if ($this->isExcludedPath($path)) return false;

        $path = '/' . ltrim((string) (parse_url($path, PHP_URL_PATH) ?: '/'), '/');
        $path = substr($path, 0, 300);
        $visitorHash = hash_hmac('sha256', (string) $context['session_id'] . '|' . gmdate('Y-m-d'), $this->appKey);
        $ua = strtolower((string) ($context['user_agent'] ?? ''));
        $device = preg_match('/tablet|ipad/', $ua) ? 'tablet' : (preg_match('/mobile|android|iphone/', $ua) ? 'mobile' : 'desktop');
        $country = null;
        if (($context['trusted_cloudflare_country'] ?? false) === true) {
            $candidate = strtoupper((string) ($context['country_code'] ?? ''));
            if (preg_match('/^[A-Z]{2}$/', $candidate) === 1 && !in_array($candidate, ['XX', 'T1'], true)) $country = $candidate;
        }
        $tool = preg_match('~^/tools/([a-z0-9-]+)$~', $path, $matches) === 1 ? $matches[1] : null;
        $ip = filter_var((string) ($context['ip_address'] ?? ''), FILTER_VALIDATE_IP) ?: null;
        $ipEncrypted = $ip !== null && $this->appKey !== '' ? $this->encryptIp($ip) : null;
        $browser = substr((string) ($context['browser_name'] ?? 'Unknown'), 0, 80);
        $platform = substr((string) ($context['platform_name'] ?? 'Unknown'), 0, 80);
        $referrerHost = null;
        $referrer = trim((string) ($context['referrer'] ?? ''));
        if ($referrer !== '') {
            $host = parse_url($referrer, PHP_URL_HOST);
            if (is_string($host) && preg_match('/^[a-z0-9.-]{1,253}$/i', $host)) $referrerHost = strtolower($host);
        }
        try {
            $stmt = $this->pdo->prepare('INSERT INTO analytics_events (created_at, path, tool_slug, country_code, device_type, visitor_hash, referrer_host, ip_encrypted, browser_name, platform_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([gmdate('Y-m-d H:i:s'), $path, $tool, $country, $device, $visitorHash, $referrerHost, $ipEncrypted, $browser, $platform]);
            return true;
        } catch (Throwable) {
            // The tracking facade may use its bounded fallback store when this write fails.
            return false;
        }
    }

    private function encryptIp(string $ip): string
    {
        $key = hash_hmac('sha256', 'AAF analytics visitor IP v1', $this->appKey, true);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($ip, $nonce, $key));
    }

    public function decryptIp(?string $payload): string
    {
        if ($payload === null || $payload === '' || $this->appKey === '') return 'Unavailable';
        $raw = base64_decode($payload, true);
        if (!is_string($raw) || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return 'Unavailable';
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $key = hash_hmac('sha256', 'AAF analytics visitor IP v1', $this->appKey, true);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
        return is_string($plain) && filter_var($plain, FILTER_VALIDATE_IP) ? $plain : 'Unavailable';
    }

    public function heartbeat(string $path, array $context = []): bool
    {
        if ($this->appKey === '' || empty($context['session_id']) || !empty($context['authenticated_user'])) return false;
        if ($this->isExcludedPath($path)) return false;
        $path = '/' . ltrim((string) (parse_url($path, PHP_URL_PATH) ?: '/'), '/');
        $path = substr($path, 0, 300);
        $visitorHash = hash_hmac('sha256', (string) $context['session_id'] . '|' . gmdate('Y-m-d'), $this->appKey);
        $ua = (string) ($context['user_agent'] ?? '');
        $device = preg_match('/tablet|ipad/i', $ua) ? 'tablet' : (preg_match('/mobile|android|iphone/i', $ua) ? 'mobile' : 'desktop');
        $country = null;
        if (($context['trusted_cloudflare_country'] ?? false) === true) {
            $candidate = strtoupper((string) ($context['country_code'] ?? ''));
            if (preg_match('/^[A-Z]{2}$/', $candidate) === 1 && !in_array($candidate, ['XX', 'T1'], true)) $country = $candidate;
        }
        $ip = filter_var((string) ($context['ip_address'] ?? ''), FILTER_VALIDATE_IP) ?: null;
        $ipEncrypted = $ip !== null ? $this->encryptIp($ip) : null;
        $browser = substr((string) ($context['browser_name'] ?? 'Unknown'), 0, 80);
        $platform = substr((string) ($context['platform_name'] ?? 'Unknown'), 0, 80);
        $now = gmdate('Y-m-d H:i:s', $this->now());
        try {
            $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $sql = 'INSERT INTO analytics_live_sessions (visitor_hash, last_seen, current_path, country_code, device_type, browser_name, platform_name, ip_encrypted)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
            if ($driver === 'mysql') {
                $sql .= ' ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), current_path = VALUES(current_path), country_code = VALUES(country_code), device_type = VALUES(device_type), browser_name = VALUES(browser_name), platform_name = VALUES(platform_name), ip_encrypted = VALUES(ip_encrypted)';
            } else {
                $sql .= ' ON CONFLICT(visitor_hash) DO UPDATE SET last_seen = excluded.last_seen, current_path = excluded.current_path, country_code = excluded.country_code, device_type = excluded.device_type, browser_name = excluded.browser_name, platform_name = excluded.platform_name, ip_encrypted = excluded.ip_encrypted';
            }
            $statement = $this->pdo->prepare($sql);
            $statement->execute([$visitorHash, $now, $path, $country, $device, $browser, $platform, $ipEncrypted]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function summary(int $liveWindowSeconds = 90): array
    {
        $liveWindowSeconds = max(60, min(900, $liveWindowSeconds));
        $now = $this->now();
        $todayStart = gmdate('Y-m-d 00:00:00', $now);
        $liveSince = gmdate('Y-m-d H:i:s', $now - $liveWindowSeconds);
        $views = $this->scalar("SELECT COUNT(*) FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%'", [$todayStart]);
        $visitors = $this->scalar("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%'", [$todayStart]);
        try {
            $online = $this->scalar('SELECT COUNT(DISTINCT visitor_hash) FROM analytics_live_sessions WHERE last_seen >= ?', [$liveSince]);
        } catch (Throwable) {
            $online = $this->scalar("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%'", [$liveSince]);
        }
        $topPages = $this->grouped("SELECT path AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' GROUP BY path ORDER BY total DESC LIMIT 8", [$todayStart]);
        $topTools = $this->grouped("SELECT tool_slug AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' AND tool_slug IS NOT NULL GROUP BY tool_slug ORDER BY total DESC LIMIT 8", [$todayStart]);
        $countries = $this->grouped("SELECT country_code AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' AND country_code IS NOT NULL GROUP BY country_code ORDER BY total DESC LIMIT 8", [$todayStart]);
        $devices = $this->grouped("SELECT device_type AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' GROUP BY device_type", [$todayStart]);
        $referrers = $this->grouped("SELECT referrer_host AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' AND referrer_host IS NOT NULL GROUP BY referrer_host ORDER BY total DESC LIMIT 8", [$todayStart]);
        try {
            $recent = $this->rows("SELECT e.path, e.tool_slug, e.country_code, e.device_type, e.referrer_host, e.created_at, e.visitor_hash, c.name AS category_name FROM analytics_events e LEFT JOIN tools t ON t.slug = e.tool_slug LEFT JOIN tool_categories c ON c.id = t.category_id WHERE e.path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND e.path NOT LIKE '/uploads/%' ORDER BY e.id DESC LIMIT 12");
        } catch (\Throwable) {
            // Analytics can be exercised independently in isolated tests or partial installs.
            $recent = $this->rows("SELECT path, tool_slug, country_code, device_type, referrer_host, created_at, visitor_hash, '' AS category_name FROM analytics_events WHERE path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%' ORDER BY id DESC LIMIT 12");
        }
        $dailyTrend = $this->dailyTrend();
        $deviceMap = ['desktop' => 0, 'mobile' => 0, 'tablet' => 0];
        foreach ($devices as $row) if (isset($deviceMap[$row['label']])) $deviceMap[$row['label']] = (int) $row['total'];
        return [
            'online' => $online,
            'pageviews_today' => $views,
            'unique_visitors_today' => $visitors,
            'daily_trend' => $dailyTrend,
            'top_pages' => $this->toMap($topPages),
            'top_tools' => $this->toMap($topTools),
            'countries' => $this->toMap($countries),
            'devices' => $deviceMap,
            'referrers' => $this->toMap($referrers),
            'recent' => array_map(static function (array $row): array {
                return [
                    'path' => (string) $row['path'],
                    'tool_slug' => (string) ($row['tool_slug'] ?? ''),
                    'country_code' => (string) ($row['country_code'] ?? '—'),
                    'device_type' => (string) ($row['device_type'] ?? 'unknown'),
                    'referrer_host' => (string) ($row['referrer_host'] ?? 'Direct / unknown'),
                    'category_name' => (string) ($row['category_name'] ?? ''),
                    'visitor_id' => substr((string) ($row['visitor_hash'] ?? ''), 0, 10),
                    'created_at' => (string) $row['created_at'],
                ];
            }, $recent),
            'retention_days' => 30,
            'live_window_seconds' => $liveWindowSeconds,
        ];
    }

    /**
     * Return a complete seven-day UTC trend without retaining visitor identifiers
     * beyond the existing analytics retention window.
     *
     * @return array<int,array{date:string,pageviews:int,unique_visitors:int}>
     */
    private function now(): int
    {
        return $this->clock !== null ? (int) ($this->clock)() : time();
    }

    private function dailyTrend(): array
    {
        $now = $this->now();
        $trend = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = gmdate('Y-m-d', $now - ($offset * 86400));
            $trend[$day] = ['pageviews' => 0, 'unique_visitors' => 0, 'tool_usage' => 0];
        }

        $start = array_key_first($trend);
        if (!is_string($start)) {
            return [];
        }
        $statement = $this->pdo->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS pageviews, COUNT(DISTINCT visitor_hash) AS unique_visitors, SUM(CASE WHEN tool_slug IS NOT NULL AND tool_slug <> '' THEN 1 ELSE 0 END) AS tool_usage
             FROM analytics_events
             WHERE created_at >= ? AND path NOT IN ('/dashboard', '/login', '/register', '/email/verify') AND path NOT LIKE '/uploads/%'
             GROUP BY DATE(created_at)"
        );
        $statement->execute([$start . ' 00:00:00']);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $day = (string) ($row['day'] ?? '');
            if (!array_key_exists($day, $trend)) {
                continue;
            }
            $trend[$day] = [
                'pageviews' => (int) ($row['pageviews'] ?? 0),
                'unique_visitors' => (int) ($row['unique_visitors'] ?? 0),
                'tool_usage' => (int) ($row['tool_usage'] ?? 0),
            ];
        }

        $result = [];
        foreach ($trend as $day => $counts) {
            $result[] = ['date' => $day] + $counts;
        }
        return $result;
    }

    public function prune(int $retentionDays = 30): int
    {
        $days = max(7, min(90, $retentionDays));
        $stmt = $this->pdo->prepare('DELETE FROM analytics_events WHERE created_at < ?');
        $stmt->execute([gmdate('Y-m-d H:i:s', time() - $days * 86400)]);
        $deleted = $stmt->rowCount();
        try {
            $live = $this->pdo->prepare('DELETE FROM analytics_live_sessions WHERE last_seen < ?');
            $live->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
        } catch (Throwable) {
        }
        return $deleted;
    }

    private function scalar(string $sql, array $params): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function grouped(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function rows(string $sql): array
    {
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function toMap(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) $result[(string) $row['label']] = (int) $row['total'];
        return $result;
    }

    private function isExcludedPath(string $path): bool
    {
        return in_array($path, ['/health', '/favicon.ico', '/dashboard', '/login', '/register', '/email/verify'], true)
            || str_starts_with($path, '/admin') || str_starts_with($path, '/api/')
            || str_starts_with($path, '/auth/') || str_starts_with($path, '/assets/')
            || str_starts_with($path, '/themes/') || str_starts_with($path, '/uploads/')
            || str_starts_with($path, '/analytics/');
    }
}
