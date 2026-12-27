<?php

declare(strict_types=1);

namespace AAF\Security;

use RuntimeException;

final class SecretVault
{
    public function __construct(private readonly ?string $applicationKey = null)
    {
    }

    /** @return array{ciphertext:string,nonce:string,tag:string} */
    public function encrypt(string $plaintext): array
    {
        if ($plaintext === '') throw new RuntimeException('Cannot encrypt an empty secret.');
        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );
        if (!is_string($ciphertext) || $tag === '') throw new RuntimeException('Secret encryption failed.');
        return [
            'ciphertext' => base64_encode($ciphertext),
            'nonce' => base64_encode($nonce),
            'tag' => base64_encode($tag),
        ];
    }

    /** @param array{ciphertext:string,nonce:string,tag:string} $payload */
    public function decrypt(array $payload): string
    {
        $ciphertext = base64_decode($payload['ciphertext'], true);
        $nonce = base64_decode($payload['nonce'], true);
        $tag = base64_decode($payload['tag'], true);
        if (!is_string($ciphertext) || !is_string($nonce) || !is_string($tag) || strlen($nonce) !== 12) {
            throw new RuntimeException('Encrypted secret data is invalid.');
        }
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $nonce, $tag);
        if (!is_string($plaintext)) throw new RuntimeException('Secret decryption failed.');
        return $plaintext;
    }

    private function key(): string
    {
        $configured = $this->applicationKey ?? (string) (getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? $_SERVER['APP_KEY'] ?? ''));
        if (str_starts_with($configured, 'base64:')) {
            $decoded = base64_decode(substr($configured, 7), true);
            if (is_string($decoded) && $decoded !== '') $configured = $decoded;
        }
        if (strlen($configured) < 32) throw new RuntimeException('APP_KEY must be configured before storing integration secrets.');
        return hash('sha256', $configured, true);
    }
}
