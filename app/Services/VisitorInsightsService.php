<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class VisitorInsightsService
{
    public function __construct(private readonly PDO $pdo, private readonly string $appKey = '')
    {
    }

    /** @return array{active_visitors:int,events_last_24h:int,recent_events:array} */
    public function summary(): array
    {
        $activeSince = gmdate('Y-m-d H:i:s', time() - 90);
        $daySince = gmdate('Y-m-d H:i:s', time() - 86400);
        $eventSince = gmdate('Y-m-d H:i:s', time() - (30 * 86400));
        try {
            $active = $this->pdo->prepare('SELECT COUNT(*) FROM analytics_live_sessions WHERE last_seen >= ?');
            $active->execute([$activeSince]);
        } catch (\\Throwable) {
            $active = $this->pdo->prepare('SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE created_at >= ?');
            $active->execute([gmdate('Y-m-d H:i:s', time() - 300)]);
        }
        $daily = $this->pdo->prepare('SELECT COUNT(*) FROM analytics_events WHERE created_at >= ?');
        $daily->execute([$daySince]);
        $liveSince = gmdate('Y-m-d H:i:s', time() - 90);
        $activeSessions = [];
        try {
            $live = $this->pdo->prepare(
                'SELECT last_seen, current_path, country_code, device_type, browser_name, platform_name, ip_encrypted
                 FROM analytics_live_sessions WHERE last_seen >= ? ORDER BY last_seen DESC LIMIT 100'
            );
            $live->execute([$liveSince]);
            $crypto = new DatabaseAnalyticsService($this->pdo, $this->appKey);
            $activeSessions = $live->fetchAll(PDO::FETCH_ASSOC);
            foreach ($activeSessions as &$session) {
                $session['ip_address'] = $crypto->decryptIp(isset($session['ip_encrypted']) ? (string) $session['ip_encrypted'] : null);
                unset($session['ip_encrypted']);
            }
            unset($session);
        } catch (\Throwable) {
            $activeSessions = [];
        }
        $events = $this->pdo->prepare(
            'SELECT created_at, path, tool_slug, country_code, device_type, referrer_host, ip_encrypted, browser_name, platform_name
             FROM analytics_events WHERE created_at >= ? ORDER BY id DESC LIMIT 100'
        );
        $events->execute([$eventSince]);
        $crypto = new DatabaseAnalyticsService($this->pdo, $this->appKey);
        $rows = $events->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['ip_address'] = $crypto->decryptIp(isset($row['ip_encrypted']) ? (string) $row['ip_encrypted'] : null);
            unset($row['ip_encrypted']);
        }
        unset($row);
        return [
            'active_visitors' => (int) $active->fetchColumn(),
            'events_last_24h' => (int) $daily->fetchColumn(),
            'recent_events' => $rows,
            'active_sessions' => $activeSessions,
        ];
    }
}
