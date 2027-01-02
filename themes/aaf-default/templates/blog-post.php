<?php

declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$published = (string)($post['published_at'] ?: ($post['created_at'] ?? ''));
$dateLabel = $published !== '' ? date('F j, Y', strtotime($published . ' UTC')) : '';
$featureImage = trim((string)($post['featured_image'] ?? ''));
$imageMarkup = '';
if ($featureImage !== '' && ((str_starts_with($featureImage, '/') && !str_starts_with($featureImage, '//'))
    || (filter_var($featureImage, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($featureImage, PHP_URL_SCHEME)), ['https','http'], true)))) {
    $imageMarkup = '<figure class="journal-featured-image"><img src="' . $e($featureImage) . '" alt="' . $e($post['featured_alt'] ?: $post['title']) . '" fetchpriority="high"></figure>';
}
$tocMarkup = '';
if (!empty($tocItems)) {
    $tocMarkup = '<nav class="article-toc" aria-label="Table of contents"><strong>In this article</strong><ol>';
    foreach ($tocItems as $item) $tocMarkup .= '<li><a href="#' . $e($item['id']) . '">' . $e($item['title']) . '</a></li>';
    $tocMarkup .= '</ol></nav>';
}
$tagsMarkup = '';
if (!empty($tags)) {
    $tagsMarkup = '<div class="article-tags" aria-label="Article tags">';
    foreach ($tags as $tag) $tagsMarkup .= '<span>' . $e($tag['name']) . '</span>';
    $tagsMarkup .= '</div>';
}
$relatedMarkup = '';
if (!empty($relatedPosts)) {
    $relatedMarkup = '<section class="related-articles container"><h2>Related articles</h2><div class="related-articles-grid">';
    foreach ($relatedPosts as $related) $relatedMarkup .= '<a class="related-article-card" href="/blog-post?slug=' . rawurlencode((string)$related['slug']) . '"><strong>' . $e($related['title']) . '</strong><span>' . $e($related['excerpt'] ?? '') . '</span></a>';
    $relatedMarkup .= '</div></section>';
}
$shareUrl = rawurlencode((string)($canonical ?? aaf_base_url() . '/blog-post?slug=' . rawurlencode((string)$post['slug'])));
$shareTitle = rawurlencode((string)$post['title']);
$authorName = trim((string)($post['author_name'] ?? '')) ?: 'SeoXTools Editorial';
$authorBlock = '<section class="article-author-card" aria-label="About the author"><div class="author-avatar-fallback" aria-hidden="true">SX</div><p class="eyebrow">About the author</p><h2>' . $e($authorName) . '</h2><p class="author-role">SeoXTools Editorial</p><p>Practical guidance for accessible, useful and search-ready websites.</p><div class="share-toolbar" aria-label="Share this article"><a href="https://www.facebook.com/sharer/sharer.php?u=' . $shareUrl . '" target="_blank" rel="noopener noreferrer">Facebook</a><a href="https://twitter.com/intent/tweet?url=' . $shareUrl . '&amp;text=' . $shareTitle . '" target="_blank" rel="noopener noreferrer">Share on X</a><a href="https://wa.me/?text=' . $shareTitle . '%20' . $shareUrl . '" target="_blank" rel="noopener noreferrer">WhatsApp</a></div></section>';
$content = '<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/blog">Journal</a><span>/</span><span aria-current="page">' . $e($post['title']) . '</span></nav>'
    . '<article class="journal-article container"><header class="article-header"><p class="eyebrow">' . $e($post['category_name'] ?? 'Journal') . '</p><h1>' . $e($post['title']) . '</h1><p class="article-meta">' . $e($dateLabel) . ' · ' . (int)$readingMinutes . ' min read · By ' . $e($authorName) . '</p>'
    . (!empty($post['excerpt']) ? '<p class="article-lead">' . $e($post['excerpt']) . '</p>' : '') . '</header>'
    . $imageMarkup . $tocMarkup . '<div class="article-body">' . $contentHtml . '</div>' . $tagsMarkup . '</article>'
    . $authorBlock . $relatedMarkup . (string)($communityMarkup ?? '')
    . '<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Article</span></aside>';
echo aaf_default_layout($title ?? (string)$post['title'], $content, $description ?? '', $schema ?? [], $meta ?? []);
