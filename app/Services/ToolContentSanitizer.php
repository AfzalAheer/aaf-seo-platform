<?php

declare(strict_types=1);

namespace App\Services;

/** Allowlist-based sanitizer for administrator-authored tool help content. */
final class ToolContentSanitizer
{
    private const ALLOWED_TAGS = ['p','br','strong','b','em','i','ul','ol','li','h2','h3','h4','a','code','pre','blockquote'];

    public static function sanitize(string $html): string
    {
        if (!class_exists(\DOMDocument::class)) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="aaf-tool-content">' . $html . '</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (!$loaded || !$document->getElementsByTagName('div')->item(0) instanceof \DOMElement) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $root = $document->getElementsByTagName('div')->item(0);
        $clean = static function (\DOMNode $parent) use (&$clean): void {
            for ($child = $parent->firstChild; $child !== null;) {
                $next = $child->nextSibling;
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                        $parent->removeChild($child);
                        $child = $next;
                        continue;
                    }
                    $href = $tag === 'a' && $child->hasAttribute('href') ? trim($child->getAttribute('href')) : '';
                    while ($child->attributes->length > 0) {
                        $child->removeAttributeNode($child->attributes->item(0));
                    }
                    if ($href !== '' && !preg_match('/[\x00-\x20\x7f\\\\]/', $href) && !str_starts_with($href, '//')) {
                        $scheme = parse_url($href, PHP_URL_SCHEME);
                        if (($scheme === null || in_array(strtolower((string)$scheme), ['http','https','mailto'], true))
                            && ($scheme !== null || str_starts_with($href, '/') || str_starts_with($href, '#'))) {
                            $child->setAttribute('href', $href);
                            $child->setAttribute('rel', 'nofollow noopener noreferrer');
                        }
                    }
                    $clean($child);
                }
                $child = $next;
            }
        };
        $clean($root);
        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }
        return $result;
    }
}
