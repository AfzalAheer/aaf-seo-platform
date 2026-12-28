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
        $allowed = ['hooks', 'migrations', 'settings', 'routes', 'tools'];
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

        $tools = $manifest['tools'] ?? [];
        if (!is_array($tools) || !array_is_list($tools) || count($tools) > 100) {
            throw new InvalidArgumentException('Add-on tools must be a list containing no more than 100 entries.');
        }
        $seenToolSlugs = [];
        foreach ($tools as $tool) {
            if (!is_array($tool)) {
                throw new InvalidArgumentException('Each add-on tool declaration must be an object.');
            }
            foreach (['slug', 'name', 'class_name'] as $requiredToolField) {
                if (!isset($tool[$requiredToolField]) || !is_string($tool[$requiredToolField]) || trim($tool[$requiredToolField]) === '') {
                    throw new InvalidArgumentException("Add-on tool field {$requiredToolField} is required.");
                }
            }
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $tool['slug']) !== 1
                || strlen($tool['slug']) > 150 || isset($seenToolSlugs[$tool['slug']])) {
                throw new InvalidArgumentException('Add-on tool slug is invalid or duplicated.');
            }
            $seenToolSlugs[$tool['slug']] = true;
            if (preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*$/', $tool['class_name']) !== 1
                || strlen($tool['class_name']) > 255 || strlen($tool['name']) > 150) {
                throw new InvalidArgumentException('Add-on tool class or name is invalid.');
            }
            foreach (['category_slug' => 150, 'category_name' => 150, 'category_icon' => 100, 'icon' => 100,
                'meta_title' => 255, 'meta_description' => 500, 'meta_keywords' => 500] as $field => $maxLength) {
                if (isset($tool[$field]) && (!is_string($tool[$field]) || strlen($tool[$field]) > $maxLength)) {
                    throw new InvalidArgumentException("Add-on tool field {$field} is invalid.");
                }
            }
            if (isset($tool['category_slug']) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $tool['category_slug']) !== 1) {
                throw new InvalidArgumentException('Add-on tool category slug is invalid.');
            }
            if (isset($tool['access_level']) && !in_array($tool['access_level'], ['public', 'login', 'premium'], true)) {
                throw new InvalidArgumentException('Add-on tool access level is invalid.');
            }
        }

        return $manifest;
    }
}
