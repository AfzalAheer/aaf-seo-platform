<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$candidate = realpath($root . DIRECTORY_SEPARATOR . ltrim($path, '/'));
$rootReal = realpath($root);

if ($candidate !== false && $rootReal !== false
    && is_file($candidate)
    && str_starts_with($candidate, $rootReal . DIRECTORY_SEPARATOR)) {
    return false;
}

require $root . '/public/index.php';
