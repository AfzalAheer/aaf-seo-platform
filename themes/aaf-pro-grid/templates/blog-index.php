<?php
declare(strict_types=1); require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<header class="page-heading"><p class="eyebrow">AAF Journal</p><h1>Ideas for better work</h1><p>Practical guides on tools, SEO, development, and accessibility.</p></header>
<section class="post-list"><article><time datetime="2026-12-01">December 1, 2026</time><h2><a href="/blog-post">The practical guide to useful on-page SEO</a></h2><p>Turn technical SEO recommendations into an effective, repeatable workflow.</p></article><article><time datetime="2026-11-18">November 18, 2026</time><h2><a href="/blog-post">Choosing tools that improve accessibility</a></h2><p>What to consider when selecting software for inclusive teams.</p></article><article><time datetime="2026-10-30">October 30, 2026</time><h2><a href="/blog-post">A cleaner approach to content operations</a></h2><p>Small process changes that help distributed teams publish consistently.</p></article></section>
HTML;
echo aaf_pro_grid_layout($title??'Blog',$content,'Guides on SEO, accessibility, development, and digital publishing.');
