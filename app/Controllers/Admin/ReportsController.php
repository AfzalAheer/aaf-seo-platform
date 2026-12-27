<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AnalyticsReportService;
use InvalidArgumentException;

final class ReportsController extends AdminControllerBase
{
    private function range(Request $request): array
    {
        $to = trim((string) $request->query('to', gmdate('Y-m-d')));
        $from = trim((string) $request->query('from', gmdate('Y-m-d', time() - (6 * 86400))));
        return [$from, $to];
    }

    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        try {
            $report = (new AnalyticsReportService($this->pdo))->summary($from, $to);
        } catch (InvalidArgumentException $exception) {
            return (new Response())->status(422)->body($exception->getMessage());
        }
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/reports.php';
        return $this->html('Analytics Reports', 'reports', (string) ob_get_clean());
    }

    public function export(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        try {
            $rows = (new AnalyticsReportService($this->pdo))->exportRows($from, $to);
        } catch (InvalidArgumentException $exception) {
            return (new Response())->status(422)->body($exception->getMessage());
        }
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) return (new Response())->status(503)->body('Unable to prepare report export.');
        fputcsv($stream, ['created_at_utc', 'path', 'tool_slug', 'country_code', 'device_type', 'referrer_host'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, [
                AnalyticsReportService::csvCell($row['created_at'] ?? ''),
                AnalyticsReportService::csvCell($row['path'] ?? ''),
                AnalyticsReportService::csvCell($row['tool_slug'] ?? ''),
                AnalyticsReportService::csvCell($row['country_code'] ?? ''),
                AnalyticsReportService::csvCell($row['device_type'] ?? ''),
                AnalyticsReportService::csvCell($row['referrer_host'] ?? ''),
            ], ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return (new Response())
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="analytics-' . $from . '-to-' . $to . '.csv"')
            ->header('Cache-Control', 'no-store')
            ->body(is_string($csv) ? $csv : '');
    }
}
