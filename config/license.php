<?php

declare(strict_types=1);

$appEnvironment = strtolower((string) (getenv('APP_ENV') ?: 'local'));
$hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? '');
$requestHost = strtolower((string) (parse_url('http://' . $hostHeader, PHP_URL_HOST) ?: ''));
$remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
$isLoopbackHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$isLoopbackAddress = in_array($remoteAddress, ['127.0.0.1', '::1'], true);

$localDevelopmentAllowed = $appEnvironment === 'local'
    && filter_var(getenv('AAF_LOCAL_INSTALL_MODE') ?: 'false', FILTER_VALIDATE_BOOLEAN)
    && $isLoopbackHost
    && $isLoopbackAddress;

// CI may disable licensing only in an explicitly marked testing environment
// served on loopback. This exception cannot be copied to staging or production.
$testEnvironmentAllowed = $appEnvironment === 'testing'
    && $isLoopbackHost
    && $isLoopbackAddress
    && strtolower(trim((string) (getenv('AAF_LICENSE_ENFORCEMENT') ?: ''))) === 'false';

// Every other environment enforces signed purchase-code entitlement. In
// particular, production and every non-loopback request fail closed.
$enforceLicense = !$localDevelopmentAllowed && !$testEnvironmentAllowed;

return [
    'product_id' => 'aaf-seo-platform',
    'verification_url' => getenv('AAF_LICENSE_API_URL') ?: '',
    'public_key' => getenv('AAF_LICENSE_PUBLIC_KEY') ?: '',
    'enforce' => $enforceLicense,
];
