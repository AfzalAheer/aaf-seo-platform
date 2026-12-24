<?php

/**
 * themes/aaf-pro-grid/templates/login.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$csrf=htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$flash=$_SESSION['_flash_error'] ?? '';
unset($_SESSION['_flash_error']);
$content='
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Sign in</span></nav>
<section class="auth-shell"><form class="auth-card" action="/auth/login" method="post" novalidate data-auth-form>
  <input type="hidden" name="_csrf" value="'.$csrf.'">
  '.($flash!==''?'<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>':'').'
  <p class="eyebrow">Secure account access</p><h1>Welcome back</h1>
  <p>Sign in to manage favorites, history, and account security.</p>
  <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
  <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" minlength="12" required>
  <div><button type="submit">Sign in</button> <a href="/password/reset">Forgot password?</a></div>
  <p>New to AAF Pro Grid? <a href="/register">Create an account</a></p>
</form><form class="auth-card" data-2fa-form hidden><h2>Two-factor verification</h2><p>Enter the 6-digit code from your authenticator app, or a recovery code.</p><input type="hidden" name="_csrf" value="'.$csrf.'"><label for="two-factor-code">Verification code</label><input id="two-factor-code" name="code" inputmode="numeric" autocomplete="one-time-code" required><button type="submit">Verify and sign in</button></form><p data-auth-message role="status" aria-live="polite"></p></section>';
echo aaf_pro_grid_layout($title??'Sign in',$content,'Sign in to your AAF Pro Grid account.');
