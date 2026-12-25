<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if ($path === '/__ci/turnstile' && getenv('AAF_CI_TURNSTILE') === '1') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>AAF CI Turnstile widget check</title><main><h1>Turnstile widget test</h1>'
        . '<div class="cf-turnstile" data-sitekey="1x00000000000000000000AA"></div></main>'
        . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script></html>';
    return true;
}

$candidate = realpath($root . DIRECTORY_SEPARATOR . ltrim($path, '/'));
$rootReal = realpath($root);

if ($candidate !== false && $rootReal !== false
    && is_file($candidate)
    && str_starts_with($candidate, $rootReal . DIRECTORY_SEPARATOR)) {
    return false;
}

require $root . '/public/index.php';
