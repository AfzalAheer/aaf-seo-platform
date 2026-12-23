<?php
declare(strict_types=1); require_once __DIR__.'/layout.php';
$content=<<<'HTML'
<section class="auth-shell"><form class="auth-card" action="/auth/register" method="post"><h1>Create your account</h1><p>Save favorites and track your tool activity.</p><label for="name">Name</label><input id="name" name="name" autocomplete="name" required><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required><label for="password">Password</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required><label class="check"><input name="terms" type="checkbox" required> I agree to the terms and privacy policy.</label><button type="submit">Create account</button><p>Already have an account? <a href="/login">Sign in</a></p></form></section>
HTML;
echo aaf_pro_grid_layout($title??'Register',$content,'Create an AAF Pro Grid account.');
