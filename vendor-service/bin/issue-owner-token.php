#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Publisher-only owner entitlement issuer.
 *
 * Keep this script and AAF_LICENSE_SIGNING_SECRET on the vendor machine.
 * Never copy either into a buyer installation or public web root.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$options = getopt('', ['domain:', 'ttl-days::']);
$domainInput = trim((string) ($options['domain'] ?? ''));
$domain = strtolower((string) (parse_url(
    str_contains($domainInput, '://') ? $domainInput : 'https://' . $domainInput,
    PHP_URL_HOST
) ?: ''));
if ($domain === '' || strlen($domain) > 253
    || preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $domain) !== 1) {
    fwrite(STDERR, "Usage: AAF_LICENSE_SIGNING_SECRET=<base64-secret-key> php issue-owner-token.php --domain=demo.example.com [--ttl-days=30]\n");
    exit(2);
}

$ttlDays = (int) ($options['ttl-days'] ?? 30);
if ($ttlDays < 1 || $ttlDays > 365) {
    fwrite(STDERR, "TTL must be between 1 and 365 days.\n");
    exit(2);
}

$encodedSecret = getenv('AAF_LICENSE_SIGNING_SECRET') ?: '';
$secretKey = base64_decode($encodedSecret, true);
if (!is_string($secretKey) || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, "AAF_LICENSE_SIGNING_SECRET must contain the base64 Ed25519 secret key.\n");
    exit(3);
}

$now = time();
$claims = [
    'type' => 'owner',
    'product_id' => getenv('AAF_PRODUCT_ID') ?: 'aaf-seo-platform',
    'holder' => 'AfzalAheer',
    'domain' => $domain,
    'issued_at' => $now,
    'expires_at' => $now + ($ttlDays * 86400),
];

// Stable key order and JSON encoding form the canonical signed payload.
$canonicalJson = json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$token = rtrim(strtr(base64_encode($canonicalJson), '+/', '-_'), '=');
$signature = sodium_crypto_sign_detached($token, $secretKey);

echo json_encode([
    'token' => $token,
    'signature' => rtrim(strtr(base64_encode($signature), '+/', '-_'), '='),
    'claims' => $claims,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
