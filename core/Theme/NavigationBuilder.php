<?php

/**
 * core/Theme/NavigationBuilder.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Theme;

/**
 * NavigationBuilder class implementation.
 */
final class NavigationBuilder
{
    /**
     * Execute the render operation.
     *
     * @return mixed
     */
    public function render(array $items): string
    {
        $html = '<ul>';
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['label']) || empty($item['url'])) {
                continue;
            }
            $html .= '<li><a href="' . htmlspecialchars((string) $item['url'], ENT_QUOTES, 'UTF-8') . '">' .
                htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') . '</a></li>';
        }
        return $html . '</ul>';
    }
}
