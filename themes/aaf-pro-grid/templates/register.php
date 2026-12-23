<?php
 declare(strict_types=1); require_once __DIR__.'/layout.php';
 $csrf = htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
 $flash = $_SESSION['_flash_error'] ?? '';
 unset($_SESSION['_flash_error']);
 $content = '<section class="auth-shell"><div class="auth-card"><header><p class="eyebrow">Create an account</p><h1>Join AAF Pro Grid</h1><p>Save favorites and track tool activity.</p></header>';
 $content .= $flash !== '' ? '<div class="notice danger" role="alert">'.htmlspecialchars((string)$flash,ENT_QUOTES,'UTF-8').'</div>' : '';
 $content .= '<form action="/auth/register" method="post" novalidate><input type="hidden" name="_csrf" value="'.$csrf.'"><label for="name">Display name</label><input id="name" name="name" autocomplete="name" maxlength="150" required><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" required><label for="password">Password</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required><label for="password-confirm">Confirm password</label><input id="password-confirm" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required><label class="check"><input name="terms" type="checkbox" value="1" required> I agree to the terms and privacy policy.</label><button type="submit">Create account</button></form><p>Already registered? <a href="/login">Sign in</a></p></div></section>';
 echo aaf_pro_grid_layout($title ?? 'Register', $content, 'Create an account on AAF Pro Grid.');
