<?php

/**
 * themes/aaf-pro-grid/templates/user-dashboard.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Dashboard</span></nav>
<header class="page-heading container"><p class="eyebrow">Your account</p><h1>Workspace dashboard</h1><p>Manage favorites, tool history, two-factor security, and active sessions.</p></header>
<div class="container dashboard-grid">
  <section class="dashboard-main">
    <article class="dashboard-panel">
      <h2>Favorite tools</h2>
      <ul class="account-list">
        <li><a href="/tools/meta-tag-generator">Meta Tag Generator</a><span class="status">SEO</span></li>
        <li><a href="/tools/word-counter">Word Counter</a><span class="status">Text</span></li>
        <li><a href="/tools/json-formatter">JSON Formatter</a><span class="status">Developer</span></li>
      </ul>
    </article>
    <article class="dashboard-panel">
      <h2>Recent history</h2>
      <div class="table-wrap">
        <table><thead><tr><th>Tool</th><th>Used</th><th>Status</th></tr></thead><tbody><tr><td>Meta Tag Generator</td><td>Today</td><td>Completed</td></tr><tr><td>JSON Formatter</td><td>Yesterday</td><td>Completed</td></tr><tr><td>Word Counter</td><td>2 days ago</td><td>Completed</td></tr></tbody></table>
      </div>
    </article>
  </section>
  <aside class="dashboard-side">
    <article class="dashboard-panel">
      <h2>Two-factor authentication</h2>
      <p>Add an authenticator app to protect account sign-in.</p>
      <form action="/account/2fa/setup" method="get"><button class="button" type="submit">Set up 2FA</button></form>
    </article>
    <article class="dashboard-panel">
      <h2>Active sessions</h2>
      <ul class="account-list">
        <li><span>Current browser</span><strong>Active</strong></li>
        <li><span>Mobile session</span><button class="link-button" type="button">Revoke</button></li>
      </ul>
    </article>
  </aside>
</div>
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Account</span></aside>
HTML;
$schema=['@context' => 'https://schema.org','@type' => 'ProfilePage','name' => 'AAF Pro Grid User Dashboard'];
echo aaf_pro_grid_layout($title??'Dashboard',$content,'Manage favorites, tool history, 2FA, and active sessions.', $schema);
