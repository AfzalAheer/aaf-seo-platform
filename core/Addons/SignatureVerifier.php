<?php

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/**
 * Verifies signed AddonsAF manifests and every file listed by the publisher.
 *
 * The public key is base64-encoded Ed25519 material. Private signing keys must
 * remain on the vendor/publisher side and must never ship with buyer installs.
 */
final class SignatureVerifier
{
    /**
     * Verify the detached signature and the complete archive file hash map.
     *
     * @param array<string,mixed> $manifest
     * @param array<string,string> $actualFileHashes
     */
    public function verifyManifest(array $manifest, array $actualFileHashes, TrustedKeyring|array|string|null $trustedKeys, array $revokedKeyIds = []): bool
    {
        if (!function_exists('sodium_crypto_sign_verify_detached')
            || !isset($manifest['signature'], $manifest['files'])
            || !is_string($manifest['signature'])
            || !is_array($manifest['files'])
        ) {
            return false;
        }

        $keyId = $manifest['signature_key_id'] ?? 'legacy';
        if (!is_string($keyId) || preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $keyId) !== 1
            || in_array($keyId, $revokedKeyIds, true)) {
            return false;
        }
        $publicKeyBase64 = $this->resolvePublicKey($trustedKeys, $keyId);
        if ($publicKeyBase64 === null || $publicKeyBase64 === '') {
            return false;
        }

        $publicKey = base64_decode($publicKeyBase64, true);
        $signature = base64_decode($manifest['signature'], true);
        if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
        ) {
            return false;
        }

        $expected = [];
        foreach ($manifest['files'] as $path => $hash) {
            if (!is_string($path) || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/', $hash)) {
                return false;
            }
            $expected[$path] = $hash;
        }
        ksort($expected, SORT_STRING);
        ksort($actualFileHashes, SORT_STRING);
        if ($expected !== $actualFileHashes) {
            return false;
        }

        unset($manifest['signature']);
        $payload = self::canonicalPayload($manifest);
        return sodium_crypto_sign_verify_detached($signature, $payload, $publicKey);
    }


    /**
     * Re-verify an installed add-on before its PHP provider is loaded.
     *
     * Runtime marker files and the manifest are excluded from the signed file
     * set. Every other regular file must match the signed map exactly.
     */
    public function verifyInstalledDirectory(string $directory, TrustedKeyring|array|string|null $trustedKeys, array $revokedKeyIds = []): bool
    {
        if (!is_dir($directory) || is_link($directory)) {
            return false;
        }

        $root = realpath($directory);
        $manifestPath = $directory . DIRECTORY_SEPARATOR . 'addon.json';
        if ($root === false || !is_file($manifestPath) || is_link($manifestPath)) {
            return false;
        }

        try {
            $manifest = json_decode((string) file_get_contents($manifestPath), true, 64, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return false;
        }
        if (!is_array($manifest) || !is_string($manifest['slug'] ?? null) || !is_array($manifest['files'] ?? null)) {
            return false;
        }

        $expectedInstalled = [];
        $actualHashes = [];
        foreach ($manifest['files'] as $archivePath => $hash) {
            if (!is_string($archivePath) || !is_string($hash)
                || $archivePath === '' || str_contains($archivePath, "\0")
                || str_starts_with($archivePath, '/') || preg_match('/^[A-Za-z]:/', $archivePath)
                || in_array('..', explode('/', str_replace('\\', '/', $archivePath)), true)
                || in_array('.', explode('/', str_replace('\\', '/', $archivePath)), true)) {
                return false;
            }

            $relative = str_replace('\\', '/', $archivePath);
            $nestedRoot = $directory . DIRECTORY_SEPARATOR . $manifest['slug'];
            if (!is_dir($nestedRoot) && str_starts_with($relative, $manifest['slug'] . '/')) {
                $relative = substr($relative, strlen($manifest['slug']) + 1);
            }
            if ($relative === '' || $relative === 'addon.json'
                || in_array($relative, ['.active', '.disabled'], true)
                || isset($expectedInstalled[$relative])) {
                return false;
            }

            $candidate = $directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $resolved = realpath($candidate);
            if ($resolved === false || !is_file($candidate) || is_link($candidate)
                || !str_starts_with($resolved, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                return false;
            }
            $fileHash = hash_file('sha256', $resolved);
            if (!is_string($fileHash)) {
                return false;
            }
            $expectedInstalled[$relative] = true;
            $actualHashes[$archivePath] = $fileHash;
        }

        $actualInstalled = [];
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                // SELF_FIRST is intentional: LEAVES_ONLY can omit a symlinked
                // directory itself, allowing an untrusted link to evade the
                // exact installed-file-set check.
                if ($item->isLink()) {
                    return false;
                }
                if ($item->isDir()) {
                    continue;
                }
                if (!$item->isFile()) {
                    // Reject sockets, FIFOs, devices, and other non-regular
                    // filesystem entries rather than silently ignoring them.
                    return false;
                }
                $relative = str_replace('\\', '/', substr(
                    (string) $item->getPathname(),
                    strlen(rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                ));
                if (in_array($relative, ['addon.json', '.active', '.disabled'], true)) {
                    continue;
                }
                $actualInstalled[$relative] = true;
            }
        } catch (\Throwable) {
            return false;
        }

        ksort($expectedInstalled, SORT_STRING);
        ksort($actualInstalled, SORT_STRING);
        return $expectedInstalled === $actualInstalled
            && $this->verifyManifest($manifest, $actualHashes, $trustedKeys, $revokedKeyIds);
    }

    /** Resolve a key ID while preserving legacy single-key installations. */
    private function resolvePublicKey(TrustedKeyring|array|string|null $trustedKeys, string $keyId): ?string
    {
        if ($trustedKeys instanceof TrustedKeyring) {
            return $trustedKeys->resolve($keyId);
        }
        if (is_string($trustedKeys)) {
            return $keyId === 'legacy' ? $trustedKeys : null;
        }
        if (is_array($trustedKeys)) {
            $key = $trustedKeys[$keyId] ?? null;
            return is_string($key) ? $key : null;
        }
        return null;
    }

    /** Produce deterministic JSON for publishers and verification tests. */
    public static function canonicalPayload(array $manifest): string
    {
        $normalize = static function (array $value) use (&$normalize): array {
            foreach ($value as &$item) {
                if (is_array($item)) {
                    $item = $normalize($item);
                }
            }
            unset($item);
            if (!array_is_list($value)) {
                ksort($value, SORT_STRING);
            }
            return $value;
        };

        return json_encode(
            $normalize($manifest),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}
