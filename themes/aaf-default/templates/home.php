<?php

/**
 * themes/aaf-default/templates/home.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$content = <<<'HTML'
<section class="hero">
  <div class="container hero-inner">
    <div>
      <p class="eyebrow">One workspace · every utility</p>
      <h1 data-i18n="home.hero.title">Find the right online tool in seconds.</h1>
      <p data-i18n="home.hero.subtitle">Run focused SEO, text, developer, image, and calculation tasks without leaving your browser.</p>
      <div class="hero-search-wrap">
        <form class="hero-search" action="/tools" role="search">
          <label class="sr-only" for="tool-search">Search tools</label>
          <input id="tool-search" data-live-tool-search data-i18n="home.search.placeholder" data-i18n-attr="placeholder" type="search" name="q" placeholder="Search 32 professional tools…" autocomplete="off">
          <button type="submit" data-i18n="home.search.button">Explore tools</button>
        </form>
      </div>
    </div>
    <aside class="hero-stat-card">
      <span class="eyebrow">AAF Toolkit</span>
      <strong>32</strong>
      <p>Purpose-built tools across SEO, text, developer, image, and calculator categories.</p>
      <a class="text-link" href="/tools">Browse the full catalog →</a>
    </aside>
  </div>
</section>

<nav class="breadcrumb container" aria-label="Breadcrumb">
  <a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Dashboard</span>
</nav>

<section class="section">
  <div class="container">
    <header class="section-heading">
      <div>
        <p class="eyebrow">Popular now</p>
        <h2 data-i18n="home.featured.title">Featured tools</h2>
        <p data-i18n="home.featured.subtitle">Fast, repeatable utilities for everyday product and marketing work.</p>
      </div>
      <a class="button secondary" href="/tools">View all tools</a>
    </header>
    <div class="tool-grid">
      <!--AAF_POPULAR_TOOLS_START-->
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">SEO</div>
        <h3><a href="/tools/meta-tag-generator">Meta Tag Generator</a></h3>
        <p>Create polished title and description markup for search-ready pages.</p>
        <a class="text-link" href="/tools/meta-tag-generator">Open tool →</a>
      </article>
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">TXT</div>
        <h3><a href="/tools/word-counter">Word Counter</a></h3>
        <p>Measure words, characters, lines, and text volume in real time.</p>
        <a class="text-link" href="/tools/word-counter">Open tool →</a>
      </article>
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">{ }</div>
        <h3><a href="/tools/json-formatter">JSON Formatter</a></h3>
        <p>Validate and format JSON for readable, shareable developer output.</p>
        <a class="text-link" href="/tools/json-formatter">Open tool →</a>
      </article>
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">IMG</div>
        <h3><a href="/tools/image-resizer">Image Resizer</a></h3>
        <p>Resize uploaded graphics while preserving practical aspect ratios.</p>
        <a class="text-link" href="/tools/image-resizer">Open tool →</a>
      </article>
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">REG</div>
        <h3><a href="/tools/regex-tester">Regex Tester</a></h3>
        <p>Test patterns and inspect matches before using them in production.</p>
        <a class="text-link" href="/tools/regex-tester">Open tool →</a>
      </article>
      <article class="tool-card">
        <div class="tool-icon" aria-hidden="true">CAL</div>
        <h3><a href="/tools/loan-calculator">Loan Calculator</a></h3>
        <p>Estimate recurring payments from principal, rate, and term.</p>
        <a class="text-link" href="/tools/loan-calculator">Open tool →</a>
      </article>      <!--AAF_POPULAR_TOOLS_END-->
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <header class="section-heading">
      <div><p class="eyebrow">Browse by intent</p><h2>Tool categories</h2></div>
      <a class="text-link" href="/category/seo">Explore categories →</a>
    </header>
    <div class="category-grid">
      <a class="category-card" href="/category/seo"><span class="category-icon">SEO</span><span><h3>SEO</h3><p>8 tools</p></span></a>
      <a class="category-card" href="/category/text"><span class="category-icon">TXT</span><span><h3>Text</h3><p>7 tools</p></span></a>
      <a class="category-card" href="/category/image"><span class="category-icon">IMG</span><span><h3>Image</h3><p>6 tools</p></span></a>
      <a class="category-card" href="/category/developer"><span class="category-icon">DEV</span><span><h3>Developer</h3><p>6 tools</p></span></a>
      <a class="category-card" href="/category/calculator"><span class="category-icon">CAL</span><span><h3>Calculator</h3><p>5 tools</p></span></a>
      <a class="category-card" href="/tools"><span class="category-icon">ALL</span><span><h3>All tools</h3><p>32 tools</p></span></a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <header class="section-heading">
      <div><p class="eyebrow">From the journal</p><h2>Latest insights</h2></div>
      <a class="button secondary" href="/blog">View journal</a>
    </header>
    <div class="post-grid">
      <article class="post-card">
        <time datetime="2026-12-01">December 1, 2026</time>
        <h3><a href="/blog-post">The practical guide to useful on-page SEO</a></h3>
        <p>Turn search guidance into a clear, repeatable content workflow.</p>
      </article>
      <article class="post-card">
        <time datetime="2026-11-18">November 18, 2026</time>
        <h3><a href="/blog-post">Choosing tools that improve accessibility</a></h3>
        <p>A practical checklist for inclusive software teams.</p>
      </article>
      <article class="post-card">
        <time datetime="2026-10-30">October 30, 2026</time>
        <h3><a href="/blog-post">A cleaner approach to content operations</a></h3>
        <p>Small process changes that help distributed teams publish consistently.</p>
      </article>
    </div>
  </div>
</section>
HTML;
$themeBasePath = dirname(__DIR__, 3);
$activeThemeFile = $themeBasePath . '/storage/active-theme';
$storedActiveThemeSlug = is_file($activeThemeFile) ? trim((string) file_get_contents($activeThemeFile)) : basename(dirname(__DIR__, 2));
$activeThemeSlug = isset($GLOBALS['AAF_THEME_PREVIEW_SLUG']) ? (string) $GLOBALS['AAF_THEME_PREVIEW_SLUG'] : $storedActiveThemeSlug;
$themeSettingsPath = $themeBasePath . '/themes/' . (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $activeThemeSlug) ? $activeThemeSlug : basename(dirname(__DIR__, 2))) . '/theme-settings.json';
if (!is_file($themeSettingsPath) && $activeThemeSlug === $storedActiveThemeSlug) $themeSettingsPath = $themeBasePath . '/storage/theme-settings.json';
$themeSettings = is_file($themeSettingsPath) ? json_decode((string) file_get_contents($themeSettingsPath), true) : [];
$themeSections = is_array($themeSettings) && is_array($themeSettings['sections'] ?? null) ? $themeSettings['sections'] : [];
if (is_array($themeSettings)) {
    $themeManagerForHome = new \AAF\Theme\ThemeManager($themeBasePath . '/themes', $themeBasePath . '/storage/theme-backups');
    $themeSettings = $themeManagerForHome->sanitizeSettings($themeSettings);

    if ($themeSettings['popular_tools'] !== []) {
        $popularRows = [];
        if (isset($pdo) && $pdo instanceof \PDO) {
            try {
                $placeholders = implode(',', array_fill(0, count($themeSettings['popular_tools']), '?'));
                $popularQuery = $pdo->prepare(
                    'SELECT t.slug, t.name, t.icon, t.meta_description
                     FROM tools t
                     INNER JOIN tool_categories c ON c.id = t.category_id
                     WHERE t.slug IN (' . $placeholders . ')
                       AND t.is_active = 1 AND t.maintenance_mode = 0 AND c.is_active = 1'
                );
                $popularQuery->execute($themeSettings['popular_tools']);
                foreach ($popularQuery->fetchAll(\PDO::FETCH_ASSOC) as $popularRow) {
                    $popularRows[(string) $popularRow['slug']] = $popularRow;
                }
            } catch (\Throwable $exception) {
                error_log('[AAF theme popular tools] ' . $exception->getMessage());
            }
        }
        $popularToolsMarkup = '';
        foreach ($themeSettings['popular_tools'] as $popularSlug) {
            if (!isset($popularRows[$popularSlug])) continue;
            $popularRow = $popularRows[$popularSlug];
            $toolSlug = rawurlencode($popularSlug);
            $toolName = htmlspecialchars((string) $popularRow['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $toolIcon = htmlspecialchars(trim((string) ($popularRow['icon'] ?? '')) ?: 'TOOL', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $toolDescription = trim((string) ($popularRow['meta_description'] ?? ''));
            if ($toolDescription === '') $toolDescription = 'Open ' . (string) $popularRow['name'] . ' and start working.';
            $toolDescription = htmlspecialchars($toolDescription, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $toolUrl = '/tools/' . $toolSlug;
            $popularToolsMarkup .= '<article class="tool-card"><div class="tool-icon" aria-hidden="true">' . $toolIcon . '</div>'
                . '<h3><a href="' . $toolUrl . '">' . $toolName . '</a></h3><p>' . $toolDescription . '</p>'
                . '<a class="text-link" href="' . $toolUrl . '">Open tool →</a></article>';
        }
        if ($popularToolsMarkup === '') {
            $popularToolsMarkup = '<p class="empty-state">Your selected popular tools are not currently available.</p>';
        }
        $content = preg_replace(
            '/<!--AAF_POPULAR_TOOLS_START-->.*?<!--AAF_POPULAR_TOOLS_END-->/s',
            $popularToolsMarkup,
            $content,
            1
        ) ?? $content;
    }

    if (!$themeSettings['show_home_search']) {
        $content = preg_replace('#<div class="hero-search-wrap">.*?</div>#s', '', $content, 1) ?? $content;
    }
    if (!$themeSettings['show_browse_more']) {
        $content = str_replace('Browse the full catalog →', '', $content);
        $content = str_replace('View all tools', '', $content);
    }
}
if ($themeSections !== []) {
    try {
        $content .= (new \App\Services\ThemeContentBuilder())->render($themeSections);
    } catch (\Throwable $exception) {
        error_log('[AAF theme builder] ' . $exception->getMessage());
    }
}
$siteName = trim((string) ($siteSettings['site_name'] ?? '')) ?: 'AAF Platform';
$siteTitle = trim((string) ($siteSettings['title'] ?? '')) ?: (string) ($title ?? 'Home');
$siteDescription = trim((string) ($siteSettings['description'] ?? ''))
    ?: $siteName . ' offers accessible online SEO, text, developer, image, and calculator tools.';
$siteKeywords = trim((string) ($siteSettings['keywords'] ?? ''));
$socialLinks = \App\Services\SiteSettingsRepository::socialLinks(is_array($siteSettings ?? null) ? $siteSettings : []);
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebApplication',
    'name' => $siteName,
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Any',
    'description' => $siteDescription,
];
echo aaf_default_layout($siteTitle, $content, $siteDescription, $schema, [
    'keywords' => $siteKeywords,
    'site_name' => $siteName,
    'social_links' => $socialLinks,
    'email' => (string) ($siteSettings['email'] ?? ''),
    'copyright' => (string) ($siteSettings['copyright'] ?? ''),
    'google_analytics_id' => (string) ($siteSettings['google_analytics_id'] ?? ''),
    'force_https' => (string) ($siteSettings['force_https'] ?? '0'),
    'force_www' => (string) ($siteSettings['force_www'] ?? '0'),
]);
