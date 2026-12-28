<?php

declare(strict_types=1);

namespace App\Services;

/** Safe public rendering for administrator-authored tool articles. */
final class ToolArticleRenderer
{
    public static function render(string $html): string
    {
        $clean = ToolContentSanitizer::sanitize($html);
        if (!class_exists(\DOMDocument::class)) {
            return (string) preg_replace('/<img(?=\\s)/i', '<img loading="lazy" decoding="async"', $clean);
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $doc->loadHTML('<?xml encoding="UTF-8"><div id="aaf-render-root">'.$clean.'</div>', LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $loaded ? $doc->getElementById('aaf-render-root') : null;
        if (!$root instanceof \DOMElement) return '';
        foreach ($root->getElementsByTagName('img') as $image) {
            $image->setAttribute('loading', 'lazy');
            $image->setAttribute('decoding', 'async');
        }
        $result = '';
        foreach ($root->childNodes as $child) $result .= $doc->saveHTML($child);
        return $result;
    }
}
