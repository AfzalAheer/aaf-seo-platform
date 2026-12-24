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
$service = new App\Services\DatabaseAnalyticsService($connection->getPdo(), (string) (getenv('APP_KEY') ?: ''));
$deleted = $service->prune(30);
echo 'Pruned ' . $deleted . ' analytics events.' . PHP_EOL;
