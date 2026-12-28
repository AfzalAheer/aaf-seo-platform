<?php

/**
 * themes/aaf-default/templates/user-dashboard.php component for the AAF platform.
 */
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$csrf = htmlspecialchars((string) ($_SESSION['_aaf_csrf'] ?? ''), ENT_QUOTES, 'UTF-8');
$content=<<<'HTML'
<nav class="breadcrumb container" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span aria-current="page">Dashboard</span></nav>
<header class="page-heading container"><p class="eyebrow">Your account</p><h1>Workspace dashboard</h1><p>Manage favorites, tool history, two-factor security, and active sessions.</p></header>
<div class="container dashboard-grid">
  <section class="dashboard-main">
    <article class="dashboard-panel">
      <h2>Favorite tools</h2>
      <ul class="account-list">
        <li><a href="/tools/meta-tag-generator">Meta Tag Generator</a><span class="status">SEO</span></li>
        <li><a href="/tools/word-counter">Word Counter</a><span class="status">Text</span></li>
        <li><a href="/tools/json-formatter">JSON Formatter</a><span class="status">Developer</span></li>
      </ul>
    </article>
    <article class="dashboard-panel">
      <h2>Recent history</h2>
      <div class="table-wrap">
        <table><thead><tr><th>Tool</th><th>Used</th><th>Status</th></tr></thead><tbody><tr><td>Meta Tag Generator</td><td>Today</td><td>Completed</td></tr><tr><td>JSON Formatter</td><td>Yesterday</td><td>Completed</td></tr><tr><td>Word Counter</td><td>2 days ago</td><td>Completed</td></tr></tbody></table>
      </div>
    </article>
  </section>
  <aside class="dashboard-side">
    <article class="dashboard-panel" aria-labelledby="customer-avatar-heading">
      <h2 id="customer-avatar-heading">Profile photo</h2>
      <p>Upload or change the photo shown on your customer account.</p>
      <div style="display:flex;align-items:center;gap:14px;margin:12px 0">
        <img id="customer-avatar-preview" src="" alt="Your profile photo" width="64" height="64" hidden style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid #d1fae5">
        <span id="customer-avatar-fallback" aria-hidden="true" style="width:64px;height:64px;border-radius:50%;display:grid;place-items:center;background:#d1fae5;color:#065f46;font-weight:800">YOU</span>
        <span style="font-size:13px;color:var(--muted,#64748b)">JPG, PNG, WebP or GIF · Max 2 MB</span>
      </div>
      <form id="customer-avatar-form" action="/account/avatar" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <label for="customer-avatar-file">Choose profile photo</label>
        <input id="customer-avatar-file" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required>
        <button class="button" type="submit">Upload profile photo</button>
        <p id="customer-avatar-status" role="status" aria-live="polite"></p>
      </form>
    </article>
    <script>
    (() => {
      const form = document.getElementById('customer-avatar-form');
      const file = document.getElementById('customer-avatar-file');
      const preview = document.getElementById('customer-avatar-preview');
      const fallback = document.getElementById('customer-avatar-fallback');
      const status = document.getElementById('customer-avatar-status');
      if (!form || !file || !preview || !fallback || !status) return;
      const showAvatar = value => {
        if (typeof value !== 'string' || !value.startsWith('/uploads/user-avatars/')) return;
        const filename = value.split('/').pop();
        if (!/^[a-f0-9]{40}\\.webp$/.test(filename)) return;
        preview.src = value;
        preview.hidden = false;
        fallback.hidden = true;
      };
      fetch('/account/profile', {credentials:'same-origin',headers:{Accept:'application/json'}})
        .then(response => response.ok ? response.json() : null)
        .then(data => { if (data && data.user) showAvatar(data.user.avatar); })
        .catch(() => {});
      file.addEventListener('change', () => {
        const selected = file.files && file.files[0];
        if (!selected) return;
        if (!/^image\/(jpeg|png|webp|gif)$/.test(selected.type) || selected.size > 2 * 1024 * 1024) {
          file.value = '';
          status.textContent = 'Choose a supported image up to 2 MB.';
          return;
        }
        preview.src = URL.createObjectURL(selected);
        preview.hidden = false;
        fallback.hidden = true;
      });
      form.addEventListener('submit', async event => {
        event.preventDefault();
        status.textContent = 'Uploading…';
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        try {
          const response = await fetch(form.action, {method:'POST',body:new FormData(form),credentials:'same-origin',headers:{Accept:'application/json'}});
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || 'Upload failed.');
          showAvatar(result.avatar);
          status.textContent = 'Profile photo updated.';
          file.value = '';
        } catch (error) {
          status.textContent = error instanceof Error ? error.message : 'Upload failed. Please try again.';
        } finally {
          if (button) button.disabled = false;
        }
      });
    })();
    </script>
    <article class="dashboard-panel">
      <h2>Two-factor authentication</h2>
      <p>Confirm your current password before generating an authenticator secret. The secret is encrypted before it is stored.</p>
      <form action="/account/2fa/begin" method="post">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <label for="two-factor-password">Current password</label>
        <input id="two-factor-password" type="password" name="password" autocomplete="current-password" required>
        <button class="button" type="submit">Begin 2FA setup</button>
      </form>
      <p>After adding the returned secret to your authenticator app, confirm it here:</p>
      <form action="/account/2fa/confirm" method="post">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <label for="two-factor-confirm-code">Authenticator code</label>
        <input id="two-factor-confirm-code" name="code" inputmode="numeric" autocomplete="one-time-code" required>
        <button class="button" type="submit">Confirm 2FA</button>
      </form>
      <hr>
      <h3>Regenerate recovery codes</h3>
      <p>Requires your current password and authenticator code. New codes are shown once and replace all previous recovery codes.</p>
      <form action="/account/2fa/recovery-codes/regenerate" method="post">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <label for="recovery-password">Current password</label>
        <input id="recovery-password" type="password" name="password" autocomplete="current-password" required>
        <label for="recovery-totp">Authenticator code</label>
        <input id="recovery-totp" name="code" inputmode="numeric" autocomplete="one-time-code" required>
        <button class="button" type="submit">Regenerate recovery codes</button>
      </form>
      <hr>
      <h3>Disable two-factor authentication</h3>
      <p>Requires your current password and an authenticator or unused recovery code. This signs out other sessions.</p>
      <form action="/account/2fa/disable" method="post">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <label for="disable-2fa-password">Current password</label>
        <input id="disable-2fa-password" type="password" name="password" autocomplete="current-password" required>
        <label for="disable-2fa-code">Authenticator or recovery code</label>
        <input id="disable-2fa-code" name="code" inputmode="text" autocomplete="one-time-code" required>
        <button class="button" type="submit">Disable 2FA</button>
      </form>
    </article>
    <article class="dashboard-panel">
      <h2>Active sessions</h2>
      <p>Review and revoke sessions from your account security endpoint.</p>
      <a href="/account/sessions">Manage active sessions</a>
    </article>
    <article class="dashboard-panel">
      <form action="/auth/logout" method="post">
        <input type="hidden" name="_csrf" value="__CSRF__">
        <button type="submit">Sign out</button>
      </form>
    </article>
  </aside>
</div>
<aside class="ad-zone container" aria-label="Advertisement"><span>Advertisement · Account</span></aside>
HTML;
$content = str_replace('__CSRF__', $csrf, $content);
$schema=['@context' => 'https://schema.org','@type' => 'ProfilePage','name' => 'AAF Platform User Dashboard'];
echo aaf_default_layout($title??'Dashboard',$content,'Manage favorites, tool history, 2FA, and active sessions.', $schema);
