<?php

/**
 * app/Services/AdManagerService.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Services;

/**
 * AdManagerService class implementation.
 */
final class AdManagerService
{
    /**
     * Execute the zones operation.
     *
     * @return mixed
     */
    public function zones(): array
    {
        $zones = [];
        for ($i = 1; $i <= 7; $i++) {
            $zones[] = 'zone-' . $i;
        }
        return $zones;
    }

    /**
     * Execute the eligible operation.
     *
     * @return mixed
     */
    public function eligible(array $placement, string $device = 'desktop', string $role = 'guest', ?int $now = null): bool
    {
        $now ??= time();
        if (($placement['is_active'] ?? true) !== true) {
            return false;
        }
        $deviceRule = (string) ($placement['device'] ?? 'all');
        $roleRule = (string) ($placement['role'] ?? 'all');
        if ($deviceRule !== 'all' && $deviceRule !== $device) {
            return false;
        }
        if ($roleRule !== 'all' && $roleRule !== $role) {
            return false;
        }
        $starts = isset($placement['starts_at']) ? strtotime((string) $placement['starts_at']) : false;
        $ends = isset($placement['ends_at']) ? strtotime((string) $placement['ends_at']) : false;
        return (!$starts || $starts <= $now) && (!$ends || $ends >= $now);
    }
}
