<?php
$csrf = htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8');
$active = $active ?? 'dashboard';
$title = $title ?? 'Administration';
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
$appVersionConfig = require dirname(__DIR__, 3) . '/config/app.php';
$appVersion = (string) ($appVersionConfig['version'] ?? 'Unknown');
$layoutPermissions = [];
try {
    $layoutPermissionQuery = $this->pdo->prepare(
        'SELECT p.slug FROM users u
         INNER JOIN role_permissions rp ON rp.role_id = u.role_id
         INNER JOIN permissions p ON p.id = rp.permission_id
         WHERE u.id = ?'
    );
    $layoutPermissionQuery->execute([(int) ($_SESSION['aaf_user_id'] ?? 0)]);
    $layoutPermissions = array_fill_keys(
        array_map('strval', $layoutPermissionQuery->fetchAll(\\PDO::FETCH_COLUMN)),
        true
    );
} catch (\\Throwable $exception) {
    error_log('[AAF admin layout] Navigation permissions unavailable: ' . $exception->getMessage());
}
$layoutHasPermission = static function (string $permission) use ($layoutPermissions): bool {
    return isset($layoutPermissions[$permission]) || isset($layoutPermissions['admin.*']);
};
$navPermissions = [
    'dashboard' => 'dashboard.view',
    'analytics' => 'analytics.view',
    'users' => 'users.view',
    'roles' => 'roles.view',
    'tools' => 'tools.view',
    'categories' => 'categories.view',
    'themes' => 'themes.view',
    'addons' => 'addons.view',
    'seo' => 'seo.view',
    'ads' => 'ads.view',
    'blog' => 'blog.view',
    'settings' => 'settings.view',
    'smtp' => 'smtp.view',
    'cache' => 'cache.view',
    'backup' => 'backups.view',
    'logs' => 'logs.view',
    'audit' => 'audit.view',
    'diagnostics' => 'diagnostics.view',
    'license' => 'license.view',
    'integrity' => 'system.integrity.view',
    'updates' => 'system.updates.view',
];
$nav = [
    'Overview' => [
        'dashboard' => ['label' => 'Dashboard', 'href' => '/admin', 'icon' => 'grid'],
        'analytics' => ['label' => 'Analytics', 'href' => '/admin/analytics/live', 'icon' => 'chart'],
    ],
    'Platform Management' => [
        'users' => ['label' => 'Users', 'href' => '/admin/users', 'icon' => 'users'],
        'roles' => ['label' => 'Roles & Permissions', 'href' => '/admin/roles', 'icon' => 'key'],
        'tools' => ['label' => 'Tools Management', 'href' => '/admin/tools', 'icon' => 'box'],
        'categories' => ['label' => 'Tool Categories', 'href' => '/admin/categories', 'icon' => 'folder'],
        'themes' => ['label' => 'Interface & Themes', 'href' => '/admin/themes', 'icon' => 'palette'],
        'addons' => ['label' => 'Addons', 'href' => '/admin/addons', 'icon' => 'puzzle'],
    ],
    'Growth & Content' => [
        'seo' => ['label' => 'SEO & Redirects', 'href' => '/admin/seo', 'icon' => 'search'],
        'ads' => ['label' => 'Advertisements', 'href' => '/admin/ads', 'icon' => 'megaphone'],
        'blog' => ['label' => 'Pages & Blog CMS', 'href' => '/admin/blog', 'icon' => 'edit'],
    ],
    'System & Operations' => [
        'settings' => ['label' => 'General Settings', 'href' => '/admin/settings', 'icon' => 'settings'],
        'smtp' => ['label' => 'Email / SMTP Setup', 'href' => '/admin/smtp', 'icon' => 'mail'],
        'cache' => ['label' => 'Cache Management', 'href' => '/admin/cache', 'icon' => 'database'],
        'backup' => ['label' => 'Database Backups', 'href' => '/admin/backups', 'icon' => 'archive'],
        'logs' => ['label' => 'Error & System Logs', 'href' => '/admin/logs', 'icon' => 'file'],
        'audit' => ['label' => 'Admin Activity Audit', 'href' => '/admin/audit', 'icon' => 'shield'],
        'diagnostics' => ['label' => 'System Health', 'href' => '/admin/diagnostics', 'icon' => 'activity'],
        'license' => ['label' => 'License & Updates', 'href' => '/admin/license', 'icon' => 'key'],
    ],
    'Advanced & Security' => [
        'integrity' => ['label' => 'File Integrity', 'href' => '/admin/integrity/build', 'icon' => 'shield-check'],
        'updates' => ['label' => 'Update Center', 'href' => '/admin/updates', 'icon' => 'refresh'],
    ],
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · AAF Admin</title>
    <style nonce="<?= $cspNonce ?>">
        :root {
            --brand: #059669;
            --brand-hover: #047857;
            --bg: #f4f6f8;
            --surface: #ffffff;
            --surface-2: #f8fafc;
            --text: #172033;
            --muted: #64748b;
            --border: #dfe4ea;
            --sidebar: #111827;
            --sidebar-text: #d1d5db;
            --success: #15803d;
            --warning: #b45309;
            --danger: #b91c1c;
            --shadow: 0 10px 30px rgba(15,23,42,.08);
        }
        [data-theme="dark"] {
            --bg: #0b1220;
            --surface: #151e2d;
            --surface-2: #101827;
            --text: #edf2f7;
            --muted: #a9b4c4;
            --border: #334155;
            --shadow: 0 10px 30px rgba(0,0,0,.28);
        }
        * { box-sizing: border-box; }
        html { height: 100%; }
        body { margin: 0; min-height: 100%; background: var(--bg); color: var(--text); font: 14px/1.5 Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        a { color: inherit; }
        button, input, select, textarea { font: inherit; }
        button, .button { border: 0; border-radius: 8px; cursor: pointer; }
        .button, button.primary { background: var(--brand); color: #fff; text-decoration: none; padding: 9px 13px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; }
        .button.secondary, button.secondary { background: var(--surface-2); color: var(--text); border: 1px solid var(--border); }
        .button.danger, button.danger { background: #fee2e2; color: #991b1b; }
        :focus-visible { outline: 3px solid #f59e0b; outline-offset: 2px; }
        .app-shell { min-height: 100vh; display: grid; grid-template-columns: 264px minmax(0,1fr); }
        .app-shell.sidebar-collapsed { grid-template-columns: 76px minmax(0,1fr); }
        .sidebar { position: fixed; inset: 0 auto 0 0; width: 264px; background: var(--sidebar); color: var(--sidebar-text); z-index: 40; overflow-y: auto; transition: width .2s, transform .2s; }
        .sidebar.collapsed { width: 76px; }
        .brand-row { height: 64px; display: flex; align-items: center; gap: 10px; padding: 0 18px; border-bottom: 1px solid #273244; }
        .brand-mark { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; background: linear-gradient(135deg,#34d399,#059669); display: grid; place-items: center; color: #fff; font-weight: 800; }
        .brand-name { color: #fff; font-size: 16px; font-weight: 750; white-space: nowrap; }
        .sidebar.collapsed .brand-name, .sidebar.collapsed .nav-section-name, .sidebar.collapsed .nav-label { display: none; }
        .sidebar-nav { padding: 14px 10px 30px; }
        .nav-section { margin: 12px 0 6px; }
        .nav-section-name { padding: 8px 10px 5px; color: #8490a3; font-size: 10px; letter-spacing: .14em; text-transform: uppercase; }
        .nav-link { display: flex; align-items: center; gap: 11px; min-height: 42px; padding: 0 12px; margin: 2px 0; border-radius: 8px; color: #cbd5e1; text-decoration: none; }
        .nav-link:hover { background: #1f2937; color: #fff; }
        .nav-link.active { background: #047857; color: #fff; }
        .nav-icon { width: 20px; text-align: center; font-weight: 700; }
        .main-region { grid-column: 2; min-width: 0; transition: margin .2s; }
        .topbar { height: 64px; position: sticky; top: 0; z-index: 30; display: flex; align-items: center; gap: 14px; padding: 0 24px; background: color-mix(in srgb, var(--surface) 94%, transparent); border-bottom: 1px solid var(--border); backdrop-filter: blur(12px); }
        .icon-button { width: 38px; height: 38px; background: var(--surface-2); color: var(--text); border: 1px solid var(--border); display: grid; place-items: center; }
        .topbar-search { max-width: 440px; flex: 1; position: relative; }
        .topbar-search input { width: 100%; height: 38px; border: 1px solid var(--border); background: var(--surface-2); color: var(--text); border-radius: 8px; padding: 0 12px 0 36px; }
        .topbar-actions { margin-left: auto; display: flex; align-items: center; gap: 8px; }
        .topbar-actions .button { min-height: 38px; }
        .avatar { width: 36px; height: 36px; border-radius: 50%; background: #e0e7ff; color: #3730a3; display: grid; place-items: center; font-weight: 800; }
        .content { padding: 24px; max-width: 1600px; margin: 0 auto; }
        .page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        .page-header h1 { margin: 0; font-size: 26px; line-height: 1.15; }
        .page-header p { margin: 6px 0 0; color: var(--muted); }
        .page-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .card, .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: var(--shadow); }
        .card { padding: 18px; }
        .panel { overflow: hidden; }
        .panel-header { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 18px; border-bottom:1px solid var(--border); }
        .panel-header h2, .panel-header h3 { margin: 0; font-size: 16px; }
        .panel-body { padding: 18px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 16px; margin-bottom: 16px; }
        .kpi { position: relative; min-height: 116px; }
        .kpi-label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
        .kpi-value { display: block; margin-top: 10px; font-size: 30px; font-weight: 800; }
        .kpi-change { color: var(--success); font-size: 12px; }
        .toolbar { display:flex; align-items:flex-end; gap:10px; flex-wrap:wrap; padding:14px 18px; border-bottom:1px solid var(--border); }
        .toolbar .search-field { flex:1 1 240px; }
        label { display:block; font-weight:650; margin-bottom:5px; }
        input, select, textarea { width: 100%; min-height: 38px; border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 7px; padding: 8px 10px; }
        textarea { min-height: 110px; resize: vertical; }
        .field { margin-bottom: 14px; }
        .grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .table-wrap { width:100%; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:12px 14px; border-bottom:1px solid var(--border); white-space:nowrap; }
        th { color: var(--muted); background: var(--surface-2); font-size:11px; letter-spacing:.06em; text-transform:uppercase; }
        tbody tr:hover { background: var(--surface-2); }
        .status { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:3px 8px; font-size:12px; font-weight:700; }
        .status::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
        .status.active, .status.success { color:var(--success); background:#dcfce7; }
        .status.pending, .status.warning { color:var(--warning); background:#fef3c7; }
        .status.suspended, .status.danger { color:var(--danger); background:#fee2e2; }
        [data-theme="dark"] .status.active { background:#14532d; }
        [data-theme="dark"] .status.pending { background:#78350f; }
        [data-theme="dark"] .status.suspended { background:#7f1d1d; }
        .pagination { display:flex; justify-content:flex-end; align-items:center; gap:5px; padding:14px 18px; }
        .pagination a, .pagination span { min-width:32px; height:32px; display:grid; place-items:center; border:1px solid var(--border); border-radius:6px; text-decoration:none; }
        .pagination .current { background:var(--brand); color:#fff; border-color:var(--brand); }
        .notice { padding:12px 14px; border-radius:8px; margin-bottom:16px; }
        .notice.success { background:#dcfce7; color:#166534; }
        .notice.error { background:#fee2e2; color:#991b1b; }
        .modal { display:none; position:fixed; inset:0; z-index:100; background:rgba(15,23,42,.58); padding:20px; }
        .modal.open { display:grid; place-items:center; }
        .modal-dialog { width:min(620px,100%); max-height:90vh; overflow:auto; background:var(--surface); color:var(--text); border-radius:12px; box-shadow:0 25px 60px #0005; }
        .modal-header { display:flex; justify-content:space-between; align-items:center; padding:16px 18px; border-bottom:1px solid var(--border); }
        .modal-header h2 { margin:0; font-size:18px; }
        .modal-body { padding:18px; }
        .modal-footer { display:flex; justify-content:flex-end; gap:8px; padding:14px 18px; border-top:1px solid var(--border); }
        .toast-stack { position:fixed; right:18px; bottom:18px; z-index:120; display:grid; gap:8px; }
        .toast { min-width:280px; background:#172033; color:#fff; border-radius:9px; padding:12px 14px; box-shadow:0 12px 35px #0004; }
        .mobile-overlay { display:none; }
        @media (max-width: 1100px) { .kpi-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
        @media (max-width: 800px) {
            .app-shell { grid-template-columns:1fr; }
            .main-region { grid-column:1; }
            .sidebar { transform:translateX(-100%); }
            .sidebar.mobile-open { transform:translateX(0); }
            .mobile-overlay.open { display:block; position:fixed; inset:0; z-index:35; background:#0008; }
            .topbar { padding:0 14px; }
            .topbar-search { display:none; }
            .topbar-actions .quick-label { display:none; }
            .content { padding:16px 12px; }
            .page-header { flex-direction:column; }
            .grid-2 { grid-template-columns:1fr; }
        }
        .eyebrow{display:inline-block;color:#059669;font-size:10px;font-weight:800;letter-spacing:.16em;margin-bottom:8px}
        :root{--brand:#059669;--brand-hover:#047857}
        .nav-link.active{background:linear-gradient(110deg,#047857,#059669)}
        .brand-mark{background:linear-gradient(135deg,#34d399,#047857)}
        .live-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#10b981;box-shadow:0 0 0 4px #10b98122;margin-right:5px}
        .dashboard-panels{margin-top:16px}.panel-subtitle{margin:4px 0 0;color:var(--muted);font-size:12px}
        .panel-tag{font-size:11px;font-weight:700;color:#047857;background:#d1fae5;border-radius:99px;padding:5px 9px}
        [data-theme=dark] .panel-tag{background:#064e3b;color:#a7f3d0}
        .rank-list{display:grid;gap:17px}.rank-label{display:flex;justify-content:space-between;gap:12px;margin-bottom:7px}.rank-label span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text)}.rank-label strong{font-variant-numeric:tabular-nums}
        .rank-track{height:7px;background:var(--surface-2);border-radius:99px;overflow:hidden}.rank-track span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#34d399,#059669)}
        .country-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.country-list div,.device-stat{display:flex;justify-content:space-between;gap:8px;padding:10px 12px;border:1px solid var(--border);border-radius:9px;background:var(--surface-2)}
        .mini-heading{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:0 0 10px}.device-heading{margin-top:18px}.device-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.device-stat{display:grid}.device-stat strong{font-size:19px}
        .muted-copy,.empty-state{color:var(--muted);font-size:13px}.quick-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.quick-card{display:grid;gap:5px;padding:13px;border:1px solid var(--border);border-radius:10px;text-decoration:none;background:var(--surface-2);transition:transform .15s,border-color .15s}.quick-card:hover{transform:translateY(-2px);border-color:#10b981}.quick-card small{color:var(--muted)}.quick-icon{width:30px;height:30px;display:grid;place-items:center;border-radius:9px;background:#d1fae5;color:#047857;font-size:18px;font-weight:800}
        .dashboard-recent{margin-top:16px}
        @media(max-width:800px){.country-list,.device-grid{grid-template-columns:1fr 1fr}.quick-grid{grid-template-columns:1fr 1fr}.rank-label span{max-width:220px}}
    </style>
</head>
<body>
<div class="mobile-overlay" id="mobileOverlay"></div>
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
        <div class="brand-row">
            <div class="brand-mark">A</div>
            <div class="brand-name">AAF Control</div>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($nav as $sectionName => $items): ?>
                <section class="nav-section">
                    <div class="nav-section-name"><?= htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php foreach ($items as $key => $item): ?>
                        <?php if ($layoutHasPermission($navPermissions[$key] ?? '')): ?>
                        <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= $item['href'] ?>" title="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="nav-icon" aria-hidden="true">•</span>
                            <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="main-region">
        <header class="topbar">
            <button class="icon-button" id="sidebarToggle" type="button" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
            <div class="topbar-search"><input id="adminSearch" type="search" placeholder="Search administration…" aria-label="Search administration"></div>
            <div class="topbar-actions">
                <button class="button secondary" id="themeToggle" type="button" aria-label="Toggle dark mode">◐ <span class="quick-label">Theme</span></button>
                <?php if ($layoutHasPermission('diagnostics.view')): ?><a class="button secondary" href="/admin/diagnostics"><span class="quick-label">System status</span></a><?php endif; ?>
                <?php if ($layoutHasPermission('backups.view')): ?><a class="button" href="/admin/backups"><span class="quick-label">Create backup</span></a><?php endif; ?>
                <div class="avatar" title="Administrator">SA</div>
            </div>
        </header>
        <main class="content">
            <?php if (is_string($flash) && $flash !== ''): ?>
                <div class="notice success" role="status"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?= $content ?? '' ?>
        </main>
        <footer class="admin-footer" style="padding:16px 24px;color:var(--muted);font-size:12px;border-top:1px solid var(--border)">
            AAF SEO Platform · Version <?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?>
        </footer>
    </div>
</div>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<script nonce="<?= $cspNonce ?>">
const root = document.documentElement;
const savedTheme = localStorage.getItem('aaf-admin-theme');
if (savedTheme === 'dark') root.dataset.theme = 'dark';
document.getElementById('themeToggle').addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('aaf-admin-theme', root.dataset.theme);
});
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('mobileOverlay');
const sidebarToggle = document.getElementById('sidebarToggle');
const appShell = document.querySelector('.app-shell');
const setMobileNavigation = open => {
    sidebar.classList.toggle('mobile-open', open);
    overlay.classList.toggle('open', open);
    sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
};
const mobileNavigationQuery = window.matchMedia('(max-width: 800px)');
sidebarToggle.setAttribute('aria-expanded', mobileNavigationQuery.matches ? 'false' : 'true');
sidebarToggle.addEventListener('click', () => {
    if (mobileNavigationQuery.matches) {
        setMobileNavigation(!sidebar.classList.contains('mobile-open'));
    } else {
        const collapsed = appShell.classList.toggle('sidebar-collapsed');
        sidebar.classList.toggle('collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }
});
overlay.addEventListener('click', () => setMobileNavigation(false));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
        setMobileNavigation(false);
        sidebarToggle.focus();
    }
});
window.addEventListener('resize', () => {
    setMobileNavigation(false);
    if (mobileNavigationQuery.matches) {
        appShell.classList.remove('sidebar-collapsed');
        sidebar.classList.remove('collapsed');
        sidebarToggle.setAttribute('aria-expanded', 'false');
    } else {
        sidebarToggle.setAttribute('aria-expanded', sidebar.classList.contains('collapsed') ? 'false' : 'true');
    }
});
document.querySelectorAll('[data-modal-open]').forEach(button => button.addEventListener('click', () => {
    const modal = document.querySelector(button.dataset.modalOpen);
    if (modal) { modal.classList.add('open'); modal.querySelector('input, select, button')?.focus(); }
}));
document.querySelectorAll('[data-modal-close]').forEach(button => button.addEventListener('click', () => button.closest('.modal')?.classList.remove('open')));
document.querySelectorAll('.modal').forEach(modal => modal.addEventListener('mousedown', event => {
    if (event.target === modal) modal.classList.remove('open');
}));
function toast(message) {
    const item = document.createElement('div');
    item.className = 'toast';
    item.textContent = message;
    document.getElementById('toastStack').appendChild(item);
    setTimeout(() => item.remove(), 4000);
}
document.querySelectorAll('[data-admin-print]').forEach(button => button.addEventListener('click', () => window.print()));
document.getElementById('adminSearch').addEventListener('keydown', event => {
    if (event.key === 'Enter') {
        const term = event.currentTarget.value.trim();
        if (term) toast('Searching administration: ' + term);
    }
});
</script>
</body>
</html>
