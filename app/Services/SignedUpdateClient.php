<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Downloads and verifies a signed update package without applying it.
 * Applying code updates is intentionally a separate maintenance operation.
 */
final class SignedUpdateClient
{
    public function __construct(
        private readonly string $manifestUrl,
        private readonly string $publicKeyBase64,
        private readonly string $storageDirectory,
        private readonly int $timeoutSeconds = 20
    ) {
    }

    public static function verifyManifestSignature(
        array $manifest,
        string $signatureBase64,
        string $publicKeyBase64
    ): bool {
        $signature = base64_decode($signatureBase64, true);
        $publicKey = base64_decode($publicKeyBase64, true);
        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || $publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }
        $canonical = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return sodium_crypto_sign_verify_detached($signature, $canonical, $publicKey);
    }

    /** @return array{available:bool,manifest?:array<string,mixed>,signature?:string} */
    public function check(string $currentVersion, string $channel = 'stable'): array
    {
        if (!in_array($channel, ['stable', 'beta'], true)) {
            throw new RuntimeException('Unknown update channel.');
        }
        $url = $this->manifestUrl . (str_contains($this->manifestUrl, '?') ? '&' : '?') . 'channel=' . rawurlencode($channel);
        $response = $this->request($url, 'GET');
        if (($response['status'] ?? '') === 'no_release') {
            return ['available' => false];
        }
        $manifest = $response['manifest'] ?? null;
        $signature = base64_decode((string) ($response['signature'] ?? ''), true);
        $publicKey = base64_decode($this->publicKeyBase64, true);
        if (!is_array($manifest) || $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || $publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('Update manifest or signing key is malformed.');
        }
        if (!self::verifyManifestSignature(
            $manifest,
            (string) ($response['signature'] ?? ''),
            $this->publicKeyBase64
        )) {
            throw new RuntimeException('Update manifest signature verification failed.');
        }
        if (($manifest['product_id'] ?? '') !== 'aaf-seo-platform'
            || !preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:[-+][A-Za-z0-9.-]+)?$/', (string) ($manifest['version'] ?? ''))
            || !preg_match('/^[a-f0-9]{64}$/', (string) ($manifest['sha256'] ?? ''))
            || strtolower((string) parse_url((string) ($manifest['package_url'] ?? ''), PHP_URL_SCHEME)) !== 'https'
            || version_compare(PHP_VERSION, (string) ($manifest['min_php'] ?? '8.2'), '<')
        ) {
            throw new RuntimeException('Update manifest failed product, package, or platform validation.');
        }
        return [
            'available' => version_compare((string) $manifest['version'], $currentVersion, '>'),
            'manifest' => $manifest,
            'signature' => (string) $response['signature'],
        ];
    }

    /**
     * Download and validate a ZIP package. No files are extracted or replaced.
     * @return array{path:string,files:int,bytes:int,sha256:string}
     */
    public function stage(array $manifest): array
    {
        $url = (string) ($manifest['package_url'] ?? '');
        $expectedHash = strtolower((string) ($manifest['sha256'] ?? ''));
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
            || !preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
            throw new RuntimeException('The signed update package metadata is invalid.');
        }
        if (!is_dir($this->storageDirectory) && !mkdir($this->storageDirectory, 0700, true) && !is_dir($this->storageDirectory)) {
            throw new RuntimeException('Unable to prepare private update storage.');
        }
        $target = rtrim($this->storageDirectory, '/') . '/update-' . preg_replace('/[^a-zA-Z0-9.-]/', '-', (string) ($manifest['version'] ?? 'unknown')) . '-' . bin2hex(random_bytes(6)) . '.zip';
        $context = stream_context_create([
            'http' => ['timeout' => max(5, min(60, $this->timeoutSeconds)), 'follow_location' => 0, 'ignore_errors' => false],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false],
        ]);
        $input = @fopen($url, 'rb', false, $context);
        if ($input === false) {
            throw new RuntimeException('Unable to download the update package over HTTPS.');
        }
        $output = @fopen($target, 'xb');
        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Unable to create a private staged update file.');
        }
        $hash = hash_init('sha256');
        $bytes = 0;
        try {
            while (!feof($input)) {
                $chunk = fread($input, 1024 * 1024);
                if ($chunk === false) throw new RuntimeException('Update download was interrupted.');
                $bytes += strlen($chunk);
                if ($bytes > 100 * 1024 * 1024) throw new RuntimeException('Update package exceeds the 100 MB safety limit.');
                hash_update($hash, $chunk);
                if (fwrite($output, $chunk) !== strlen($chunk)) throw new RuntimeException('Unable to write staged update package.');
            }
        } catch (\Throwable $e) {
            fclose($input);
            fclose($output);
            @unlink($target);
            throw $e;
        }
        fclose($input);
        fclose($output);
        $actualHash = hash_final($hash);
        if (!hash_equals($expectedHash, $actualHash)) {
            @unlink($target);
            throw new RuntimeException('Update package SHA-256 does not match the signed manifest.');
        }

        if (!class_exists(ZipArchive::class)) {
            @unlink($target);
            throw new RuntimeException('PHP ZIP extension is required to inspect update packages.');
        }
        $zip = new ZipArchive();
        if ($zip->open($target) !== true) {
            @unlink($target);
            throw new RuntimeException('The downloaded update is not a valid ZIP archive.');
        }
        $totalUncompressed = 0;
        $count = $zip->numFiles;
        if ($count < 1 || $count > 5000) {
            $zip->close();
            @unlink($target);
            throw new RuntimeException('Update archive file count is outside the allowed range.');
        }
        for ($i = 0; $i < $count; $i++) {
            $stat = $zip->statIndex($i);
            $name = (string) ($stat['name'] ?? '');
            $normalized = str_replace('\\', '/', $name);
            if ($name === '' || str_contains($name, "\0") || str_starts_with($normalized, '/') || preg_match('~(^|/)\.\.(/|$)~', $normalized)
                || preg_match('/^[A-Za-z]:/', $normalized)) {
                $zip->close();
                @unlink($target);
                throw new RuntimeException('Update archive contains an unsafe file path.');
            }
            $totalUncompressed += (int) ($stat['size'] ?? 0);
            if ($totalUncompressed > 250 * 1024 * 1024) {
                $zip->close();
                @unlink($target);
                throw new RuntimeException('Update archive expands beyond the 250 MB safety limit.');
            }
            $opsys = 0;
            $attributes = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                $mode = ($attributes >> 16) & 0170000;
                if ($mode === 0120000) {
                    $zip->close();
                    @unlink($target);
                    throw new RuntimeException('Update archive symlinks are not allowed.');
                }
            }
        }
        $zip->close();
        chmod($target, 0600);
        return ['path' => $target, 'files' => $count, 'bytes' => $bytes, 'sha256' => $actualHash];
    }

    private function request(string $url, string $method): array
    {
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException('Update service must use HTTPS.');
        }
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => "Accept: application/json\r\n",
                'timeout' => max(3, min(15, $this->timeoutSeconds)),
                'ignore_errors' => true,
                'follow_location' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false],
        ]);
        $body = @file_get_contents($url, false, $context, 0, 49153);
        if (!is_string($body)) throw new RuntimeException('Update service is temporarily unavailable.');
        if (strlen($body) > 49152) throw new RuntimeException('Update service response exceeds the 48 KB safety limit.');
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $m)) $status = (int) $m[1];
        }
        if ($status < 200 || $status >= 300) throw new RuntimeException('Update service returned HTTP ' . $status . '.');
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) throw new RuntimeException('Update service returned invalid JSON.');
        return $decoded;
    }
}
