#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$basePath = dirname(__DIR__);
require $basePath . '/vendor/autoload.php';
require $basePath . '/bootstrap/app.php';

try {
    $boot = bootAAF($basePath);
    $connection = $boot['container']->get(\AAF\Database\Connection::class);
    $result = (new \App\Services\SchedulerHeartbeatService())->record($connection->getPdo(), $basePath);
    echo json_encode(['status' => 'success'] + $result, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (\Throwable $exception) {
    error_log('[AAF scheduler heartbeat] ' . $exception->getMessage());
    fwrite(STDERR, "Scheduler heartbeat failed. Check application logs.\n");
    exit(1);
}
