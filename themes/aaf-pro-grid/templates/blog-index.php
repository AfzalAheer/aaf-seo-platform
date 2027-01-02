<?php

declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cards = '';
foreach (($posts ?? []) as $post) {
    $slug = (string)($post['slug'] ?? '');
    $image = trim((string)($post['featured_image'] ?? ''));
    $imageSafe = '';
    if ($image !== '' && ((str_starts_with($image, '/') && !str_starts_with($image, '//'))
        || (filter_var($image, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($image, PHP_URL_SCHEME)), ['https','http'], true)))) $imageSafe = $image;
    $published = (string)($post['published_at'] ?: ($post['created_at'] ?? ''));
    $dateLabel = $published !== '' ? date('M j, Y', strtotime($published . ' UTC')) : '';
    $cards .= '<article class="journal-card">';
    if ($imageSafe !== '') $cards .= '<a class="journal-card-image" href="/blog-post?slug=' . rawurlencode($slug) . '"><img src="' . $e($imageSafe) . '" alt="' . $e($post['featured_alt'] ?: $post['title']) . '" loading="lazy" decoding="async"></a>';
    $cards .= '<div class="journal-card-content">';
    if (!empty($post['category_name'])) $cards .= '<span class="journal-category">' . $e($post['category_name']) . '</span>';
    $cards .= '<p class="journal-date">' . $e($dateLabel) . '</p><h2><a href="/blog-post?slug=' . rawurlencode($slug) . '">' . $e($post['title']) . '</a></h2>';
    $cards .= '<p>' . $e($post['excerpt'] ?? '') . '</p><a class="text-link" href="/blog-post?slug=' . rawurlencode($slug) . '">Read article <span aria-hidden="true">→</span></a></div></article>';
}
if ($cards === '') $cards = '<div class="journal-empty"><h2>New articles are on the way</h2><p>Our editorial team is preparing practical guides and resources.</p></div>';
$pagination = '';
if (($totalPages ?? 1) > 1) {
    $pagination = '<nav class="journal-pagination" aria-label="Blog pages">';
    if (($page ?? 1) > 1) $pagination .= '<a href="/blog?page=' . ((int)$page - 1) . '">Previous</a>';
    $pagination .= '<span>Page ' . (int)$page . ' of ' . (int)$totalPages . '</span>';
    if (($page ?? 1) < ($totalPages ?? 1)) $pagination .= '<a href="/blog?page=' . ((int)$page + 1) . '">Next</a>';
    $pagination .= '</nav>';
}
$content = '<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Journal</span></nav>'
    . '<header class="page-heading container"><p class="eyebrow">SeoXTools Journal</p><h1>Ideas for better digital work.</h1><p><a href="/feed.xml" rel="alternate" type="application/rss+xml">RSS feed</a></p><p>' . $e($description) . '</p></header>'
    . '<section class="section journal-section"><div class="container journal-grid">' . $cards . '</div><div class="container">' . $pagination . '</div></section>'
    . '<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Journal</span></aside>';
$schema['blogPostCount'] = (int)($total ?? 0);
echo aaf_default_layout($title ?? 'Journal', $content, $description ?? 'Practical guidance for better digital work.', $schema ?? [], $meta ?? []);
