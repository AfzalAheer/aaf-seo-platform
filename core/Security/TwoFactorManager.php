<?php

/**
 * core/Security/TwoFactorManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

/**
 * TwoFactorManager class implementation.
 */
final class TwoFactorManager
{
    /**
     * Execute the generateSecret operation.
     *
     * @return mixed
     */
    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    /**
     * Execute the verify operation.
     *
     * @return mixed
     */
    public function verify(string $secret, string $code, ?int $timestamp = null, int $window = 1): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== 6 || $this->base32Decode($secret) === '') {
            return false;
        }
        $counter = intdiv($timestamp ?? time(), 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals($this->totp($secret, $counter + $offset), $code)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Execute the totp operation.
     *
     * @return mixed
     */
    public function totp(string $secret, int $counter): string
    {
        $input = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
        $digest = hash_hmac('sha1', $input, $this->base32Decode($secret), true);
        $offset = ord($digest[strlen($digest) - 1]) & 0xf;
        $binary = ((ord($digest[$offset]) & 0x7f) << 24)
            | ((ord($digest[$offset + 1]) & 0xff) << 16)
            | ((ord($digest[$offset + 2]) & 0xff) << 8)
            | (ord($digest[$offset + 3]) & 0xff);
        return str_pad((string) ($binary % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Execute the generateRecoveryCodes operation.
     *
     * @return mixed
     */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
        }
        return $codes;
    }

    /**
     * Encrypt a TOTP secret before persisting it in the users table.
     */
    public function encryptSecret(string $secret, string $encryptionKey): string
    {
        if (!function_exists('sodium_crypto_secretbox') || strlen($encryptionKey) < 32) {
            throw new \RuntimeException('A 32-character AAF_2FA_ENCRYPTION_KEY and sodium are required to enable 2FA.');
        }
        $key = hash('sha256', $encryptionKey, true);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($secret, $nonce, $key);
        return 'enc:v1:' . base64_encode($nonce . $ciphertext);
    }

    /**
     * Decrypt a stored TOTP secret. Unprefixed values are legacy plaintext.
     */
    public function decryptSecret(string $storedSecret, string $encryptionKey): ?string
    {
        if (!str_starts_with($storedSecret, 'enc:v1:')) {
            return $storedSecret !== '' ? $storedSecret : null;
        }
        if (!function_exists('sodium_crypto_secretbox_open') || strlen($encryptionKey) < 32) {
            return null;
        }
        $payload = base64_decode(substr($storedSecret, 7), true);
        if ($payload === false || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, hash('sha256', $encryptionKey, true));
        return is_string($plain) ? $plain : null;
    }

    /**
     * Execute the base32Encode operation.
     *
     * @return mixed
     */
    private function base32Encode(string $bytes): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bits = 0;
        $output = '';
        foreach (str_split($bytes) as $character) {
            $buffer = ($buffer << 8) | ord($character);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $output .= $alphabet[(($buffer >> $bits) & 31)];
            }
        }
        if ($bits > 0) {
            $output .= $alphabet[(($buffer << (5 - $bits)) & 31)];
        }
        return $output;
    }

    /**
     * Execute the base32Decode operation.
     *
     * @return mixed
     */
    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bits = 0;
        $output = '';
        for ($i = 0, $length = strlen($secret); $i < $length; $i++) {
            $value = strpos($alphabet, $secret[$i]);
            if ($value === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xff);
            }
        }
        return $output;
    }
}
