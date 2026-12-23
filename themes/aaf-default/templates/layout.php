<?php

declare(strict_types=1);

function aaf_default_layout(string $title, string $content, string $description = ''): string
{
    $title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
    $year = date('Y');
    $mainNav = [
        'Tools' => '/tools',
        'Blog' => '/blog',
        'Login' => '/login',
        'Register' => '/register',
    ];
    $nav = '';
    foreach ($mainNav as $label => $href) {
        $nav .= '<a href="' . $href . '">' . htmlspecialchars($label) . '</a>';
    }
    return <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="$description">
  <title>$title - AAF Platform</title>
  <link rel="stylesheet" href="/themes/aaf-default/assets/theme.css">
  <script src="/themes/aaf-default/assets/theme.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to main content</a>
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="/" aria-label="AAF Platform home">AAF<span>Platform</span></a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">Menu</button>
      <nav id="primary-nav" class="primary-nav" aria-label="Primary navigation">$nav</nav>
    </div>
  </header>
  <aside class="utility-bar" aria-label="Accessibility and display settings">
    <button type="button" data-theme-action="contrast" aria-pressed="false">High contrast</button>
    <button type="button" data-theme-action="font" aria-pressed="false">Large text</button>
    <button type="button" data-theme-action="motion" aria-pressed="false">Reduce motion</button>
    <button type="button" data-theme-action="dark" aria-pressed="false">Dark mode</button>
    <button type="button" data-theme-action="rtl" aria-pressed="false">RTL</button>
  </aside>
  <main id="main" tabindex="-1">$content</main>
  <aside class="ad-slot" aria-label="Advertisement"><span>Advertisement</span></aside>
  <footer class="site-footer">
    <div><strong>AAF Platform</strong><p>Accessible tools and useful resources.</p></div>
    <nav aria-label="Footer navigation"><a href="/privacy">Privacy</a><a href="/terms">Terms</a><a href="/contact">Contact</a></nav>
    <p>&copy; $year AAF Platform</p>
  </footer>
</body>
</html>
HTML;
}
