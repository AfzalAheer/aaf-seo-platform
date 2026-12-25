#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
(new AAF\Support\EnvLoader())->load($root . '/.env');
$license = require $root . '/config/license.php';
$app = require $root . '/config/app.php';
$manifestUrl = preg_replace('~/v1/licenses/verify/?$~', '/v1/releases/latest', (string) ($license['verification_url'] ?? ''));
if (!is_string($manifestUrl) || $manifestUrl === (string) ($license['verification_url'] ?? '')) {
    throw new RuntimeException('Vendor release endpoint is not configured.');
}
$client = new App\Services\SignedUpdateClient($manifestUrl, (string) ($license['public_key'] ?? ''), $root . '/storage/updates');
$result = $client->check((string) ($app['version'] ?? '0.0.0'), 'stable');
$hasSignedManifest = isset($result['manifest'], $result['signature']);
$noRelease = !$hasSignedManifest && ($result['available'] ?? true) === false;
$payload = [
    'checked_at' => gmdate(DATE_ATOM),
    'status' => $noRelease ? 'no_release' : 'manifest',
    'verified' => $hasSignedManifest,
    'manifest' => $result['manifest'] ?? null,
    'signature' => $result['signature'] ?? null,
];
$directory = $root . '/storage';
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('Cannot prepare storage.');
$path = $directory . '/update-status.json';
$temp = $path . '.tmp-' . bin2hex(random_bytes(5));
if (file_put_contents($temp, json_encode($payload, JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new RuntimeException('Cannot save update status.');
chmod($temp, 0600);
if (!rename($temp, $path)) { @unlink($temp); throw new RuntimeException('Cannot atomically save update status.'); }
if ($noRelease) {
    echo 'The update service reports no published release.' . PHP_EOL;
} elseif (!empty($result['available'])) {
    echo 'Update ' . (string) ($result['manifest']['version'] ?? 'unknown') . ' available.' . PHP_EOL;
} else {
    echo 'No update available. The latest signed manifest was verified.' . PHP_EOL;
}
