<?php

declare(strict_types=1);

namespace AAF\Addons;

use RuntimeException;

/**
 * Trusted publisher public keys for AddonsAF package verification.
 *
 * Keep private signing keys outside buyer installations. Key IDs are stable
 * identifiers embedded in the signed manifest and can be revoked separately.
 */
final class TrustedKeyring
{
    /** @param array<string,string> $keys */
    public function __construct(
        private readonly array $keys = [],
        private readonly array $revokedKeyIds = []
    ) {
        foreach ($keys as $keyId => $publicKeyBase64) {
            if (!self::validKeyId((string) $keyId) || !is_string($publicKeyBase64)) {
                throw new RuntimeException('Trusted add-on keyring contains an invalid key entry.');
            }
            $decoded = base64_decode($publicKeyBase64, true);
            if ($decoded === false || strlen($decoded) !== 32) {
                throw new RuntimeException('Trusted add-on public keys must be base64-encoded Ed25519 public keys.');
            }
        }
        foreach ($revokedKeyIds as $keyId) {
            if (!is_string($keyId) || !self::validKeyId($keyId)) {
                throw new RuntimeException('Trusted add-on keyring contains an invalid revoked key ID.');
            }
        }
    }

    public static function fromEnvironment(): self
    {
        $keys = [];
        $rawKeyring = getenv('AAF_ADDON_TRUSTED_KEYS');
        if (is_string($rawKeyring) && trim($rawKeyring) !== '') {
            try {
                $decoded = json_decode($rawKeyring, false, 16, JSON_THROW_ON_ERROR);
            } catch (\Throwable $exception) {
                throw new RuntimeException('AAF_ADDON_TRUSTED_KEYS must be valid JSON.', 0, $exception);
            }
            if (!$decoded instanceof \stdClass) {
                throw new RuntimeException('AAF_ADDON_TRUSTED_KEYS must be a JSON object keyed by key ID.');
            }
            $keys = get_object_vars($decoded);
        }

        // Backward compatibility for existing buyer installs. New publishers
        // should configure AAF_ADDON_TRUSTED_KEYS and sign with explicit IDs.
        $legacyKey = getenv('AAF_ADDON_PUBLIC_KEY');
        if (is_string($legacyKey) && trim($legacyKey) !== '') {
            if (isset($keys['legacy']) && (!is_string($keys['legacy']) || !hash_equals($keys['legacy'], trim($legacyKey)))) {
                throw new RuntimeException('Legacy add-on public key conflicts with keyring entry "legacy".');
            }
            $keys['legacy'] ??= trim($legacyKey);
        }

        $revokedRaw = getenv('AAF_ADDON_REVOKED_KEY_IDS');
        $revoked = is_string($revokedRaw) && trim($revokedRaw) !== ''
            ? array_values(array_unique(array_filter(array_map('trim', explode(',', $revokedRaw)))))
            : [];

        return new self($keys, $revoked);
    }

    public function resolve(string $keyId): ?string
    {
        if ($this->isRevoked($keyId)) {
            return null;
        }
        $key = $this->keys[$keyId] ?? null;
        return is_string($key) ? $key : null;
    }

    public function isRevoked(string $keyId): bool
    {
        return in_array($keyId, $this->revokedKeyIds, true);
    }

    /** @return array<string,string> */
    public function keys(): array
    {
        return $this->keys;
    }

    /** @return list<string> */
    public function revokedKeyIds(): array
    {
        return array_values($this->revokedKeyIds);
    }

    private static function validKeyId(string $keyId): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $keyId) === 1;
    }
}
