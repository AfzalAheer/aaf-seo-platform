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
<section class="auth-shell">
  <div class="auth-card auth-card-primary">
    <a class="auth-brand" href="/" aria-label="AAF Platform home"><span class="brand-mark">A</span><span>AAF Platform</span></a>
    <p class="eyebrow">Welcome back</p><h1>Sign in to your account</h1>
    <p class="auth-intro">Access your saved tools, favorites, and account activity.</p>
    '.($flash!==''?'<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>':'').'
    '.($success!==''?'<div class="notice success" role="status">'.htmlspecialchars((string)$success,ENT_QUOTES,'UTF-8').'</div>':'').'
    <form class="auth-form" action="/auth/login" method="post">
      <input type="hidden" name="_csrf" value="'.$csrf.'">
      <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="190" placeholder="you@example.com" required>
      <div class="auth-label-row"><label for="password">Password</label><a href="/password/reset">Forgot password?</a></div>
      <input id="password" name="password" type="password" autocomplete="current-password" minlength="12" placeholder="Enter your password" required>
      <label for="code">Authenticator or recovery code <span class="field-optional">(if enabled)</span></label><input id="code" name="code" inputmode="text" autocomplete="one-time-code" placeholder="Optional verification code">
      <button type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">New to AAF Platform? <a href="/register">Create an account</a></p>
  </div>
  <aside class="auth-side">
    <span class="auth-side-icon" aria-hidden="true">✓</span>
    <p class="eyebrow">Your workspace</p><h2>Everything you need, in one place.</h2>
    <p>Sign in to continue with your saved tools and preferences.</p>
    <div class="auth-side-points"><span>Secure account access</span><span>Saved favorites and history</span><span>Personal account settings</span></div>
    <form class="auth-resend" action="/auth/verification/resend" method="post">
      <input type="hidden" name="_csrf" value="'.$csrf.'">
      <h3>Need a verification email?</h3><label for="resend-email">Email address</label><input id="resend-email" name="email" type="email" autocomplete="email" maxlength="190" placeholder="you@example.com" required>
      <button type="submit" class="button secondary">Resend verification link</button>
    </form>
  </aside>
</section>';
echo aaf_default_layout($title??'Sign in',$content,'Sign in to your AAF Platform account.');
