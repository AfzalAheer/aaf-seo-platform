<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'AAF Platform') ?></title>
  <link rel="stylesheet" href="/themes/aaf-default/assets/theme.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header"><a class="brand" href="/">AAF Platform</a></header>
  <main id="main" tabindex="-1">
    <section class="hero"><h1>Fast, accessible tools</h1><p>Simple utilities for everyday work.</p></section>
  </main>
  <?= $a11yToolbar ?? '' ?>
  <script src="/themes/aaf-default/assets/theme.js" defer></script>
</body>
</html>
