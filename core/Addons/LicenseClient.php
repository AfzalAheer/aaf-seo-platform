<?php

/**
 * core/Addons/LicenseClient.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/**
 * LicenseClient class implementation.
 */
final class LicenseClient
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $cacheDirectory)
    {
        if (!is_dir($cacheDirectory)) {
            mkdir($cacheDirectory, 0700, true);
        }
    }

    /**
     * Execute the activate operation.
     *
     * @return mixed
     */
    public function activate(string $slug, string $licenseKey, string $endpoint): array
    {
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || $licenseKey === '') {
            throw new RuntimeException('License endpoint or key is invalid.');
        }
        $payload = json_encode(['addon' => $slug, 'license_key' => $licenseKey], JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $payload, 'timeout' => 10],
        ]);
        $response = @file_get_contents($endpoint, false, $context);
        $data = is_string($response) ? json_decode($response, true) : null;
        if (!is_array($data) || ($data['valid'] ?? false) !== true) {
            throw new RuntimeException('License activation failed.');
        }
        $this->writeGraceCache($slug, $licenseKey, $data);
        return $data;
    }

    /**
     * Execute the status operation.
     *
     * @return mixed
     */
    public function status(string $slug, string $licenseKey): array
    {
        $file = $this->cacheFile($slug);
        $encrypted = is_file($file) ? (string) file_get_contents($file) : '';
        if ($encrypted === '') {
            return ['valid' => false, 'grace' => false];
        }
        $payload = $this->decrypt($encrypted);
        if (!is_array($payload) || ($payload['expires_at'] ?? 0) < time() || !hash_equals((string) ($payload['license_key_hash'] ?? ''), hash('sha256', $licenseKey))) {
            return ['valid' => false, 'grace' => false];
        }
        return ['valid' => true, 'grace' => true, 'expires_at' => (int) $payload['expires_at']];
    }

    /**
     * Execute the writeGraceCache operation.
     *
     * @return mixed
     */
    private function writeGraceCache(string $slug, string $licenseKey, array $data): void
    {
        $payload = [
            'license_key_hash' => hash('sha256', $licenseKey),
            'expires_at' => time() + 7 * 86400,
            'verified_at' => time(),
            'data' => $data,
        ];
        file_put_contents($this->cacheFile($slug), $this->encrypt($payload));
    }

    /**
     * Execute the cacheFile operation.
     *
     * @return mixed
     */
    private function cacheFile(string $slug): string
    {
        return rtrim($this->cacheDirectory, '/') . '/' . preg_replace('/[^a-z0-9-]/', '-', $slug) . '.license';
    }

    /**
     * Execute the encrypt operation.
     *
     * @return mixed
     */
    private function encrypt(array $payload): string
    {
        $key = getenv('APP_KEY');
        if (!is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('APP_KEY must contain at least 32 characters.');
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt(json_encode($payload, JSON_THROW_ON_ERROR), 'aes-256-cbc', hash('sha256', $key, true), OPENSSL_RAW_DATA, $iv);
        if (!is_string($cipher)) {
            throw new RuntimeException('License cache encryption failed.');
        }
        return base64_encode($iv . $cipher);
    }

    /**
     * Execute the decrypt operation.
     *
     * @return mixed
     */
    private function decrypt(string $encrypted): ?array
    {
        $raw = base64_decode($encrypted, true);
        if (!is_string($raw) || strlen($raw) < 17) {
            return null;
        }
        $key = getenv('APP_KEY');
        if (!is_string($key) || strlen($key) < 32) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', hash('sha256', $key, true), OPENSSL_RAW_DATA, substr($raw, 0, 16));
        $data = is_string($plain) ? json_decode($plain, true) : null;
        return is_array($data) ? $data : null;
    }
}
