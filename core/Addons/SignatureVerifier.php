<?php

/**
 * core/Addons/SignatureVerifier.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/**
 * SignatureVerifier class implementation.
 */
final class SignatureVerifier
{
    /**
     * Execute the verify operation.
     *
     * @return mixed
     */
    public function verify(string $payloadPath, string $signaturePath, ?string $publicKey): bool
    {
        if (!is_file($payloadPath) || !is_file($signaturePath) || $publicKey === null || $publicKey === '') {
            return false;
        }
        $publicKeyResource = openssl_pkey_get_public($publicKey);
        if ($publicKeyResource === false) {
            throw new RuntimeException('Invalid addon public key.');
        }
        $signature = base64_decode((string) file_get_contents($signaturePath), true);
        return is_string($signature) && openssl_verify((string) file_get_contents($payloadPath), $signature, $publicKeyResource, OPENSSL_ALGO_SHA256) === 1;
    }
}
