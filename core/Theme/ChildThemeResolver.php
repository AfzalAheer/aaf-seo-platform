<?php

/**
 * core/Theme/ChildThemeResolver.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Theme;

/**
 * ChildThemeResolver class implementation.
 */
final class ChildThemeResolver
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly string $themesDirectory)
    {
    }

    /**
     * Execute the resolve operation.
     *
     * @return mixed
     */
    public function resolve(string $slug): array
    {
        $chain = [];
        $current = $slug;
        $visited = [];
        while ($current !== '' && !isset($visited[$current])) {
            $visited[$current] = true;
            $directory = rtrim($this->themesDirectory, '/') . '/' . $current;
            $manifestPath = $directory . '/theme.json';
            if (!is_file($manifestPath)) {
                break;
            }
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (!is_array($manifest)) {
                break;
            }
            array_unshift($chain, ['slug' => $current, 'path' => $directory, 'manifest' => $manifest]);
            $current = (string) ($manifest['parent'] ?? '');
        }
        return $chain;
    }
}
