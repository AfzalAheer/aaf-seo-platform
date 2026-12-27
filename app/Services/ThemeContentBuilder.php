<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class ThemeContentBuilder
{
    private const TYPES = ['notice', 'feature_grid', 'bullet_list', 'call_to_action'];

    /** @return list<array<string,mixed>> */
    public function sanitize(mixed $sections): array
    {
        if (!is_array($sections) || !array_is_list($sections) || count($sections) > 12) {
            throw new InvalidArgumentException('Provide a JSON array containing no more than 12 sections.');
        }
        $safe = [];
        foreach ($sections as $section) {
            if (!is_array($section) || !in_array((string)($section['type'] ?? ''), self::TYPES, true)) {
                throw new InvalidArgumentException('Each section must use a supported section type.');
            }
            $type = (string) $section['type'];
            $title = $this->plainText($section['title'] ?? '', 120);
            $body = $this->plainText($section['body'] ?? '', 1200);
            if ($title === '') {
                throw new InvalidArgumentException('Every section requires a title.');
            }
            $items = $section['items'] ?? [];
            if (!is_array($items) || count($items) > 8) {
                throw new InvalidArgumentException('A section may contain up to eight list items.');
            }
            $safeItems = [];
            foreach ($items as $item) {
                $item = $this->plainText($item, 120);
                if ($item !== '') $safeItems[] = $item;
            }
            $ctaLabel = $this->plainText($section['cta_label'] ?? '', 60);
            $ctaUrl = $this->safeUrl($section['cta_url'] ?? '');
            if ($type === 'call_to_action' && ($ctaLabel === '' || $ctaUrl === null)) {
                throw new InvalidArgumentException('Call-to-action sections require a label and a safe URL.');
            }
            $safe[] = [
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'items' => $safeItems,
                'cta_label' => $ctaLabel,
                'cta_url' => $ctaUrl,
            ];
        }
        return $safe;
    }

    /** @param list<array<string,mixed>> $sections */
    public function render(array $sections): string
    {
        $html = '';
        foreach ($this->sanitize($sections) as $section) {
            $type = htmlspecialchars((string)$section['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $title = htmlspecialchars((string)$section['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $body = htmlspecialchars((string)$section['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= '<section class="section builder-section builder-section--' . $type . '"><div class="container">';
            $html .= '<h2>' . $title . '</h2>';
            if ($body !== '') $html .= '<p>' . nl2br($body, false) . '</p>';
            if ($section['items'] !== []) {
                $html .= '<ul class="builder-list">';
                foreach ($section['items'] as $item) {
                    $html .= '<li>' . htmlspecialchars((string)$item, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
                }
                $html .= '</ul>';
            }
            if ($section['cta_url'] !== null) {
                $html .= '<p><a class="button" href="' . htmlspecialchars((string)$section['cta_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
                    . htmlspecialchars((string)$section['cta_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a></p>';
            }
            $html .= '</div></section>';
        }
        return $html;
    }

    private function plainText(mixed $value, int $maxLength): string
    {
        if (!is_string($value) && !is_numeric($value)) return '';
        $value = trim(strip_tags((string)$value));
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    private function safeUrl(mixed $value): ?string
    {
        $url = trim((string)$value);
        if ($url === '' || preg_match('/[\r\n]/', $url)) return null;
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return $url;
        $parts = parse_url($url);
        if (is_array($parts) && strtolower((string)($parts['scheme'] ?? '')) === 'https' && !empty($parts['host'])) {
            return $url;
        }
        return null;
    }
}
