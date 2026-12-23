<?php
declare(strict_types=1); require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<section class="auth-shell"><form class="auth-card" action="/auth/login" method="post"><h1>Welcome back</h1><p>Sign in to your AAF account.</p><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required><button type="submit">Sign in</button><p><a href="/password/reset">Forgot password?</a></p><p>New here? <a href="/register">Create an account</a></p></form></section>
HTML;
echo aaf_pro_grid_layout($title??'Login',$content,'Sign in to your AAF Pro Grid account.');
