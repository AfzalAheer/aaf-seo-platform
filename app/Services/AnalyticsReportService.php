<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

final class AnalyticsReportService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{from:string,to:string,views:int,unique_visitors:int,top_pages:array,top_tools:array,countries:array,devices:array,referrers:array} */
    public function summary(string $from, string $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        return [
            'from' => $from,
            'to' => $to,
            'views' => $this->scalar('SELECT COUNT(*) FROM analytics_events WHERE created_at >= ? AND created_at < ?', [$start, $end]),
            'unique_visitors' => $this->scalar('SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE created_at >= ? AND created_at < ?', [$start, $end]),
            'top_pages' => $this->grouped('SELECT path AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND created_at < ? GROUP BY path ORDER BY total DESC LIMIT 20', [$start, $end]),
            'top_tools' => $this->grouped('SELECT tool_slug AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND created_at < ? AND tool_slug IS NOT NULL GROUP BY tool_slug ORDER BY total DESC LIMIT 20', [$start, $end]),
            'countries' => $this->grouped('SELECT country_code AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND created_at < ? AND country_code IS NOT NULL GROUP BY country_code ORDER BY total DESC LIMIT 20', [$start, $end]),
            'devices' => $this->grouped('SELECT device_type AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND created_at < ? GROUP BY device_type ORDER BY total DESC', [$start, $end]),
            'referrers' => $this->grouped('SELECT referrer_host AS label, COUNT(*) AS total FROM analytics_events WHERE created_at >= ? AND created_at < ? AND referrer_host IS NOT NULL GROUP BY referrer_host ORDER BY total DESC LIMIT 20', [$start, $end]),
        ];
    }

    /** @return list<array<string,mixed>> */
    public function exportRows(string $from, string $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $statement = $this->pdo->prepare(
            'SELECT created_at, path, tool_slug, country_code, device_type, referrer_host
             FROM analytics_events WHERE created_at >= ? AND created_at < ?
             ORDER BY id DESC LIMIT 10000'
        );
        $statement->execute([$start, $end]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function csvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $cell) === 1) return "'" . $cell;
        return $cell;
    }

    /** @return array{0:string,1:string} */
    private function bounds(string $from, string $to): array
    {
        $timezone = new DateTimeZone('UTC');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $from, $timezone);
        $finish = DateTimeImmutable::createFromFormat('!Y-m-d', $to, $timezone);
        if (!$start || !$finish || $start->format('Y-m-d') !== $from || $finish->format('Y-m-d') !== $to) {
            throw new InvalidArgumentException('Report dates must use YYYY-MM-DD.');
        }
        $days = (int) $start->diff($finish)->format('%r%a');
        if ($days < 0 || $days > 89) {
            throw new InvalidArgumentException('Report range must be between one and 90 days.');
        }
        return [$start->format('Y-m-d 00:00:00'), $finish->modify('+1 day')->format('Y-m-d 00:00:00')];
    }

    private function scalar(string $sql, array $params): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    private function grouped(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return array_map(static fn(array $row): array => [
            'label' => (string) ($row['label'] ?? 'Unknown'),
            'total' => (int) ($row['total'] ?? 0),
        ], $statement->fetchAll(PDO::FETCH_ASSOC));
    }
}
