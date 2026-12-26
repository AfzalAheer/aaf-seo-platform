#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Publisher-only direct SeoXTools license issuer.
 * Run only on the vendor host. The plaintext key is shown once and never stored.
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$options = getopt('', ['max-domains::', 'buyer::']);
$maximum = (int) ($options['max-domains'] ?? 1);
$buyer = substr(trim((string) ($options['buyer'] ?? '')), 0, 190);
if ($maximum < 1 || $maximum > 100) {
    fwrite(STDERR, "--max-domains must be between 1 and 100.\n");
    exit(2);
}

$dsn = getenv('VENDOR_DB_DSN') ?: '';
$user = getenv('VENDOR_DB_USER') ?: '';
$password = getenv('VENDOR_DB_PASSWORD') ?: '';
$hashKey = getenv('AAF_LICENSE_HASH_KEY') ?: '';
$productId = getenv('AAF_PRODUCT_ID') ?: 'aaf-seo-platform';
if ($dsn === '' || strlen($hashKey) < 32) {
    fwrite(STDERR, "VENDOR_DB_DSN and a 32+ character AAF_LICENSE_HASH_KEY are required.\n");
    exit(3);
}

try {
    $db = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $plainKey = 'SXT-' . strtoupper(bin2hex(random_bytes(16)));
    $licenseId = bin2hex(random_bytes(16));
    $placeholderInstallationId = bin2hex(random_bytes(16));
    $purchaseHash = hash_hmac('sha256', $plainKey, $hashKey);
    $stmt = $db->prepare("INSERT INTO vendor_licenses
        (license_id, product_id, channel, plan_max_domains, purchase_hash, sale_code_last4,
         installation_id, domain, item_id, buyer, activated_at, last_verified_at)
        VALUES (?, ?, 'seoxtools', ?, ?, ?, ?, '', 0, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())");
    $stmt->execute([
        $licenseId,
        $productId,
        $maximum,
        $purchaseHash,
        substr($plainKey, -4),
        $placeholderInstallationId,
        $buyer,
    ]);
    echo json_encode([
        'license_key' => $plainKey,
        'license_id' => $licenseId,
        'channel' => 'seoxtools',
        'plan_max_domains' => $maximum,
        'warning' => 'Copy this key now. The plaintext key cannot be recovered from the database.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "License issuance failed: " . $e->getMessage() . PHP_EOL);
    exit(4);
}
