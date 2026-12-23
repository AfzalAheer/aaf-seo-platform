<?php

/**
 * themes/aaf-pro-grid/templates/blog-index.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Journal</span></nav>
<header class="page-heading container"><p class="eyebrow">AAF Journal</p><h1>Ideas for better digital work.</h1><p>Practical guidance on SEO, accessibility, developer workflows, content operations, and useful online tools.</p></header>
<section class="section" style="padding-top:0"><div class="container post-list">
  <article><time datetime="2026-12-01">December 1, 2026 · 7 min read</time><h2><a href="/blog-post">The practical guide to useful on-page SEO</a></h2><p>A repeatable process for aligning intent, metadata, structure, crawlability, and real visitor value.</p><a class="text-link" href="/blog-post">Read article →</a></article>
  <article><time datetime="2026-11-18">November 18, 2026 · 5 min read</time><h2><a href="/blog-post">Choosing tools that improve accessibility</a></h2><p>A checklist for selecting software that supports inclusive, resilient, keyboard-operable experiences.</p><a class="text-link" href="/blog-post">Read article →</a></article>
  <article><time datetime="2026-10-30">October 30, 2026 · 6 min read</time><h2><a href="/blog-post">A cleaner approach to content operations</a></h2><p>Small process changes that help distributed teams publish consistently and safely.</p><a class="text-link" href="/blog-post">Read article →</a></article>
</div></section>
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Blog index</span></aside>
HTML;
$schema=['@context' => 'https://schema.org','@type' => 'CollectionPage','name' => 'AAF Journal','description' => 'Guidance on SEO, accessibility, developer workflows, and digital publishing'];
echo aaf_pro_grid_layout($title??'Journal',$content,'Read practical AAF articles on SEO, accessibility, development, and content operations.', $schema);
