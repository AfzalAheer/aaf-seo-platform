<?php

/**
 * themes/aaf-pro-grid/templates/blog-post.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/blog">Journal</a><span>/</span><span aria-current="page">On-page SEO</span></nav>
<header class="article-header">
  <p class="eyebrow">Search &amp; content</p>
  <h1>The practical guide to useful on-page SEO</h1>
  <p class="article-meta">December 1, 2026 · 7 minute read · Reviewed for clarity</p>
</header>
<article class="article">
  <p class="lead">Useful on-page SEO is less about chasing every possible signal and more about making each page clear, credible, accessible, and easy to use.</p>
  <h2 id="intent">Start with search intent</h2>
  <p>Before drafting, identify the task a visitor is trying to complete. Compare that intent with the page's content and actions, then remove elements that distract from the primary outcome.</p>
  <h2 id="elements">Make page elements match</h2>
  <p>Titles, descriptions, headings, navigation, and internal links should describe the same subject. Natural language is usually more resilient than repeated exact-match phrases.</p>
  <h2 id="structure">Structure for scanning and access</h2>
  <p>Use meaningful headings, short paragraphs, descriptive link text, image alternatives, and clear form labels. A page that is easier for people to navigate is also easier for systems to understand.</p>
  <h2 id="measure">Measure and refine</h2>
  <p>Track impressions, engagement, and conversions in context. Search visibility alone does not establish whether a page serves its audience successfully.</p>
  <h2 id="review">Review regularly</h2>
  <p>After publication, verify rendering, canonical declarations, crawlability, redirect behavior, and mobile presentation. Build a review schedule around meaningful content and traffic changes.</p>

</article>
{{AUTHOR_BLOCK}}
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Article</span></aside>
HTML;

$authorAvatar = '/themes/aaf-pro-grid/assets/images/author-muhammad-afzal.svg';
$authorAvatarSafe = htmlspecialchars($authorAvatar, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$authorAvatarMarkup = $authorAvatarSafe !== '' ? '<img class="author-avatar" src="' . $authorAvatarSafe . '" alt="Muhammad Afzal, author" width="104" height="104" loading="lazy" decoding="async">' : '<div class="author-avatar-fallback" role="img" aria-label="Muhammad Afzal author avatar">MA</div>';
$sharePath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$shareBase = rtrim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), '/');
if ($shareBase === '') { $shareScheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http'; $shareBase = $shareScheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'); }
$shareUrl = rawurlencode($shareBase . $sharePath);
$shareTitle = rawurlencode('The practical guide to useful on-page SEO');
$authorBlock = str_replace(['{{AUTHOR_AVATAR}}', '{{SHARE_URL}}', '{{SHARE_TITLE}}'], [$authorAvatarMarkup, $shareUrl, $shareTitle], "<section class=\"article-author-card\" aria-labelledby=\"article-author-heading\">\n  {{AUTHOR_AVATAR}}\n  <p class=\"eyebrow\">About the author</p>\n  <h2 class=\"author-name\" id=\"article-author-heading\">Muhammad Afzal</h2>\n  <p class=\"author-role\">Creator of SeoXTools · AAF Framework</p>\n  <p>Building practical, accessible tools and useful resources for the web.</p>\n  <div class=\"share-toolbar\" aria-label=\"Share this page\">\n    <a href=\"https://www.facebook.com/sharer/sharer.php?u={{SHARE_URL}}\" target=\"_blank\" rel=\"noopener noreferrer\">ⓕ Facebook</a>\n    <a href=\"https://twitter.com/intent/tweet?url={{SHARE_URL}}&amp;text={{SHARE_TITLE}}\" target=\"_blank\" rel=\"noopener noreferrer\">𝕏 Share</a>\n    <a href=\"https://wa.me/?text={{SHARE_TITLE}}%20{{SHARE_URL}}\" target=\"_blank\" rel=\"noopener noreferrer\">◉ WhatsApp</a>\n  </div>\n</section>\n<section class=\"community-panel\" aria-labelledby=\"article-author-heading-community\">\n  <p class=\"eyebrow\">Community</p>\n  <h2 id=\"article-author-heading-community\">Community comments</h2>\n  <p>Comments are moderated before publication. Share a question or suggestion with the SeoXTools team.</p>\n  <a class=\"button secondary\" href=\"/contact\">Send feedback</a>\n</section>");
$content = str_replace('{{AUTHOR_BLOCK}}', $authorBlock, $content);
$authorBlock = preg_replace('~<section class="community-panel".*?</section>~s', (string) ($communityMarkup ?? ''), $authorBlock) ?? $authorBlock;
$content = str_replace('{{AUTHOR_BLOCK}}', $authorBlock, $content);
$content = str_replace('{{COMMUNITY_SECTION}}', (string) ($communityMarkup ?? ''), $content);

$schema=['@context' => 'https://schema.org','@type' => 'Article','headline' => 'The practical guide to useful on-page SEO','datePublished' => '2026-12-01','author' => ['@type' => 'Organization','name' => 'AAF Pro Grid'],'publisher' => ['@type' => 'Organization','name' => 'AAF Pro Grid']];
echo aaf_pro_grid_layout($title??'The practical guide to useful on-page SEO',$content,'A practical on-page SEO process for clear, useful, search-ready pages.', $schema);
