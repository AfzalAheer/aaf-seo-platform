<?php

/**
 * themes/aaf-pro-grid/templates/category.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$content = <<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/tools">Tools</a><span>/</span><span aria-current="page">SEO</span></nav>
<header class="page-heading container">
  <p class="eyebrow">Tool category</p>
  <h1>SEO tools</h1>
  <p>Generate, audit, and organize metadata and crawl infrastructure for search-ready pages.</p>
</header>
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="tool-grid">
      <article class="tool-card"><div class="tool-icon">SEO</div><h2><a href="/tools/meta-tag-generator">Meta Tag Generator</a></h2><p>Create title and description markup.</p><a class="text-link" href="/tools/meta-tag-generator">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">KD</div><h2><a href="/tools/keyword-density">Keyword Density</a></h2><p>Inspect phrase frequency and density.</p><a class="text-link" href="/tools/keyword-density">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">ROB</div><h2><a href="/tools/robots-txt-generator">Robots.txt Generator</a></h2><p>Create crawler directives safely.</p><a class="text-link" href="/tools/robots-txt-generator">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">XML</div><h2><a href="/tools/sitemap-builder">Sitemap Builder</a></h2><p>Build a standards-aligned URL list.</p><a class="text-link" href="/tools/sitemap-builder">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">SLUG</div><h2><a href="/tools/slug-generator">Slug Generator</a></h2><p>Convert titles into clean slugs.</p><a class="text-link" href="/tools/slug-generator">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">SERP</div><h2><a href="/tools/serp-preview">SERP Preview</a></h2><p>Preview search result presentation.</p><a class="text-link" href="/tools/serp-preview">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">301</div><h2><a href="/tools/redirect-generator">Redirect Generator</a></h2><p>Generate permanent or temporary redirect rules.</p><a class="text-link" href="/tools/redirect-generator">Open tool →</a></article>
      <article class="tool-card"><div class="tool-icon">CAN</div><h2><a href="/tools/canonical-url-generator">Canonical URL Generator</a></h2><p>Create canonical link markup.</p><a class="text-link" href="/tools/canonical-url-generator">Open tool →</a></article>
    </div>
  </div>
</section>
<section class="section alt"><div class="container"><header class="section-heading"><div><p class="eyebrow">Editorial guidance</p><h2>Using SEO tools responsibly</h2></div></header><div class="grid-2"><p>Tools provide fast implementation assistance, not a guarantee of rankings. Validate content intent, technical crawlability, and search-provider policy before publishing.</p><p>Keep page titles and descriptions accurate and unique. Canonical and redirect declarations should be reviewed alongside routing and sitemap configuration.</p></div></div></section>
HTML;
$schema = ['@context' => 'https://schema.org','@type' => 'CollectionPage','name'=>'SEO Tools','description'=>'SEO utilities for metadata, crawl, and redirect workflows'];
echo aaf_pro_grid_layout($title ?? 'SEO Tools', $content, 'Explore AAF SEO tools for metadata, redirects, sitemap, and crawler workflows.', $schema);
