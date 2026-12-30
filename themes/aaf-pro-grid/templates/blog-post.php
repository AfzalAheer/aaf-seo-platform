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

<?php
$authorAvatar = trim((string) (getenv('AAF_AUTHOR_AVATAR_URL') ?: ''));
$authorAvatarSafe = ($authorAvatar !== '' && (str_starts_with($authorAvatar, '/') && !str_starts_with($authorAvatar, '//') || filter_var($authorAvatar, FILTER_VALIDATE_URL) !== false && strtolower((string) parse_url($authorAvatar, PHP_URL_SCHEME)) === 'https'))
    ? htmlspecialchars($authorAvatar, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
$shareUrl = htmlspecialchars((string) (aaf_base_url(ltrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/'))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$shareLink = rawurlencode(htmlspecialchars_decode($shareUrl, ENT_QUOTES));
$shareTitle = rawurlencode('The practical guide to useful on-page SEO');
?>
<section class="article-author-card" aria-labelledby="article-author-heading">
  <?php if ($authorAvatarSafe !== ''): ?><img class="author-avatar" src="<?= $authorAvatarSafe ?>" alt="Muhammad Afzal, author" width="104" height="104" loading="lazy" decoding="async"><?php else: ?><div class="author-avatar-fallback" role="img" aria-label="Muhammad Afzal author avatar">MA</div><?php endif; ?>
  <p class="eyebrow">About the author</p>
  <h2 class="author-name" id="article-author-heading">Muhammad Afzal</h2>
  <p class="author-role">Creator of SeoXTools · AAF Framework</p>
  <p>Building practical, accessible tools and useful resources for the web.</p>
  <div class="share-toolbar" aria-label="Share this article">
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareLink ?>" target="_blank" rel="noopener noreferrer">ⓕ Facebook</a>
    <a href="https://twitter.com/intent/tweet?url=<?= $shareLink ?>&amp;text=<?= $shareTitle ?>" target="_blank" rel="noopener noreferrer">𝕏 Share</a>
    <a href="https://wa.me/?text=<?= $shareTitle ?>%20<?= $shareLink ?>" target="_blank" rel="noopener noreferrer">◉ WhatsApp</a>
  </div>
</section>
<section class="community-panel" aria-labelledby="article-community-heading">
  <p class="eyebrow">Community</p>
  <h2 id="article-community-heading">Join the conversation</h2>
  <p>Have a question or a useful perspective? Send feedback to the SeoXTools team.</p>
  <a class="button secondary" href="/contact">Send feedback</a>
</section>

</article>
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Article</span></aside>
HTML;
$schema=['@context' => 'https://schema.org','@type' => 'Article','headline' => 'The practical guide to useful on-page SEO','datePublished' => '2026-12-01','author' => ['@type' => 'Organization','name' => 'AAF Pro Grid'],'publisher' => ['@type' => 'Organization','name' => 'AAF Pro Grid']];
echo aaf_pro_grid_layout($title??'The practical guide to useful on-page SEO',$content,'A practical on-page SEO process for clear, useful, search-ready pages.', $schema);
