<?php
$csrf = htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$active = $active ?? '';
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title ?? 'Admin', ENT_QUOTES, 'UTF-8') ?> - AAF Admin</title>
<style>
:root{--nav:#172033;--accent:#2563eb;--bg:#f3f5f9;--text:#1f2937}*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--text)}a{color:inherit;text-decoration:none}.shell{display:grid;grid-template-columns:240px 1fr;min-height:100vh}.sidebar{background:var(--nav);color:#fff;padding:1.25rem}.brand{font-weight:800;font-size:1.1rem;margin-bottom:1.5rem}.sidebar nav{display:grid;gap:.25rem}.sidebar nav a{padding:.65rem .75rem;border-radius:.4rem;color:#cbd5e1}.sidebar nav a.active,.sidebar nav a:hover{background:#334155;color:#fff}.main{padding:1.5rem;min-width:0}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:1rem}.card,.panel{background:#fff;border-radius:.65rem;padding:1rem;box-shadow:0 1px 3px #0001}.card strong{display:block;font-size:1.8rem}.panel{overflow:auto}.toolbar{display:flex;justify-content:flex-end;margin-bottom:.75rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.65rem;border-bottom:1px solid #e5e7eb}input,select,textarea{width:100%;padding:.55rem;border:1px solid #cbd5e1;border-radius:.35rem}textarea{min-height:7rem}form.inline{display:flex;gap:.5rem}.btn,button{border:0;border-radius:.35rem;padding:.55rem .8rem;background:var(--accent);color:#fff;cursor:pointer}.btn.secondary,button.secondary{background:#64748b}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem}.notice{padding:.75rem;background:#dcfce7;border-radius:.4rem;margin-bottom:.75rem}.danger{background:#fee2e2}.modal{display:none;position:fixed;inset:0;background:#0008;padding:1rem}.modal:target{display:grid;place-items:center}.modal-content{background:#fff;border-radius:.6rem;padding:1.25rem;width:min(560px,100%);max-height:90vh;overflow:auto}@media(max-width:800px){.shell{grid-template-columns:1fr}.sidebar{position:sticky;top:0;z-index:2}.sidebar nav{grid-template-columns:repeat(3,minmax(max-content,1fr));overflow:auto}.main{padding:1rem}}
</style>
</head>
<body><div class="shell">
<aside class="sidebar"><div class="brand">AAF Admin</div><nav>
<a class="<?= $active==='dashboard'?'active':'' ?>" href="/admin">Dashboard</a>
<a class="<?= $active==='users'?'active':'' ?>" href="/admin/users">Users</a>
<a class="<?= $active==='roles'?'active':'' ?>" href="/admin/roles">Roles</a>
<a class="<?= $active==='tools'?'active':'' ?>" href="/admin/tools">Tools</a>
<a class="<?= $active==='categories'?'active':'' ?>" href="/admin/categories">Categories</a>
<a class="<?= $active==='themes'?'active':'' ?>" href="/admin/themes">Themes</a>
<a class="<?= $active==='addons'?'active':'' ?>" href="/admin/addons">AddonsAF</a>
<a class="<?= $active==='ads'?'active':'' ?>" href="/admin/ads">Ads & AdSense</a>
<a class="<?= $active==='seo'?'active':'' ?>" href="/admin/seo">SEO & Redirects</a>
<a class="<?= $active==='blog'?'active':'' ?>" href="/admin/blog">Blog CMS</a>
<a class="<?= $active==='settings'?'active':'' ?>" href="/admin/settings">Settings</a>
<a class="<?= $active==='smtp'?'active':'' ?>" href="/admin/smtp">SMTP</a>
<a class="<?= $active==='cache'?'active':'' ?>" href="/admin/cache">Cache</a>
<a class="<?= $active==='logs'?'active':'' ?>" href="/admin/logs">Logs</a>
<a class="<?= $active==='audit'?'active':'' ?>" href="/admin/audit">Audit</a>
<a class="<?= $active==='backup'?'active':'' ?>" href="/admin/backup">Backup</a>
</nav></aside>
<main class="main"><div class="topbar"><h1><?= htmlspecialchars($title ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></h1></div><?php if (is_string($flash) && $flash !== ''): ?><div class="notice" role="status"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?= $content ?? '' ?></main>
</div></body></html>
