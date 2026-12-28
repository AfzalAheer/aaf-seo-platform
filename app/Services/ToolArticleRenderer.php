<?php

declare(strict_types=1);

namespace App\Services;

/** Safe public rendering for administrator-authored tool articles. */
final class ToolArticleRenderer
{
    public static function render(string $html): string
    {
        $clean = ToolContentSanitizer::sanitize($html);
        return (string) preg_replace_callback('/<img\\b([^>]*)>/i', static function (array $match): string {
            $attributes = preg_replace('/\\s(?:loading|decoding)=(?:"[^"]*"|\\\'[^\\\']*\\\')/i', '', $match[1]) ?? $match[1];
            return '<img' . $attributes . ' loading="lazy" decoding="async">';
        }, $clean);
    }
}
