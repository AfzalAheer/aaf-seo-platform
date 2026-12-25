<?php

/**
 * themes/aaf-default/templates/login.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$csrf=htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$flash=$_SESSION['_flash_error'] ?? '';
$success=$_SESSION['_flash_success'] ?? '';
unset($_SESSION['_flash_error'], $_SESSION['_flash_success']);
$content='
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Sign in</span></nav>
<section class="auth-shell"><form class="auth-card" action="/auth/login" method="post" novalidate data-auth-form>
  <input type="hidden" name="_csrf" value="'.$csrf.'">
  '.($flash!==''?'<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>':'').'
  '.($success!==''?'<div class="notice success" role="status">'.htmlspecialchars((string)$success,ENT_QUOTES,'UTF-8').'</div>':'').'
  <p class="eyebrow">Secure account access</p><h1>Welcome back</h1>
  <p>Sign in to manage favorites, history, and account security.</p>
  <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="190" required>
  <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" minlength="12" required>
  <label for="code">Authenticator or recovery code (if enabled)</label><input id="code" name="code" inputmode="text" autocomplete="one-time-code">
  <div><button type="submit">Sign in</button> <a href="/password/reset">Forgot password?</a></div>
  <p>New to AAF Platform? <a href="/register">Create an account</a></p>
</form><form class="auth-card" action="/auth/verification/resend" method="post">
  <input type="hidden" name="_csrf" value="'.$csrf.'">
  <h2>Did not receive your verification email?</h2>
  <label for="resend-email">Email address</label><input id="resend-email" name="email" type="email" autocomplete="email" maxlength="190" required>
  <button type="submit">Resend verification link</button>
</form></section>';
echo aaf_default_layout($title??'Sign in',$content,'Sign in to your AAF Platform account.');
