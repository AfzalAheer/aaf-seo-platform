<?php
declare(strict_types=1);

$csrf = htmlspecialchars((string) ($_SESSION['_aaf_csrf'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$error = htmlspecialchars((string) ($_SESSION['_flash_error'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
unset($_SESSION['_flash_error']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="theme-color" content="#071d18">
  <title>Admin sign in · AAF Control Center</title>
  <style>
    :root {
      color-scheme: light;
      --ink: #142a23;
      --muted: #71817a;
      --line: #e5ece8;
      --green: #087b55;
      --green-dark: #075b41;
      --green-soft: #e9f7f0;
      --danger-bg: #fff1f0;
      --danger: #a52b25;
      --focus: #8ce0bb;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { min-width: 320px; min-height: 100%; background: #f5f8f6; }
    body {
      min-height: 100vh; margin: 0; padding: clamp(14px, 3vw, 38px);
      display: grid; place-items: center; color: var(--ink);
      font: 15px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      -webkit-font-smoothing: antialiased;
      background:
        radial-gradient(ellipse at 12% 8%, rgba(16, 185, 129, .10), transparent 34%),
        radial-gradient(ellipse at 90% 92%, rgba(15, 118, 110, .08), transparent 32%),
        #f5f8f6;
    }
    a { color: inherit; }
    button, input { font: inherit; }
    .login-frame {
      width: min(1120px, 100%); min-height: min(690px, calc(100vh - 76px));
      display: grid; grid-template-columns: minmax(0, 1.03fr) minmax(390px, .97fr);
      overflow: hidden; border: 1px solid rgba(219, 231, 224, .9);
      border-radius: 28px; background: #fff;
      box-shadow: 0 34px 90px rgba(17, 48, 36, .13), 0 4px 16px rgba(17, 48, 36, .04);
    }
    .story-panel {
      position: relative; isolation: isolate; overflow: hidden; display: flex; flex-direction: column;
      justify-content: space-between; padding: clamp(34px, 5vw, 62px);
      color: #f1fbf5; background:
        radial-gradient(circle at 12% 10%, rgba(57, 190, 133, .22), transparent 28%),
        radial-gradient(circle at 88% 78%, rgba(17, 128, 91, .3), transparent 30%),
        linear-gradient(145deg, #0b2c22 0%, #071d18 58%, #0a3025 100%);
    }
    .story-panel::before, .story-panel::after {
      content: ""; position: absolute; z-index: -1; border: 1px solid rgba(188, 241, 213, .11);
      border-radius: 50%; pointer-events: none;
    }
    .story-panel::before { width: 520px; height: 520px; right: -255px; top: -230px; }
    .story-panel::after { width: 390px; height: 390px; right: -190px; top: -165px; }
    .brand { display: inline-flex; align-items: center; gap: 12px; color: #fff; text-decoration: none; width: fit-content; }
    .brand-mark {
      width: 42px; height: 42px; display: grid; place-items: center; border-radius: 13px;
      color: #063b2b; background: linear-gradient(145deg, #a8f0c9, #4bd39b);
      box-shadow: 0 8px 22px rgba(2, 14, 10, .25); font-size: 21px; font-weight: 900; letter-spacing: -.06em;
    }
    .brand-name { display: block; font-size: 17px; font-weight: 850; letter-spacing: -.035em; line-height: 1.15; }
    .brand-caption { display: block; margin-top: 4px; color: #a9c9ba; font-size: 10px; font-weight: 750; letter-spacing: .17em; text-transform: uppercase; }
    .story-copy { max-width: 450px; margin: 64px 0 44px; }
    .eyebrow {
      display: inline-flex; align-items: center; gap: 9px; color: #a7e9c5;
      font-size: 11px; font-weight: 850; letter-spacing: .16em; text-transform: uppercase;
    }
    .eyebrow::before { content: ""; width: 22px; height: 1px; background: #73d9a5; }
    .story-copy h1 { max-width: 430px; margin: 20px 0 18px; font-size: clamp(34px, 4.2vw, 53px); line-height: 1.06; letter-spacing: -.055em; }
    .story-copy p { max-width: 390px; margin: 0; color: #b6cfc3; font-size: 15px; line-height: 1.8; }
    .preview {
      width: min(100%, 430px); padding: 18px; border: 1px solid rgba(215, 245, 229, .16);
      border-radius: 18px; background: rgba(239, 255, 247, .075);
      box-shadow: 0 20px 55px rgba(0, 0, 0, .12); backdrop-filter: blur(12px);
    }
    .preview-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; color: #dff7e9; font-size: 11px; font-weight: 750; }
    .live-dot { width: 7px; height: 7px; display: inline-block; margin-right: 6px; border-radius: 50%; background: #64e2a5; box-shadow: 0 0 0 4px rgba(100, 226, 165, .12); }
    .preview-bars { height: 90px; display: flex; align-items: end; gap: 8px; padding: 18px 2px 2px; }
    .preview-bars span { flex: 1; min-width: 7px; border-radius: 5px 5px 2px 2px; background: linear-gradient(180deg, #8be9b8, #269b70); opacity: .9; }
    .preview-foot { display: flex; justify-content: space-between; gap: 12px; margin-top: 12px; color: #9dbdae; font-size: 10px; }
    .story-foot { color: #88a99a; font-size: 11px; }
    .form-panel { display: flex; align-items: center; justify-content: center; padding: clamp(30px, 5vw, 68px); }
    .form-wrap { width: min(100%, 370px); }
    .mobile-brand { display: none; }
    .form-kicker { margin: 0 0 10px; color: var(--green); font-size: 11px; font-weight: 850; letter-spacing: .15em; text-transform: uppercase; }
    .form-wrap h2 { margin: 0; color: #172c24; font-size: clamp(29px, 3vw, 35px); line-height: 1.15; letter-spacing: -.05em; }
    .form-intro { margin: 11px 0 30px; color: var(--muted); font-size: 14px; }
    .security-note {
      display: flex; align-items: center; gap: 9px; margin: 0 0 23px; padding: 11px 13px;
      border: 1px solid #e0f0e7; border-radius: 11px; background: #f6fbf8; color: #537265; font-size: 11px; font-weight: 650;
    }
    .security-note svg { flex: 0 0 auto; color: var(--green); }
    .alert { display: flex; gap: 10px; align-items: flex-start; margin: 0 0 20px; padding: 12px 13px; border: 1px solid #ffd9d6; border-radius: 11px; background: var(--danger-bg); color: var(--danger); font-size: 13px; }
    .alert svg { flex: 0 0 auto; margin-top: 1px; }
    .field { margin: 0 0 19px; }
    .field-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
    .field label { color: #2b4037; font-size: 12px; font-weight: 800; }
    .field-hint { color: #8a9992; font-size: 10px; }
    .input-wrap { position: relative; }
    .field input {
      width: 100%; min-height: 50px; padding: 13px 15px; border: 1px solid #dce6e0;
      border-radius: 11px; outline: none; background: #fff; color: #172c24; font-size: 14px;
      transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }
    .field input::placeholder { color: #a3afa9; }
    .field input:hover { border-color: #b9d1c4; }
    .field input:focus { border-color: #16885f; box-shadow: 0 0 0 4px rgba(22, 136, 95, .11); }
    .password-input { padding-right: 78px !important; }
    .reveal-password {
      position: absolute; top: 50%; right: 9px; transform: translateY(-50%); min-height: 32px;
      padding: 5px 8px; border: 0; border-radius: 7px; background: transparent; color: #60776b;
      cursor: pointer; font-size: 11px; font-weight: 800;
    }
    .reveal-password:hover { background: #eef7f2; color: var(--green-dark); }
    .submit-button {
      width: 100%; min-height: 52px; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
      margin-top: 5px; padding: 13px 18px; border: 0; border-radius: 11px;
      background: linear-gradient(105deg, #0b8b60, #086846); color: #fff; cursor: pointer;
      box-shadow: 0 9px 20px rgba(8, 123, 85, .2); font-size: 14px; font-weight: 850;
      transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }
    .submit-button:hover { transform: translateY(-1px); box-shadow: 0 12px 25px rgba(8, 123, 85, .26); filter: saturate(1.08); }
    .submit-button:active { transform: translateY(0); }
    .form-meta { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 17px; color: #7b8b83; font-size: 11px; }
    .form-meta a, .back-link { color: #087b55; font-weight: 750; text-decoration: none; }
    .form-meta a:hover, .back-link:hover { text-decoration: underline; text-underline-offset: 3px; }
    .totp-help { margin: -8px 0 18px; color: #85948c; font-size: 11px; line-height: 1.55; }
    .divider { height: 1px; margin: 29px 0 20px; background: var(--line); }
    .bottom-links { display: flex; justify-content: space-between; align-items: center; gap: 12px; color: #87958e; font-size: 11px; }
    .bottom-links a { color: #526b5e; text-decoration: none; font-weight: 700; }
    .bottom-links a:hover { color: var(--green); }
    :focus-visible { outline: 3px solid var(--focus); outline-offset: 3px; }
    @media (max-width: 820px) {
      body { padding: 14px; }
      .login-frame { width: min(540px, 100%); min-height: auto; grid-template-columns: 1fr; border-radius: 22px; }
      .story-panel { display: none; }
      .form-panel { padding: clamp(28px, 7vw, 48px); }
      .mobile-brand { display: flex; margin-bottom: 34px; }
      .mobile-brand .brand-name { color: #172c24; }
      .mobile-brand .brand-caption { color: #82938a; }
      .form-wrap h2 { font-size: 32px; }
    }
    @media (max-width: 420px) {
      body { padding: 0; background: #fff; }
      .login-frame { width: 100%; min-height: 100vh; border: 0; border-radius: 0; box-shadow: none; }
      .form-panel { padding: 28px 22px 34px; }
      .mobile-brand { margin-bottom: 42px; }
      .form-intro { margin-bottom: 25px; }
      .bottom-links { align-items: flex-start; flex-direction: column; gap: 9px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <main class="login-frame">
    <aside class="story-panel" aria-label="AAF Control Center">
      <a class="brand" href="/" aria-label="AAF home">
        <span class="brand-mark" aria-hidden="true">A</span>
        <span><span class="brand-name">AAF Platform</span><span class="brand-caption">Control Center</span></span>
      </a>
      <div>
        <div class="story-copy">
          <span class="eyebrow">Administrator workspace</span>
          <h1>One clear view of your platform.</h1>
          <p>Manage your tools, understand performance, and keep your site operations moving from one secure workspace.</p>
        </div>
        <div class="preview" aria-hidden="true">
          <div class="preview-top"><span>Workspace activity</span><span><i class="live-dot"></i>Overview</span></div>
          <div class="preview-bars">
            <span style="height:34%"></span><span style="height:51%"></span><span style="height:43%"></span><span style="height:69%"></span><span style="height:58%"></span><span style="height:82%"></span><span style="height:72%"></span><span style="height:94%"></span><span style="height:76%"></span><span style="height:100%"></span><span style="height:87%"></span><span style="height:96%"></span>
          </div>
          <div class="preview-foot"><span>Analytics at a glance</span><span>AAF · Admin</span></div>
        </div>
      </div>
      <div class="story-foot">A focused workspace for better site operations.</div>
    </aside>

    <section class="form-panel" aria-labelledby="login-title">
      <div class="form-wrap">
        <a class="brand mobile-brand" href="/" aria-label="AAF home">
          <span class="brand-mark" aria-hidden="true">A</span>
          <span><span class="brand-name">AAF Platform</span><span class="brand-caption">Control Center</span></span>
        </a>
        <p class="form-kicker">Secure administrator access</p>
        <h2 id="login-title">Welcome back</h2>
        <p class="form-intro">Sign in with your administrator credentials to continue.</p>

        <div class="security-note">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 19 6v5c0 4.7-2.8 8-7 10-4.2-2-7-5.3-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span>Protected sign-in · Your session is secured</span>
        </div>

        <?php if ($error !== ''): ?>
          <div class="alert" role="alert">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v6m0 3h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span><?= $error ?></span>
          </div>
        <?php endif; ?>

        <form method="post" action="/auth/admin-login" autocomplete="on">
          <input type="hidden" name="_csrf" value="<?= $csrf ?>">
          <div class="field">
            <div class="field-head"><label for="email">Administrator email</label></div>
            <input type="email" id="email" name="email" placeholder="name@yourdomain.com" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" required autofocus>
          </div>
          <div class="field">
            <div class="field-head"><label for="password">Password</label><span class="field-hint">Keep it private</span></div>
            <div class="input-wrap">
              <input class="password-input" type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
              <button class="reveal-password" type="button" id="toggle-password" aria-controls="password" aria-pressed="false">Show</button>
            </div>
          </div>
          <div class="field">
            <div class="field-head"><label for="code">Authenticator code</label><span class="field-hint">Optional</span></div>
            <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="32" placeholder="Enter code if 2-step verification is enabled">
          </div>
          <p class="totp-help">If two-step verification is enabled for your account, enter the current code from your authenticator app.</p>
          <button class="submit-button" type="submit">
            <span>Sign in to dashboard</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
        </form>

        <div class="form-meta"><span>Authorized administrators only</span><a href="/password/reset">Forgot password?</a></div>
        <div class="divider"></div>
        <div class="bottom-links"><a class="back-link" href="/">← Back to website</a><span>AAF Platform · Admin Portal</span></div>
      </div>
    </section>
  </main>
  <script nonce="<?= $cspNonce ?>">
    (() => {
      const password = document.getElementById('password');
      const toggle = document.getElementById('toggle-password');
      if (!password || !toggle) return;
      toggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.textContent = reveal ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
      });
    })();
  </script>
</body>
</html>
