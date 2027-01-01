#!/usr/bin/env php
<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\DatabaseAnalyticsService;
use AAF\Helpers\AfzalAheerTrackHelper;

require_once dirname(__DIR__) . '/core/helpers/afzalaheer_track_helper.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("CREATE TABLE analytics_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    path TEXT NOT NULL,
    tool_slug TEXT NULL,
    country_code TEXT NULL,
    device_type TEXT NOT NULL,
    visitor_hash TEXT NOT NULL,
    referrer_host TEXT NULL
)");

$now = strtotime('2027-01-01 12:00:00 UTC');
$insert = $pdo->prepare(
    'INSERT INTO analytics_events (created_at, path, tool_slug, country_code, device_type, visitor_hash, referrer_host)
     VALUES (?, ?, NULL, NULL, ?, ?, NULL)'
);
$fixtures = [
    ['2027-01-01 11:59:00', '/tools/meta-tag-generator', 'mobile', 'visitor-a'],
    ['2027-01-01 11:58:00', '/tools/robots-txt-generator', 'desktop', 'visitor-a'],
    ['2027-01-01 11:55:00', '/', 'desktop', 'visitor-b'],
    ['2027-01-01 11:54:59', '/tools/json-ld-generator', 'desktop', 'visitor-c'],
    ['2027-01-01 11:59:30', '/dashboard', 'desktop', 'admin-session'],
    ['2027-01-01 11:59:45', '/uploads/private.webp', 'desktop', 'upload-session'],
];
foreach ($fixtures as [$createdAt, $path, $device, $visitorHash]) {
    $insert->execute([$createdAt, $path, $device, $visitorHash]);
}

$service = new DatabaseAnalyticsService($pdo, 'test-app-key', static fn (): int => $now);
$summary = $service->summary();

$checks = [
    'Online count is distinct active visitors, not pageview count' => ($summary['online'] ?? null) === 2,
    'The five-minute window includes an event exactly at its cutoff' => ($summary['online'] ?? null) === 2,
    'Events older than five minutes are not online' => (new DatabaseAnalyticsService($pdo, 'test-app-key', static fn (): int => $now))->summary(299)['online'] === 1,
    'Online count remains distinct across duplicate pageviews' => ($summary['online'] ?? null) === 2,
    'Today pageviews exclude dashboard and upload paths' => ($summary['pageviews_today'] ?? null) === 4,
    'Today unique visitors are counted distinctly across all eligible events' => ($summary['unique_visitors_today'] ?? null) === 3,
    'The live window is reported as five minutes' => ($summary['live_window_seconds'] ?? null) === 300,
    'Live window input is clamped to the supported 60–900 second range' =>
        (new DatabaseAnalyticsService($pdo, 'test-app-key', static fn (): int => $now))->summary(1)['live_window_seconds'] === 60
        && (new DatabaseAnalyticsService($pdo, 'test-app-key', static fn (): int => $now))->summary(99999)['live_window_seconds'] === 900,
];

$helperPdo = new PDO('sqlite::memory:');
$helperPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$helperPdo->exec("CREATE TABLE analytics_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    path TEXT NOT NULL,
    tool_slug TEXT NULL,
    country_code TEXT NULL,
    device_type TEXT NOT NULL,
    visitor_hash TEXT NOT NULL,
    referrer_host TEXT NULL
)");
$freshTime = gmdate('Y-m-d H:i:s');
$helperInsert = $helperPdo->prepare('INSERT INTO analytics_events (created_at, path, tool_slug, country_code, device_type, visitor_hash, referrer_host) VALUES (?, ?, NULL, NULL, ?, ?, NULL)');
$helperInsert->execute([$freshTime, '/tools/helper-check-a', 'desktop', 'helper-visitor-a']);
$helperInsert->execute([$freshTime, '/tools/helper-check-b', 'desktop', 'helper-visitor-a']);
$helperInsert->execute([$freshTime, '/tools/helper-check-c', 'mobile', 'helper-visitor-b']);
$helperInsert->execute([$freshTime, '/dashboard', 'desktop', 'helper-admin']);
$helperSummary = AfzalAheerTrackHelper::summary($helperPdo, 'test-app-key', sys_get_temp_dir() . '/aaf-dashboard-online-fallback-' . bin2hex(random_bytes(6)) . '.json');
$checks['Tracking helper returns the distinct online visitor count'] = ($helperSummary['online'] ?? null) === 2;

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) {
        $failed[] = $name;
    }
}

echo sprintf("%d/%d online-user checks passed.%s", count($checks) - count($failed), count($checks), PHP_EOL);
exit($failed === [] ? 0 : 1);
