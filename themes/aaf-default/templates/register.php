<?php

/**
 * themes/aaf-default/templates/register.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$csrf=htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$flash=$_SESSION['_flash_error'] ?? '';
unset($_SESSION['_flash_error']);
$content='
<section class="auth-shell auth-shell-single">
  <div class="auth-card auth-card-primary">
    <a class="auth-brand" href="/" aria-label="AAF Platform home"><span class="brand-mark">A</span><span>AAF Platform</span></a>
    <p class="eyebrow">Get started</p><h1>Create your account</h1>
    <p class="auth-intro">Create an account to save favorite tools and keep your activity together.</p>
    '.($flash!==''?'<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>':'').'
    <form class="auth-form" action="/auth/register" method="post">
      <input type="hidden" name="_csrf" value="'.$csrf.'">
      <label for="name">Display name</label><input id="name" name="name" autocomplete="name" maxlength="150" placeholder="Your name" required>
      <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" placeholder="you@example.com" required>
      <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" placeholder="At least 12 characters" required>
      <label for="password-confirm">Confirm password</label><input id="password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" placeholder="Enter password again" required>
      <label class="check"><input name="terms" type="checkbox" value="1" required><span>I agree to the <a href="/terms">Terms</a> and <a href="/privacy">Privacy Policy</a>.</span></label>
      <button type="submit">Create account <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">Already have an account? <a href="/login">Sign in</a></p>
  </div>
</section>';
echo aaf_default_layout($title??'Create account',$content,'Create an AAF Platform account.');
