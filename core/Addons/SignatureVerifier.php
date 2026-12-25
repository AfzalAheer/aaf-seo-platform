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
    public function verifyManifest(array $manifest, array $actualFileHashes, ?string $publicKeyBase64): bool
    {
        if (!function_exists('sodium_crypto_sign_verify_detached')
            || $publicKeyBase64 === null
            || $publicKeyBase64 === ''
            || !isset($manifest['signature'], $manifest['files'])
            || !is_string($manifest['signature'])
            || !is_array($manifest['files'])
        ) {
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
