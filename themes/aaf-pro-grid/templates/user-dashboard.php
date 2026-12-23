<?php
declare(strict_types=1); require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<header class="page-heading"><p class="eyebrow">Your account</p><h1>Dashboard</h1></header>
<div class="dashboard-grid"><section class="dashboard-main">
<section class="panel"><h2>Favorite tools</h2><ul class="account-list"><li><a href="/tools/meta-tag-generator">Meta Tag Generator</a><span>SEO</span></li><li><a href="/tools/word-counter">Word Counter</a><span>Text</span></li></ul></section>
<section class="panel"><h2>Recent history</h2><table><thead><tr><th>Tool</th><th>Used</th><th>Status</th></tr></thead><tbody><tr><td>Meta Tag Generator</td><td>Today</td><td>Completed</td></tr><tr><td>JSON Formatter</td><td>Yesterday</td><td>Completed</td></tr></tbody></table></section>
</section><aside class="dashboard-side">
<section class="panel"><h2>Two-factor authentication</h2><p>Protect sign-in with an authenticator app.</p><form action="/account/2fa/setup" method="post"><button type="submit">Set up 2FA</button></form></section>
<section class="panel"><h2>Active sessions</h2><ul class="account-list"><li><span>Current browser</span><strong>Active</strong></li><li><span>Mobile session</span><button type="button" class="link-button">Revoke</button></li></ul></section>
</aside></div>
HTML;
echo aaf_pro_grid_layout($title??'Dashboard',$content,'Manage favorites, tool history, security, and active sessions.');
