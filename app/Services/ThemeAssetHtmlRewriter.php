<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Rewrites root-relative static asset references in rendered HTML so every
 * installed theme inherits the active request host, port, and mount path.
 */
final class ThemeAssetHtmlRewriter
{
    private const ASSET_EXTENSIONS = [
        'avif', 'css', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'png', 'svg',
        'webp', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp4', 'webm',
    ];

    public static function rewrite(string $html): string
    {
        $html = preg_replace_callback(
            '~\b(src|srcset|href|poster|data|xlink:href)(\s*=\s*)([\x22\x27])(/[^\x22\x27]*)\3~i',
            static function (array $match): string {
                $rawValue = html_entity_decode($match[4], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $rewritten = strtolower($match[1]) === 'srcset'
                    ? self::rewriteSrcset($rawValue)
                    : self::rewriteUrl($rawValue);
                return $rewritten === null
                    ? $match[0]
                    : $match[1] . $match[2] . $match[3] . htmlspecialchars($rewritten, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $match[3];
            },
            $html
        ) ?? $html;

        return preg_replace_callback(
            '~url\(\s*([\x22\x27]?)(/[^)\x22\x27]+)\1\s*\)~i',
            static function (array $match): string {
                $rewritten = self::rewriteUrl($match[2]);
                return $rewritten === null ? $match[0] : 'url(' . $match[1] . $rewritten . $match[1] . ')';
            },
            $html
        ) ?? $html;
    }

    private static function rewriteSrcset(string $srcset): ?string
    {
        $changed = false;
        $rewritten = preg_replace_callback(
            '~(^|,\\s*)(/[^,\\s]+)~',
            static function (array $match) use (&$changed): string {
                $url = self::rewriteUrl($match[2]);
                if ($url === null) {
                    return $match[0];
                }
                $changed = true;
                return $match[1] . $url;
            },
            $srcset
        );

        return $changed ? (string) $rewritten : null;
    }

    private static function rewriteUrl(string $url): ?string
    {
        if (str_starts_with($url, '//') || str_contains($url, "\0")) {
            return null;
        }

        $parts = preg_split('/([?#])/', $url, 2, PREG_SPLIT_DELIM_CAPTURE);
        $path = (string) ($parts[0] ?? '');
        $suffix = isset($parts[1]) ? $parts[1] . (string) ($parts[2] ?? '') : '';
        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, self::ASSET_EXTENSIONS, true)) {
            return null;
        }

        try {
            return ThemeAssetUrl::url($path) . $suffix;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
