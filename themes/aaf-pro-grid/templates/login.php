<?php
 declare(strict_types=1); require_once __DIR__.'/layout.php';
 $csrf = htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
 $flash = $_SESSION['_flash_error'] ?? '';
 unset($_SESSION['_flash_error']);
 $content = '<section class="auth-shell"><div class="auth-card"><header><p class="eyebrow">Secure account access</p><h1>Welcome back</h1><p>Sign in to AAF Pro Grid.</p></header>';
 $content .= $flash !== '' ? '<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>' : '';
 $content .= '<form action="/auth/login" method="post" novalidate><input type="hidden" name="_csrf" value="'.$csrf.'"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" required><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" minlength="12" required><div class="auth-actions"><button type="submit">Sign in</button><a href="/password/reset">Forgot password?</a></div></form><p>New to AAF Pro Grid? <a href="/register">Create an account</a></p></div></section>';
 echo aaf_pro_grid_layout($title ?? 'Login', $content, 'Sign in to your AAF Pro Grid account.');
