<?php

declare(strict_types=1);

namespace AAF\Helpers;

use App\Services\AnalyticsService;
use App\Services\DatabaseAnalyticsService;
use PDO;
use Throwable;

/**
 * AAF first-party tracking facade.
 *
 * Keeps the front controller and admin dashboard on one tracking entry point.
 * Database storage is preferred; the bounded JSON store is a best-effort fallback.
 * Raw IP addresses, full user agents, query strings and fingerprints are never stored.
 */
final class AfzalAheerTrackHelper
{
    /**
     * Record one eligible public pageview without affecting the visitor response.
     */
    public static function record(
        PDO $pdo,
        string $appKey,
        string $path,
        array $context,
        string $fallbackFile
    ): void {
        $stored = false;

        if ($appKey !== '') {
            try {
                $stored = (new DatabaseAnalyticsService($pdo, $appKey))->record($path, $context);
            } catch (Throwable $exception) {
                error_log('[AAF tracking] Database event write failed: ' . $exception->getMessage());
            }
        }

        if (!$stored) {
            try {
                $fallbackContext = array_replace($context, ['app_key' => $appKey]);
                (new AnalyticsService($fallbackFile))->record($path, $fallbackContext);
            } catch (Throwable $exception) {
                // Analytics is deliberately fail-open; public requests must continue.
                error_log('[AAF tracking] Fallback event write failed: ' . $exception->getMessage());
            }
        }
    }

    /**
     * Return dashboard analytics, preferring indexed database aggregates.
     *
     * @return array<string,mixed>
     */
    public static function summary(PDO $pdo, string $appKey, string $fallbackFile): array
    {
        try {
            return (new DatabaseAnalyticsService($pdo, $appKey))->summary();
        } catch (Throwable $exception) {
            error_log('[AAF tracking] Database summary unavailable: ' . $exception->getMessage());
        }

        try {
            return (new AnalyticsService($fallbackFile))->summary();
        } catch (Throwable $exception) {
            error_log('[AAF tracking] Fallback summary unavailable: ' . $exception->getMessage());
        }

        return [
            'online' => 0,
            'pageviews_today' => 0,
            'unique_visitors_today' => 0,
            'daily_trend' => [],
            'top_pages' => [],
            'top_tools' => [],
            'countries' => [],
            'devices' => ['desktop' => 0, 'mobile' => 0, 'tablet' => 0],
            'referrers' => [],
            'recent' => [],
            'retention_days' => 30,
            'live_window_seconds' => 300,
        ];
    }
}
