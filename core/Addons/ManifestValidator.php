<?php

declare(strict_types=1);

namespace AAF\Addons;

use InvalidArgumentException;

/** Validates the public metadata and capability declarations of an add-on. */
final class ManifestValidator
{
    public function validate(array $manifest): array
    {
        foreach (['slug', 'name', 'version', 'entry'] as $required) {
            if (!isset($manifest[$required]) || !is_string($manifest[$required]) || trim($manifest[$required]) === '') {
                throw new InvalidArgumentException("Manifest field {$required} is required.");
            }
        }
        if (!preg_match('/^[a-z0-9-]+$/', $manifest['slug'])) {
            throw new InvalidArgumentException('Invalid addon slug.');
        }
        if (strlen($manifest['name']) > 160 || strlen($manifest['version']) > 64) {
            throw new InvalidArgumentException('Addon name or version exceeds the supported length.');
        }

        $permissions = $manifest['permissions'] ?? [];
        if (!is_array($permissions) || !array_is_list($permissions)) {
            throw new InvalidArgumentException('Permissions must be a list.');
        }
        $allowed = ['hooks', 'migrations', 'settings', 'routes'];
        foreach ($permissions as $permission) {
            if (!is_string($permission) || !in_array($permission, $allowed, true)) {
                throw new InvalidArgumentException('Unknown addon permission.');
            }
        }

        $entry = str_replace('\\', '/', $manifest['entry']);
        if (str_starts_with($entry, '/') || preg_match('/^[A-Za-z]:/', $entry)
            || str_contains($entry, "\0") || preg_match('~(^|/)\.\.(/|$)~', $entry)
            || in_array('.', explode('/', $entry), true) || str_ends_with($entry, '/')) {
            throw new InvalidArgumentException('Invalid addon entry.');
        }

        return $manifest;
    }
}
