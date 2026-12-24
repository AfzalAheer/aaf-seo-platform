#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
(new AAF\Support\EnvLoader())->load($root . '/.env');
$config = require $root . '/config/license.php';
$statePath = $root . '/storage/license-entitlement.json';
$state = is_file($statePath) ? json_decode((string) file_get_contents($statePath), true) : null;
$token = is_array($state) ? (string) ($state['token'] ?? '') : (string) (getenv('APP_LICENSE_TOKEN') ?: '');
$signature = is_array($state) ? (string) ($state['signature'] ?? '') : (string) (getenv('APP_LICENSE_SIGNATURE') ?: '');
$installation = (string) (getenv('APP_INSTALLATION_ID') ?: '');
$domain = strtolower((string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_HOST) ?: ''));
$client = new App\Services\LicenseClient((string) ($config['verification_url'] ?? ''), (string) ($config['public_key'] ?? ''));
$result = $client->refreshEntitlement($token, $signature, $installation, $domain);
if (!is_dir(dirname($statePath)) && !mkdir(dirname($statePath), 0700, true) && !is_dir(dirname($statePath))) {
    throw new RuntimeException('Cannot create private storage directory.');
}
$temp = $statePath . '.tmp-' . bin2hex(random_bytes(5));
if (file_put_contents($temp, json_encode($result, JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new RuntimeException('Cannot write refreshed license.');
chmod($temp, 0600);
if (!rename($temp, $statePath)) { @unlink($temp); throw new RuntimeException('Cannot atomically save refreshed license.'); }
echo 'License entitlement refreshed.' . PHP_EOL;
