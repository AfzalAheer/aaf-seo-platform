<?php

/**
 * core/Addons/ManifestValidator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Addons;

use InvalidArgumentException;

/**
 * ManifestValidator class implementation.
 */
final class ManifestValidator
{
    /**
     * Execute the validate operation.
     *
     * @return mixed
     */
    public function validate(array $manifest): array
    {
        foreach (['slug', 'name', 'version', 'entry'] as $required) {
            if (!isset($manifest[$required]) || trim((string) $manifest[$required]) === '') {
                throw new InvalidArgumentException("Manifest field {$required} is required.");
            }
        }
        if (!preg_match('/^[a-z0-9-]+$/', (string) $manifest['slug'])) {
            throw new InvalidArgumentException('Invalid addon slug.');
        }
        $permissions = $manifest['permissions'] ?? [];
        if (!is_array($permissions)) {
            throw new InvalidArgumentException('Permissions must be an array.');
        }
        $allowed = ['hooks', 'migrations', 'settings', 'routes'];
        foreach ($permissions as $permission) {
            if (!in_array((string) $permission, $allowed, true)) {
                throw new InvalidArgumentException('Unknown addon permission: ' . (string) $permission);
            }
        }
        $entry = str_replace('\\', '/', (string) $manifest['entry']);
        if (str_starts_with($entry, '/') || str_contains($entry, '../')) {
            throw new InvalidArgumentException('Invalid addon entry.');
        }
        return $manifest;
    }
}
