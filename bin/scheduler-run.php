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

$storage = $basePath . '/storage';
$lockDirectory = $storage . '/scheduler';
if (is_link($storage) || is_link($lockDirectory)) {
    fwrite(STDERR, "Scheduler lock path is not safe.\n");
    exit(1);
}
if (!is_dir($lockDirectory) && !@mkdir($lockDirectory, 0700, true) && !is_dir($lockDirectory)) {
    fwrite(STDERR, "Unable to prepare scheduler lock directory.\n");
    exit(1);
}
$lockPath = $lockDirectory . '/runner.lock';
if (is_link($lockPath)) {
    fwrite(STDERR, "Scheduler lock file is not safe.\n");
    exit(1);
}
$lock = @fopen($lockPath, 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    if (is_resource($lock)) fclose($lock);
    echo "Scheduler already running.\n";
    exit(0);
}

try {
    $boot = bootAAF($basePath);
    $connection = $boot['container']->get(\AAF\Database\Connection::class);
    $ran = (new \App\Services\ScheduledTaskRunner())->runDue($connection->getPdo(), $basePath);
    echo json_encode(['status' => 'success', 'ran' => $ran], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (\Throwable $exception) {
    error_log('[AAF scheduler runner] ' . $exception->getMessage());
    fwrite(STDERR, "Scheduled tasks failed. Check application logs.\n");
    exit(1);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
