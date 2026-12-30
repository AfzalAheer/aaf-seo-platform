<?php

declare(strict_types=1);

namespace App\Services;

use Closure;

/**
 * Privacy-conscious first-party analytics.
 *
 * Stores aggregate-friendly page events without raw IP addresses, raw user agents,
 * query strings, or browser fingerprints. Country attribution is only accepted
 * when the operator explicitly enables a trusted Cloudflare proxy header.
 */
final class AnalyticsService
{
    public function __construct(private readonly string $file, private readonly ?Closure $clock = null)
    {
    }

    public function record(string $path, array $context = []): void
    {
        if (($context['method'] ?? 'GET') !== 'GET' || !empty($context['authenticated_user'])) {
            return;
        }

        $path = (string) (parse_url($path, PHP_URL_PATH) ?: '/');
        $path = '/' . ltrim(substr($path, 0, 300), '/');
        if ($this->isExcludedPath($path)) {
            return;
        }

        $sessionId = (string) ($context['session_id'] ?? '');
        if ($sessionId === '') {
            return;
        }

        $appKey = (string) ($context['app_key'] ?? '');
        if ($appKey === '') {
            return;
        }

        $now = $this->now();
        $visitorHash = hash_hmac('sha256', $sessionId . '|' . gmdate('Y-m-d', $now), $appKey);
        $country = null;
        if (($context['trusted_cloudflare_country'] ?? false) === true) {
            $candidate = strtoupper((string) ($context['country_code'] ?? ''));
            if (preg_match('/^[A-Z]{2}$/', $candidate) === 1 && $candidate !== 'XX' && $candidate !== 'T1') {
                $country = $candidate;
            }
        }

        $ua = strtolower((string) ($context['user_agent'] ?? ''));
        $device = preg_match('/tablet|ipad/', $ua) ? 'tablet'
            : (preg_match('/mobile|android|iphone/', $ua) ? 'mobile' : 'desktop');
        $tool = null;
        if (preg_match('~^/tools/([a-z0-9-]+)$~', $path, $matches) === 1 && $matches[1] !== '') {
            $tool = $matches[1];
        }
        $referrerHost = null;
        $referrer = trim((string) ($context['referrer'] ?? ''));
        if ($referrer !== '') {
            $host = parse_url($referrer, PHP_URL_HOST);
            if (is_string($host) && preg_match('/^[a-z0-9.-]{1,253}$/i', $host) === 1) {
                $referrerHost = strtolower($host);
            }
        }

        $directory = dirname($this->file);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return;
        }

