<?php

declare(strict_types=1);

/**
 * Local PHP built-in-server router.
 *
 * Serve existing public files directly (CSS, JS, images, fonts), then send
 * application routes through the public front controller. Do not use this
 * development helper as a production web-server configuration.
 */

$publicRoot = realpath(__DIR__ . '/../public');
if ($publicRoot === false) {
    http_response_code(500);
    echo 'AAF public directory is unavailable.';
    return true;
}

$requestPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$requestedFile = realpath($publicRoot . DIRECTORY_SEPARATOR . ltrim($requestPath, '/\\'));

$isInsidePublicRoot = $requestedFile !== false
    && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR);

$isPhpFile = $requestedFile !== false
    && in_array(strtolower((string) pathinfo($requestedFile, PATHINFO_EXTENSION)), ['php', 'phtml', 'phar'], true);

$isHiddenFile = $requestedFile !== false
    && str_starts_with(basename($requestedFile), '.');

if (
    $isInsidePublicRoot
    && is_file($requestedFile)
    && !$isPhpFile
    && !$isHiddenFile
) {
    return false;
}

require $publicRoot . '/index.php';
