#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/bootstrap/app.php';
$boot = bootAAF($root);
$connection = $boot['container']->get(AAF\Database\Connection::class);
$retentionDays = max(1, min(365, (int) (getenv('AAF_AUTH_EVENT_RETENTION_DAYS') ?: 90)));
$deleted = (new App\Services\AdminLoginHistoryService(
    $connection->getPdo(),
    (string) (getenv('APP_KEY') ?: '')
))->pruneOlderThan($retentionDays);

echo 'Pruned ' . $deleted . ' administrator authentication events older than '
    . $retentionDays . ' days.' . PHP_EOL;
