<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$subfolderPrefix = rtrim((string) (getenv('AAF_TEST_SUBFOLDER_PREFIX') ?: ''), '/');
if ($subfolderPrefix !== '' && ($path === $subfolderPrefix || str_starts_with($path, $subfolderPrefix . '/'))) {
    $path = substr($path, strlen($subfolderPrefix));
    $path = $path === '' ? '/' : '/' . ltrim($path, '/');
    $_SERVER['SCRIPT_NAME'] = $subfolderPrefix . '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root . '/public/index.php';
}

if ($path === '/__ci/turnstile' && getenv('AAF_CI_TURNSTILE') === '1') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>AAF CI Turnstile widget check</title><main><h1>Turnstile widget test</h1>'
        . '<div class="cf-turnstile" data-sitekey="1x00000000000000000000AA"></div></main>'
        . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script></html>';
    return true;
}

$publicRoot = realpath($root . DIRECTORY_SEPARATOR . 'public');
$publicCandidate = $publicRoot !== false
    ? realpath($publicRoot . DIRECTORY_SEPARATOR . ltrim($path, '/'))
    : false;
$publicExtensions = [
    'css' => 'text/css; charset=utf-8',
    'js' => 'application/javascript; charset=utf-8',
    'mjs' => 'application/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'txt' => 'text/plain; charset=utf-8',
    'xml' => 'application/xml; charset=utf-8',
];

if ($publicCandidate !== false && $publicRoot !== false
    && is_file($publicCandidate)
    && str_starts_with($publicCandidate, $publicRoot . DIRECTORY_SEPARATOR)) {
    $extension = strtolower(pathinfo($publicCandidate, PATHINFO_EXTENSION));
    if (isset($publicExtensions[$extension])) {
        header('Content-Type: ' . $publicExtensions[$extension]);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . (string) filesize($publicCandidate));
        readfile($publicCandidate);
        return true;
    }
}

$candidate = realpath($root . DIRECTORY_SEPARATOR . ltrim($path, '/'));
$rootReal = realpath($root);

if ($candidate !== false && $rootReal !== false
    && is_file($candidate)
    && str_starts_with($candidate, $rootReal . DIRECTORY_SEPARATOR)) {
    return false;
}

require $root . '/public/index.php';
