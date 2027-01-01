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
        $activeSince = gmdate('Y-m-d H:i:s', time() - 300);
        $daySince = gmdate('Y-m-d H:i:s', time() - 86400);
        $eventSince = gmdate('Y-m-d H:i:s', time() - (30 * 86400));
        $active = $this->pdo->prepare('SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE created_at >= ?');
        $active->execute([$activeSince]);
        $daily = $this->pdo->prepare('SELECT COUNT(*) FROM analytics_events WHERE created_at >= ?');
        $daily->execute([$daySince]);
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
        ];
    }
}
