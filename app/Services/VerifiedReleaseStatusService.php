<?php

declare(strict_types=1);

namespace App\Services;

use Closure;

final class VerifiedReleaseStatusService
{
    public function __construct(
        private readonly string $statusFile,
        private readonly string $installedVersion,
        private readonly string $publicKeyBase64,
        private readonly ?Closure $clock = null
    ) {
    }

    /** @return array{state:string,announcement:?array,update_notice:?array} */
    public function read(): array
    {
        $empty = ['state' => 'not_checked', 'announcement' => null, 'update_notice' => null];
        if (is_link($this->statusFile) || !is_file($this->statusFile)) {
            return $empty;
        }

        try {
            $size = @filesize($this->statusFile);
            if (!is_int($size) || $size > 65536) {
                return ['state' => 'unavailable', 'announcement' => null, 'update_notice' => null];
            }
            $raw = @file_get_contents($this->statusFile);
            $status = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($status)) {
                return ['state' => 'unavailable', 'announcement' => null, 'update_notice' => null];
            }

            $checkedAt = isset($status['checked_at']) && is_string($status['checked_at'])
                ? strtotime($status['checked_at'])
                : false;
            $now = $this->clock !== null ? (int) ($this->clock)() : time();
            $fresh = $checkedAt !== false && $checkedAt <= $now + 300 && $checkedAt >= $now - (7 * 86400);
            if (!$fresh) {
                return ['state' => 'stale', 'announcement' => null, 'update_notice' => null];
            }

            if (($status['status'] ?? '') === 'no_release'
                && ($status['verified'] ?? null) === false
                && ($status['manifest'] ?? null) === null
                && ($status['signature'] ?? null) === null) {
                return ['state' => 'no_release', 'announcement' => null, 'update_notice' => null];
            }

            $manifest = $status['manifest'] ?? null;
            $signature = $status['signature'] ?? null;
            if (($status['verified'] ?? false) !== true || !is_array($manifest)
                || !is_string($signature)
                || !SignedUpdateClient::verifyManifestSignature($manifest, $signature, $this->publicKeyBase64)) {
                return ['state' => 'unverified', 'announcement' => null, 'update_notice' => null];
            }

            $version = is_string($manifest['version'] ?? null) ? $manifest['version'] : '';
            if (($manifest['product_id'] ?? null) !== 'aaf-seo-platform'
                || $version === ''
                || preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(?:[-+][A-Za-z0-9.-]+)?$/', $version) !== 1) {
                return ['state' => 'unverified', 'announcement' => null, 'update_notice' => null];
            }

            $notes = is_string($manifest['notes'] ?? null) ? trim($manifest['notes']) : '';
            if (strlen($notes) > 4000) {
                $notes = substr($notes, 0, 4000);
            }
            $publishedAt = is_string($manifest['published_at'] ?? null) ? substr($manifest['published_at'], 0, 100) : '';
            $announcement = [
                'version' => $version,
                'installed_version' => $this->installedVersion,
                'published_at' => $publishedAt,
                'notes' => $notes,
                'checked_at' => gmdate('Y-m-d H:i:s', $checkedAt),
            ];

            $available = version_compare($version, $this->installedVersion, '>');
            $updateNotice = $available ? [
                'available' => true,
                'current_version' => $this->installedVersion,
                'version' => $version,
                'notes' => $notes,
            ] : null;

            return ['state' => 'fresh', 'announcement' => $announcement, 'update_notice' => $updateNotice];
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'announcement' => null, 'update_notice' => null];
        }
    }
}
