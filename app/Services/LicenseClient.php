<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Buyer-side licensing client.
 *
 * The Envato personal token is never shipped to buyer installations. Purchase
 * verification happens on the vendor service; this client only verifies the
 * vendor's Ed25519-signed entitlement.
 */
final class LicenseClient
{
    private const PRODUCT_ID = 'aaf-seo-platform';

    public function __construct(
        private readonly string $verificationUrl,
        private readonly string $publicKeyBase64,
        private readonly int $timeoutSeconds = 8
    ) {
    }

    /**
     * Verify a CodeCanyon purchase code through the central vendor API.
     *
     * @return array{token:string,signature:string,claims:array<string,mixed>}
     */
    public function verifyPurchaseCode(string $purchaseCode, string $installationId, string $domain): array
    {
        $purchaseCode = trim($purchaseCode);
        if (strlen($purchaseCode) < 20 || strlen($purchaseCode) > 100 || !preg_match('/^[A-Za-z0-9-]+$/', $purchaseCode)) {
            throw new RuntimeException('Enter a valid CodeCanyon purchase code.');
        }
        if (!preg_match('/^[a-f0-9]{32}$/', $installationId)) {
            throw new RuntimeException('Installation identity is invalid. Reload the installer.');
        }
        $domain = strtolower(trim($domain));
        if ($domain === '' || strlen($domain) > 253 || preg_match('/[^a-z0-9.:-]/', $domain)) {
            throw new RuntimeException('The installation domain could not be validated.');
        }

        $parts = parse_url($this->verificationUrl);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('The vendor license verification service is not configured with a secure HTTPS URL.');
        }
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            throw new RuntimeException('The PHP Sodium extension is required for secure license verification.');
        }

        $payload = json_encode([
            'product_id' => self::PRODUCT_ID,
            'purchase_code' => $purchaseCode,
            'installation_id' => $installationId,
            'domain' => $domain,
        ], JSON_THROW_ON_ERROR);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content' => $payload,
                'timeout' => max(3, min(15, $this->timeoutSeconds)),
                'ignore_errors' => true,
                'follow_location' => 0,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $body = @file_get_contents($this->verificationUrl, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $match)) {
                $status = (int) $match[1];
            }
        }
        if (!is_string($body) || $body === '') {
            throw new RuntimeException('The license server is temporarily unreachable. Check your connection and try again.');
        }
        $response = json_decode($body, true);
        if (!is_array($response)) {
            throw new RuntimeException('The license server returned an invalid response.');
        }
        if ($status === 429 || $status >= 500 || $status === 0) {
            throw new RuntimeException('The license server is temporarily unavailable. Please retry shortly.');
        }
        if ($status !== 200 || ($response['status'] ?? '') !== 'valid') {
            throw new RuntimeException('Purchase code verification failed. Check the code or contact the product author.');
        }

        $token = (string) ($response['license_token'] ?? '');
        $signature = (string) ($response['signature'] ?? '');
        $publicKey = base64_decode($this->publicKeyBase64, true);
        $signatureBytes = self::decodeBase64Url($signature);
        if ($token === '' || $publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || $signatureBytes === false || strlen($signatureBytes) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new RuntimeException('License verification keys are not configured correctly.');
        }
        if (!sodium_crypto_sign_verify_detached($signatureBytes, $token, $publicKey)) {
            throw new RuntimeException('The license server signature could not be verified.');
        }

        $claimsJson = self::decodeBase64Url($token);
        $claims = $claimsJson === false ? null : json_decode($claimsJson, true);
        if (!is_array($claims)
            || ($claims['status'] ?? '') !== 'valid'
            || ($claims['product_id'] ?? '') !== self::PRODUCT_ID
            || !hash_equals($installationId, (string) ($claims['installation_id'] ?? ''))
            || !hash_equals($domain, strtolower((string) ($claims['domain'] ?? '')))
            || (int) ($claims['iat'] ?? 0) > time() + 300
            || (int) ($claims['exp'] ?? 0) <= time()
            || empty($claims['license_id'])
        ) {
            throw new RuntimeException('The signed license is invalid, expired, or bound to another installation.');
        }

        return ['token' => $token, 'signature' => $signature, 'claims' => $claims];
    }

    /**
     * Renew an existing entitlement without resending the purchase code.
     *
     * @return array{token:string,signature:string,claims:array<string,mixed>}
     */
    public function refreshEntitlement(string $token, string $signature, string $installationId, string $domain): array
    {
        $endpoint = preg_replace('~/verify/?$~', '/heartbeat', $this->verificationUrl);
        if (!is_string($endpoint) || $endpoint === $this->verificationUrl) {
            throw new RuntimeException('The configured license URL must end in /v1/licenses/verify.');
        }
        $parts = parse_url($endpoint);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            throw new RuntimeException('The license heartbeat endpoint must use HTTPS.');
        }
        if (!self::validateStoredToken($token, $signature, $this->publicKeyBase64, $installationId, $domain)) {
            throw new RuntimeException('The current signed license is invalid or expired; re-enter the purchase code.');
        }
        $payload = json_encode(['license_token' => $token, 'signature' => $signature], JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\\r\\nAccept: application/json\\r\\n",
                'content' => $payload,
                'timeout' => max(3, min(15, $this->timeoutSeconds)),
                'ignore_errors' => true,
                'follow_location' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false],
        ]);
        $body = @file_get_contents($endpoint, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\\/\\S+\\s+(\\d{3})/', $header, $match)) $status = (int) $match[1];
        }
        if (!is_string($body) || $body === '' || $status >= 500 || $status === 429 || $status === 0) {
            throw new RuntimeException('License renewal service is temporarily unavailable.');
        }
        $response = json_decode($body, true);
        if ($status === 403 || (is_array($response) && ($response['status'] ?? '') === 'denied')) {
            throw new \DomainException('The vendor has revoked or transferred this license.');
        }
        if ($status !== 200 || !is_array($response) || ($response['status'] ?? '') !== 'valid') {
            throw new RuntimeException('License renewal was denied. Contact product support.');
        }
        $newToken = (string) ($response['license_token'] ?? '');
        $newSignature = (string) ($response['signature'] ?? '');
        if (!self::validateStoredToken($newToken, $newSignature, $this->publicKeyBase64, $installationId, $domain)) {
            throw new RuntimeException('Renewed license signature could not be verified.');
        }
        return ['token' => $newToken, 'signature' => $newSignature, 'claims' => json_decode(self::decodeBase64Url($newToken), true)];
    }

    public static function validateStoredToken(string $token, string $signature, string $publicKeyBase64, string $installationId, string $domain): bool
    {
        if (!function_exists('sodium_crypto_sign_verify_detached') || $token === '' || $signature === '') {
            return false;
        }
        $publicKey = base64_decode($publicKeyBase64, true);
        $signatureBytes = self::decodeBase64Url($signature);
        $claimsJson = self::decodeBase64Url($token);
        if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $signatureBytes === false || strlen($signatureBytes) !== SODIUM_CRYPTO_SIGN_BYTES
            || $claimsJson === false
            || !sodium_crypto_sign_verify_detached($signatureBytes, $token, $publicKey)
        ) {
            return false;
        }
        $claims = json_decode($claimsJson, true);
        return is_array($claims)
            && ($claims['status'] ?? '') === 'valid'
            && ($claims['product_id'] ?? '') === self::PRODUCT_ID
            && hash_equals($installationId, (string) ($claims['installation_id'] ?? ''))
            && hash_equals(strtolower($domain), strtolower((string) ($claims['domain'] ?? '')))
            && !empty($claims['license_id'])
            && (int) ($claims['iat'] ?? 0) <= time() + 300
            && (int) ($claims['exp'] ?? 0) > time();
    }

    private static function decodeBase64Url(string $value): string|false
    {
        if ($value === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            return false;
        }
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        return $decoded === false ? false : $decoded;
    }
}
