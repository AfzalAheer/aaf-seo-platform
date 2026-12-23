<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'AAF Tools') ?></title>
  <link rel="stylesheet" href="/themes/aaf-pro-grid/assets/theme.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="topbar"><a href="/">AAF Pro Grid</a></header>
  <main id="main" tabindex="-1"><h1>Tool directory</h1><div class="tool-grid"><article>Explore tools</article></div></main>
  <?= $a11yToolbar ?? '' ?>
  <script src="/themes/aaf-pro-grid/assets/theme.js" defer></script>
</body>
</html>