        $handle = @fopen($this->file, 'c+');
        if ($handle === false) {
            return;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return;
            }
            $contents = stream_get_contents($handle);
            $rows = is_string($contents) && $contents !== '' ? json_decode($contents, true) : [];
            if (!is_array($rows)) {
                $rows = [];
            }
            $cutoff = $this->now() - (30 * 86400);
            $rows = array_values(array_filter($rows, static function ($row) use ($cutoff): bool {
                $timestamp = is_array($row) ? strtotime((string) ($row['created_at'] ?? '')) : false;
                return $timestamp !== false && $timestamp >= $cutoff
                && !in_array((string) ($row['path'] ?? '/'), ['/health', '/favicon.ico', '/dashboard', '/login', '/register', '/email/verify'], true)
                && !str_starts_with((string) ($row['path'] ?? '/'), '/uploads/');
            }));
            $rows[] = [
                'created_at' => gmdate(DATE_ATOM, $now),
                'path' => substr($path, 0, 300),
                'tool_slug' => $tool,
                'country_code' => $country,
                'device_type' => $device,
                'visitor_hash' => $visitorHash,
                'referrer_host' => $referrerHost,
            ];
            if (count($rows) > 100000) {
                $rows = array_slice($rows, -100000);
            }
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            fflush($handle);
            flock($handle, LOCK_UN);
        } catch (\Throwable) {
            // Analytics must never interrupt the visitor's page request.
        } finally {
            fclose($handle);
        }
    }

    public function rows(): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        $handle = @fopen($this->file, 'c+');
        if ($handle === false) {
            return [];
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return [];
            }
            $contents = stream_get_contents($handle);
            $decoded = is_string($contents) && $contents !== '' ? json_decode($contents, true) : [];
            $rows = is_array($decoded) ? $decoded : [];
            $cutoff = $this->now() - (30 * 86400);
            $retained = array_values(array_filter($rows, static function ($row) use ($cutoff): bool {
                if (!is_array($row)) {
                    return false;
                }
                $timestamp = strtotime((string) ($row['created_at'] ?? ''));
                $path = (string) ($row['path'] ?? '/');
                return $timestamp !== false && $timestamp >= $cutoff
                    && !in_array($path, ['/health', '/favicon.ico', '/dashboard', '/login', '/register', '/email/verify'], true)
                    && !str_starts_with($path, '/uploads/');
            }));

            if (!is_array($decoded) || count($retained) !== count($rows)) {
                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, json_encode($retained, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
                fflush($handle);
            }
            flock($handle, LOCK_UN);
            return $retained;
        } catch (\Throwable) {
            return [];
        } finally {
            fclose($handle);
        }
    }

    private function now(): int
    {
        return $this->clock !== null ? (int) ($this->clock)() : time();
    }

    public function summary(int $liveWindowSeconds = 300): array
    {
        $liveWindowSeconds = max(60, min(900, $liveWindowSeconds));
        $rows = $this->rows();
        $now = $this->now();
        $today = gmdate('Y-m-d', $now);
        $viewsToday = 0;
        $visitorsToday = [];
        $liveVisitors = [];
        $topPages = [];
        $countries = [];
        $topTools = [];
        $referrers = [];
        $devices = ['desktop' => 0, 'mobile' => 0, 'tablet' => 0];
        $recent = [];
        $trend = [];
        $trendVisitors = [];
        $trendTools = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = gmdate('Y-m-d', $now - ($offset * 86400));
            $trend[$day] = 0;
            $trendVisitors[$day] = [];
            $trendTools[$day] = 0;
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $created = strtotime((string) ($row['created_at'] ?? ''));
            if ($created === false) {
                continue;
            }
            $path = (string) ($row['path'] ?? '/');
            $hash = (string) ($row['visitor_hash'] ?? '');
            $day = gmdate('Y-m-d', $created);
            if (array_key_exists($day, $trend)) {
                $trend[$day]++;
                if ((string) ($row['tool_slug'] ?? '') !== '') {
                    $trendTools[$day]++;
                }
                if ($hash !== '') {
                    $trendVisitors[$day][$hash] = true;
                }
            }
            if ($created >= $now - $liveWindowSeconds && $hash !== '') {
                $liveVisitors[$hash] = true;
            }
            if (gmdate('Y-m-d', $created) !== $today) {
                continue;
            }
            $viewsToday++;
            if ($hash !== '') {
                $visitorsToday[$hash] = true;
            }
            $topPages[$path] = ($topPages[$path] ?? 0) + 1;
            $tool = (string) ($row['tool_slug'] ?? '');
            if ($tool !== '') {
                $topTools[$tool] = ($topTools[$tool] ?? 0) + 1;
            }
            $referrerHost = (string) ($row['referrer_host'] ?? '');
            if ($referrerHost !== '') {
                $referrers[$referrerHost] = ($referrers[$referrerHost] ?? 0) + 1;
            }
            $country = (string) ($row['country_code'] ?? '');
            if ($country !== '') {
                $countries[$country] = ($countries[$country] ?? 0) + 1;
            }
            $device = (string) ($row['device_type'] ?? '');
            if (isset($devices[$device])) {
                $devices[$device]++;
            }
            $recent[] = [
                'path' => $path,
                'created_at' => (string) ($row['created_at'] ?? ''),
                'country_code' => $country !== '' ? $country : '—',
                'device_type' => $device !== '' ? $device : 'unknown',
                'tool_slug' => (string) ($row['tool_slug'] ?? ''),
                'referrer_host' => $referrerHost !== '' ? $referrerHost : 'Direct / unknown',
            ];
        }

        arsort($topPages);
        arsort($countries);
        arsort($topTools);
        arsort($referrers);
        return [
            'online' => count($liveVisitors),
            'pageviews_today' => $viewsToday,
            'unique_visitors_today' => count($visitorsToday),
            'daily_trend' => array_map(
                static fn (string $day, int $views): array => [
                    'date' => $day,
                    'pageviews' => $views,
                    'unique_visitors' => count($trendVisitors[$day] ?? []),
                    'tool_usage' => (int) ($trendTools[$day] ?? 0),
                ],
                array_keys($trend),
                array_values($trend)
            ),
            'top_pages' => array_slice($topPages, 0, 8, true),
            'top_tools' => array_slice($topTools, 0, 8, true),
            'countries' => array_slice($countries, 0, 8, true),
            'devices' => $devices,
            'referrers' => array_slice($referrers, 0, 8, true),
            'recent' => array_slice(array_reverse($recent), 0, 12),
            'retention_days' => 30,
            'live_window_seconds' => $liveWindowSeconds,
        ];
    }

    public function exportJson(): string
    {
        return json_encode($this->rows(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function exportCsv(): string
    {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['created_at', 'path', 'tool_slug', 'country_code', 'device_type']);
        foreach ($this->rows() as $row) {
            fputcsv($output, [
                (string) ($row['created_at'] ?? ''),
                (string) ($row['path'] ?? ''),
                (string) ($row['tool_slug'] ?? ''),
                (string) ($row['country_code'] ?? ''),
                (string) ($row['device_type'] ?? ''),
            ]);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        return (string) $csv;
    }

    private function isExcludedPath(string $path): bool
    {
        return in_array($path, ['/health', '/favicon.ico', '/dashboard', '/login', '/register', '/email/verify'], true)
            || str_starts_with($path, '/admin')
            || str_starts_with($path, '/api/')
            || str_starts_with($path, '/auth/')
            || str_starts_with($path, '/assets/')
            || str_starts_with($path, '/themes/')
            || str_starts_with($path, '/uploads/')
            || str_starts_with($path, '/analytics/');
    }
}
