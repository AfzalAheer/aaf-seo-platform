<?php

declare(strict_types=1);

namespace App\Services;

final class EntitlementVerifier
{
    /**
     * Verify a vendor-signed entitlement without contacting the vendor service.
     *
     * Legacy signed claims without type/channel remain CodeCanyon customers.
     *
     * @return array<string,mixed>|null
     */
    public static function verify(
        string $token,
        string $signatureText,
        string $publicKeyBase64,
        string $expectedDomain,
        string $installationId = ''
    ): ?array {
        if (!function_exists('sodium_crypto_sign_verify_detached') || $token === '') {
            return null;
        }

        $publicKey = base64_decode($publicKeyBase64, true);
        $signature = self::decodeBase64Url($signatureText);
        $payload = self::decodeBase64Url($token);
        if (!is_string($publicKey) || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || !is_string($signature) || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || !is_string($payload)
            || !sodium_crypto_sign_verify_detached($signature, $token, $publicKey)) {
            return null;
        }

        try {
            $claims = json_decode($payload, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($claims) || ($claims['product_id'] ?? '') !== 'aaf-seo-platform') {
            return null;
        }

        $type = (string) ($claims['type'] ?? 'customer');
        $channel = (string) ($claims['channel'] ?? 'codecanyon');
        $claimDomain = self::normalizeDomain((string) ($claims['domain'] ?? ''));
        $wantedDomain = self::normalizeDomain($expectedDomain);
        $issuedAt = (int) ($claims['issued_at'] ?? $claims['iat'] ?? 0);
        $expiresAt = (int) ($claims['expires_at'] ?? $claims['exp'] ?? 0);
        $now = time();

        if ($claimDomain === '' || $wantedDomain === '' || !hash_equals($wantedDomain, $claimDomain)
            || $issuedAt < 1 || $issuedAt > $now + 300 || $expiresAt <= $now) {
            return null;
        }

        if ($type === 'owner') {
            if (($claims['holder'] ?? '') !== 'AfzalAheer') {
                return null;
            }
            return $claims + ['type' => 'owner'];
        }

        if ($type !== 'customer' || !in_array($channel, ['codecanyon', 'seoxtools'], true)
            || ($claims['status'] ?? 'valid') !== 'valid'
            || empty($claims['license_id'])
            || $installationId === ''
            || !hash_equals($installationId, (string) ($claims['installation_id'] ?? ''))) {
            return null;
        }

        $claims['type'] = 'customer';
        $claims['channel'] = $channel;
        return $claims;
    }

    public static function normalizeDomain(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (str_contains($value, '://')) {
            $host = parse_url($value, PHP_URL_HOST);
        } else {
            $host = parse_url('https://' . $value, PHP_URL_HOST);
        }
        if (!is_string($host) || $host === '') {
            return '';
        }
        $host = strtolower(rtrim($host, '.'));
        if (strlen($host) > 253 || preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $host) !== 1) {
            return '';
        }
        return $host;
    }

    private static function decodeBase64Url(string $value): string|false
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_-]+$/', $value) !== 1) {
            return false;
        }
        return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
    }
}
