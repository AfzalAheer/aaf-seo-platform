<?php

/**
 * themes/aaf-pro-grid/templates/register.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$csrf=htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$flash=$_SESSION['_flash_error'] ?? '';
unset($_SESSION['_flash_error']);
$content='
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Create account</span></nav>
<section class="auth-shell"><form class="auth-card" action="/auth/register" method="post" novalidate>
  <input type="hidden" name="_csrf" value="'.$csrf.'">
  '.($flash!==''?'<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>':'').'
  <p class="eyebrow">Join AAF Pro Grid</p><h1>Create your account</h1>
  <p>Save favorites and track your tool activity.</p>
  <label for="name">Display name</label><input id="name" name="name" autocomplete="name" maxlength="150" required>
  <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
  <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
  <label for="password-confirm">Confirm password</label><input id="password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
  <label class="check"><input name="terms" type="checkbox" value="1" required> I agree to the terms and privacy policy.</label>
  <button type="submit">Create account</button>
  <p>Already registered? <a href="/login">Sign in</a></p>
</form></section>';
echo aaf_pro_grid_layout($title??'Create account',$content,'Create an AAF Pro Grid account.');
