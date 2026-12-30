<?php

/**
 * themes/aaf-default/templates/tool.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$slug = $toolSlug ?? 'meta-tag-generator';
$content = <<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb">
  <a href="/">Home</a><span aria-hidden="true">/</span><a href="/tools">Tools</a><span aria-hidden="true">/</span><span aria-current="page">Tool</span>
</nav>
<header class="page-heading container">
  <p class="eyebrow">Online utility</p>
  <h1>{{TOOL_TITLE}}</h1>
  <p>{{TOOL_DESCRIPTION}}</p><p class="eyebrow">{{TOOL_CATEGORY}}</p>
</header>
<section class="container tool-layout">
  <div>
    <form id="tool-form" class="tool-form" action="/api/tools/execute" method="post" data-aaf-tool-form>
      <input type="hidden" name="tool" value="{{TOOL_SLUG}}">
      <input type="hidden" name="slug" value="{{TOOL_SLUG}}">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($_SESSION['_aaf_csrf'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <label for="source-text">Primary input</label>
      <textarea id="source-text" name="text" placeholder="Enter text or JSON…" required></textarea>
      <label for="secondary-title">Title or name <span class="sr-only">(optional)</span></label>
      <input id="secondary-title" name="title" type="text" maxlength="255" placeholder="Optional title">
      <label for="secondary-description">Description <span class="sr-only">(optional)</span></label>
      <textarea id="secondary-description" name="description" maxlength="500" placeholder="Optional description"></textarea>
      {{CAPTCHA_WIDGET}}
      <button type="submit"><span class="loading-spinner" aria-hidden="true"></span><span>Run tool</span></button>
    </form>
    <section class="result-panel" aria-live="polite">
      <div class="result-heading">
        <h2>Result</h2>
        <div class="result-actions">
          <button type="button" data-copy-result="#tool-result">Copy</button>
          <button type="button" data-download-result="#tool-result">Download</button>
        </div>
      </div>
      <pre id="tool-result" class="tool-result">Your processed result will appear here.</pre>
    </section>
  </div>
  <aside class="tool-aside">
    <h2>Related tools</h2>
    <a href="/tools/word-counter">Word Counter</a>
    <a href="/tools/json-formatter">JSON Formatter</a>
    <a href="/tools/meta-tag-generator">Meta Tag Generator</a>
    <button class="button secondary" type="button" data-favorite-tool="{{TOOL_SLUG}}" aria-pressed="false">★ Favorite</button>
  </aside>
</section>
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Tool sidebar</span></aside>
<article class="seo-article">
  <h2>About this tool</h2>
  {{TOOL_ABOUT}}
  <p class="eyebrow">How to use this utility</p>
  <h2>Prepare a clear input</h2>
  <p>Choose source values that represent the task you need to complete. For text tools, remove sensitive or confidential content unless your organization has approved processing.</p>
  <h2>Review and validate output</h2>
  <p>Generated content should be reviewed before publishing or automation. Tool output is implementation assistance, not a guarantee of SEO, accessibility, legal, or financial outcomes.</p>
  <h2>Reuse safely</h2>
  <p>Copy or download the result for a human review. Preserve source context and verify integrations when transferring output into another system.</p>

<?php
$authorName = 'Muhammad Afzal';
$authorAvatar = trim((string) (getenv('AAF_AUTHOR_AVATAR_URL') ?: ''));
$authorAvatarSafe = ($authorAvatar !== '' && (str_starts_with($authorAvatar, '/') && !str_starts_with($authorAvatar, '//') || filter_var($authorAvatar, FILTER_VALIDATE_URL) !== false && strtolower((string) parse_url($authorAvatar, PHP_URL_SCHEME)) === 'https'))
    ? htmlspecialchars($authorAvatar, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
$shareUrl = htmlspecialchars((string) (aaf_base_url(ltrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/'))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$shareTitle = rawurlencode($titleText);
$shareLink = rawurlencode(htmlspecialchars_decode($shareUrl, ENT_QUOTES));
?>
<section class="tool-author-card" aria-labelledby="tool-author-heading">
  <?php if ($authorAvatarSafe !== ''): ?><img class="author-avatar" src="<?= $authorAvatarSafe ?>" alt="Muhammad Afzal, author" width="104" height="104" loading="lazy" decoding="async"><?php else: ?><div class="author-avatar-fallback" role="img" aria-label="Muhammad Afzal author avatar">MA</div><?php endif; ?>
  <p class="eyebrow">About the author</p>
  <h2 class="author-name" id="tool-author-heading">Muhammad Afzal</h2>
  <p class="author-role">Creator of SeoXTools · AAF Framework</p>
  <p>Building practical, accessible tools and useful resources for the web.</p>
  <div class="share-toolbar" aria-label="Share this tool">
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareLink ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook">ⓕ Facebook</a>
    <a href="https://twitter.com/intent/tweet?url=<?= $shareLink ?>&amp;text=<?= $shareTitle ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X">𝕏 Share</a>
    <a href="https://wa.me/?text=<?= $shareTitle ?>%20<?= $shareLink ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp">◉ WhatsApp</a>
  </div>
</section>
<section class="community-panel" aria-labelledby="community-heading">
  <p class="eyebrow">Community</p>
  <h2 id="community-heading">Join the discussion</h2>
  <p>Have feedback or an idea to improve this tool? Share it with the team.</p>
  <a class="button secondary" href="/contact">Send feedback</a>
</section>

</article>
HTML;
$record = is_array($toolRecord ?? null) ? $toolRecord : [];
$titleText = trim((string) ($record['meta_title'] ?? '')) ?: (string) ($record['name'] ?? ucwords(str_replace('-', ' ', $slug)));
$description = trim((string) ($record['meta_description'] ?? '')) ?: 'Use the ' . $titleText . ' online utility with AAF Platform.';
$aboutHtml = trim((string) ($record['long_article_html'] ?? ''));
$aboutHtml = $aboutHtml !== ''
    ? \App\Services\ToolArticleRenderer::render($aboutHtml)
    : '<p>Use this utility to complete a focused task, review the output, and validate it before publishing.</p>';
$categoryName = (string) ($record['category_name'] ?? 'Online utility');
$captchaEnabled = (int) ($record['captcha_enabled'] ?? 0) === 1;
$captchaSiteKey = trim((string) (getenv('TURNSTILE_SITE_KEY') ?: ''));
$captchaWidget = '';
if ($captchaEnabled && $captchaSiteKey !== '') {
    $captchaWidget = '<div class="cf-turnstile" data-sitekey="' . htmlspecialchars($captchaSiteKey, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></div>'
        . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
} elseif ($captchaEnabled) {
    $captchaWidget = '<p role="alert">CAPTCHA is temporarily unavailable. Please contact the site administrator.</p>';
}
$content = str_replace(
    ['{{TOOL_TITLE}}', '{{TOOL_SLUG}}', '{{TOOL_DESCRIPTION}}', '{{TOOL_CATEGORY}}', '{{TOOL_ABOUT}}', '{{CAPTCHA_WIDGET}}'],
    [
        htmlspecialchars($titleText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($slug, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($categoryName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        $aboutHtml,
        $captchaWidget,
    ],
    $content
);
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => $titleText,
    'applicationCategory' => 'UtilitiesApplication',
    'operatingSystem' => 'Any',
    'description' => $description,
    'url' => aaf_base_url('tools/' . $slug),
];
echo aaf_default_layout($titleText, $content, $description, $schema, [
    'canonical_url' => (string) ($record['canonical_url'] ?? ''),
    'keywords' => (string) ($record['meta_keywords'] ?? ''),
]);
