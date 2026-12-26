<?php
declare(strict_types=1);
$csrf = htmlspecialchars((string) ($_SESSION['_aaf_csrf'] ?? ''), ENT_QUOTES, 'UTF-8');
$error = htmlspecialchars((string) ($_SESSION['_flash_error'] ?? ''), ENT_QUOTES, 'UTF-8');
unset($_SESSION['_flash_error']);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Administrator Sign in · AAF</title>
<style>
:root{color-scheme:light;--green:#059669;--ink:#14251e;--muted:#65756e;--line:#dce8e1}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 12% 8%,#d1fae5,transparent 34%),#f3f8f5;color:var(--ink);font:15px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
.card{width:min(440px,100%);background:#fff;border:1px solid var(--line);border-radius:20px;padding:34px;box-shadow:0 24px 70px #123c2b18}
.brand{font-weight:850;font-size:21px;letter-spacing:-.03em;text-align:center;margin-bottom:7px}.brand span{color:var(--green)}.sub{text-align:center;color:var(--muted);margin:0 0 28px}
h1{font-size:22px;margin:0 0 4px;text-align:center}.hint{text-align:center;color:var(--muted);margin:0 0 24px}
label{display:block;font-weight:700;font-size:13px;margin:15px 0}input{display:block;width:100%;margin-top:7px;padding:13px;border:1px solid #cbd8d0;border-radius:10px;font:inherit}input:focus{outline:3px solid #10b98125;border-color:var(--green)}
button{width:100%;border:0;border-radius:10px;padding:14px;background:linear-gradient(100deg,#059669,#047857);color:white;font-weight:800;font-size:15px;cursor:pointer;margin-top:12px}
.error{padding:11px;border-radius:9px;background:#fef2f2;color:#991b1b}.foot{text-align:center;color:var(--muted);font-size:12px;margin:22px 0 0}.foot a{color:#047857}
</style></head><body><main class="card"><div class="brand">AAF <span>SEO Platform</span></div><p class="sub">Secure administrator access</p><h1>Admin Section</h1><p class="hint">Sign in to open your dashboard</p>
<?php if ($error !== ''): ?><p class="error"><?= $error ?></p><?php endif; ?>
<form method="post" action="/auth/admin-login"><input type="hidden" name="_csrf" value="<?= $csrf ?>">
<label>Email address<input type="email" id="email" name="email" autocomplete="username" required></label>
<label>Password<input type="password" id="password" name="password" autocomplete="current-password" required></label>
<label>Authenticator code (if enabled)<input name="code" inputmode="text" autocomplete="one-time-code" maxlength="32"></label>
<button type="submit">Sign in to Admin</button></form>
<p class="foot"><a href="/">Visit website</a> · <a href="https://seoxtools.com">SeoXTools.com</a></p></main></body></html>