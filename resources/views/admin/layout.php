<?php
$csrf = htmlspecialchars($_SESSION['_aaf_csrf'] ?? '', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8');
$active = $active ?? 'dashboard';
$title = $title ?? 'Administration';
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
$appVersionConfig = require dirname(__DIR__, 3) . '/config/app.php';
$appVersion = (string) ($appVersionConfig['version'] ?? 'Unknown');
$layoutUser = ['name' => 'Administrator', 'email' => '', 'avatar' => ''];
try {
    $profileQuery = $this->pdo->prepare('SELECT name, email, avatar FROM users WHERE id = ? LIMIT 1');
    $profileQuery->execute([(int) ($_SESSION['aaf_user_id'] ?? 0)]);
    $profile = $profileQuery->fetch(\PDO::FETCH_ASSOC);
    if (is_array($profile)) {
        $layoutUser = array_merge($layoutUser, $profile);
    }
} catch (\Throwable $exception) {
    error_log('[AAF admin layout] Profile summary unavailable: ' . $exception->getMessage());
}
$layoutUserName = (string) ($layoutUser['name'] ?: 'Administrator');
$layoutUserInitial = strtoupper(substr($layoutUserName, 0, 1));
$layoutUserAvatar = (string) ($layoutUser['avatar'] ?? '');
$layoutScriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$layoutBasePath = '';
if (is_string($layoutScriptPath) && preg_match('~^(.*?)/index\.php$~D', $layoutScriptPath, $layoutScriptMatch) === 1) {
    $layoutBasePath = rtrim((string) $layoutScriptMatch[1], '/');
} else {
    $layoutAppUrl = trim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')));
    $layoutUrlPath = parse_url($layoutAppUrl, PHP_URL_PATH);
    if (is_string($layoutUrlPath) && $layoutUrlPath !== '' && $layoutUrlPath !== '/') {
        $layoutBasePath = rtrim($layoutUrlPath, '/');
    }
}
if ($layoutBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $layoutBasePath) !== 1) {
    $layoutBasePath = '';
}
$layoutUserAvatarSafe = preg_match('~^/uploads/admin-avatars/[a-f0-9]{40}\\.webp$~', $layoutUserAvatar)
    ? $layoutBasePath . $layoutUserAvatar
    : '';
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
        array_map('strval', $layoutPermissionQuery->fetchAll(\PDO::FETCH_COLUMN)),
        true
    );
} catch (\Throwable $exception) {
    error_log('[AAF admin layout] Navigation permissions unavailable: ' . $exception->getMessage());
}
$layoutHasPermission = static function (string $permission) use ($layoutPermissions): bool {
    return isset($layoutPermissions[$permission]) || isset($layoutPermissions['admin.*']);
};

$currentAdminPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin'), PHP_URL_PATH) ?: '/admin';
$navPathIsActive = static function (string $href) use ($currentAdminPath, $layoutBasePath): bool {
    $hrefPath = parse_url($href, PHP_URL_PATH) ?: '/';
    return ($layoutBasePath . $hrefPath) === $currentAdminPath;
};
$layoutHref = static fn (string $href): string => $layoutBasePath . (str_starts_with($href, '/') ? $href : '/' . $href);

$navPermissions = [];

$menuItems = [
    ['type' => 'link', 'key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/admin', 'icon' => 'dashboard', 'permission' => 'dashboard.view'],
    [
        'type' => 'accordion', 'key' => 'manage-site', 'label' => 'Manage Site', 'icon' => 'settings',
        'children' => [
            ['key' => 'basic-settings', 'label' => 'Basic Settings', 'href' => '/admin/basic-settings', 'permission' => 'settings.view'],
            ['key' => 'maintenance-mode', 'label' => 'Maintenance Mode', 'href' => '/admin/maintenance-mode', 'permission' => 'diagnostics.view'],
            ['key' => 'security-policies', 'label' => 'Captcha & Security Policies', 'href' => '/admin/security/policies', 'permission' => 'security.policy.view'],
            ['key' => 'ip-access', 'label' => 'Ban IP Address', 'href' => '/admin/ip-access', 'permission' => 'security.ip.view'],
            ['key' => 'adblock-diagnostics', 'label' => 'Adblock Detection', 'href' => '/admin/adblock-diagnostics', 'permission' => 'diagnostics.view'],
            ['key' => 'features', 'label' => 'Feature Flags', 'href' => '/admin/features', 'permission' => 'features.view'],
            ['key' => 'settings-registry', 'label' => 'Settings Registry', 'href' => '/admin/settings', 'permission' => 'settings.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'analytics-group', 'label' => 'Analytics', 'icon' => 'chart',
        'children' => [
            ['key' => 'analytics-overview', 'label' => 'Overview', 'href' => '/admin#analytics', 'permission' => 'analytics.view'],
            ['key' => 'analytics-report', 'label' => 'Overall Report', 'href' => '/admin/analytics', 'permission' => 'analytics.view'],
            ['key' => 'visitor-log', 'label' => 'Visitors Log / Insights', 'href' => '/admin/visitors', 'permission' => 'analytics.view'],
            ['key' => 'audit-history', 'label' => 'Audit History', 'href' => '/admin/audit', 'permission' => 'audit.view'],
            ['key' => 'analytics-reports', 'label' => 'Analytics Reports', 'href' => '/admin/reports', 'permission' => 'analytics.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'seo-tools', 'label' => 'SEO Tools', 'icon' => 'box',
        'children' => [
            ['key' => 'tools-management', 'label' => 'Manage Tools', 'href' => '/admin/tools', 'permission' => 'tools.view'],
            ['key' => 'bulk-tool-controls', 'label' => 'Bulk Tool Controls', 'href' => '/admin/tools#bulkTools', 'permission' => 'tools.manage'],
            ['key' => 'categories', 'label' => 'Tool Categories', 'href' => '/admin/categories', 'permission' => 'categories.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'blog-pages', 'label' => 'Blog & Pages', 'icon' => 'edit',
        'children' => [
            ['key' => 'blog-cms', 'label' => 'Blog CMS', 'href' => '/admin/blog', 'permission' => 'blog.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'google-ai', 'label' => 'Google Search & AI', 'icon' => 'search',
        'children' => [
            ['key' => 'google-search-api', 'label' => 'Google Custom Search API', 'href' => '/admin/google-search', 'permission' => 'google_search.view'],
            ['key' => 'addons', 'label' => 'Addon Tools / AI Extensions', 'href' => '/admin/addons', 'permission' => 'addons.view'],
        ],
    ],
    ['type' => 'link', 'key' => 'ads', 'label' => 'Advertisements', 'href' => '/admin/ads', 'icon' => 'megaphone', 'permission' => 'ads.view'],
    [
        'type' => 'accordion', 'key' => 'email-setup', 'label' => 'Email Setup', 'icon' => 'mail',
        'children' => [
            ['key' => 'send-email', 'label' => 'Send Email', 'href' => '/admin/send-email', 'permission' => 'mail.send'],
            ['key' => 'mail-templates', 'label' => 'Email Templates', 'href' => '/admin/mail-templates', 'permission' => 'mail.templates.view'],
            ['key' => 'mail-settings', 'label' => 'Mail / SMTP Settings', 'href' => '/admin/smtp', 'permission' => 'smtp.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'users-admins', 'label' => 'Users & Admins', 'icon' => 'users',
        'children' => [
            ['key' => 'users', 'label' => 'Manage Users', 'href' => '/admin/users', 'permission' => 'users.view'],
            ['key' => 'user-settings', 'label' => 'User Settings', 'href' => '/admin/user-settings', 'permission' => 'users.preferences.view'],
            ['key' => 'administrators', 'label' => 'Administrators', 'href' => '/admin/roles', 'permission' => 'roles.view'],
            ['key' => 'admin-account', 'label' => 'Admin Account', 'href' => '/admin/account', 'permission' => 'auth.account.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'interface-seo', 'label' => 'Interface & SEO', 'icon' => 'palette',
        'children' => [
            ['key' => 'themes', 'label' => 'Manage Themes', 'href' => '/admin/themes', 'permission' => 'themes.view'],
            ['key' => 'theme-builder', 'label' => 'Theme Builder', 'href' => '/admin/themes/builder', 'permission' => 'themes.builder.view'],
            ['key' => 'languages', 'label' => 'Localization / Languages', 'href' => '/admin/localization', 'permission' => 'localization.view'],
            ['key' => 'seo-settings', 'label' => 'Sitemap & SEO Meta', 'href' => '/admin/seo', 'permission' => 'seo.view'],
        ],
    ],
    [
        'type' => 'accordion', 'key' => 'system-addons', 'label' => 'System & Addons', 'icon' => 'database',
        'children' => [
            ['key' => 'addons-manager', 'label' => 'Addons Manager', 'href' => '/admin/addons', 'permission' => 'addons.view'],
            ['key' => 'scheduler', 'label' => 'Cron Job / Scheduler', 'href' => '/admin/scheduler', 'permission' => 'scheduler.view'],
            ['key' => 'backups', 'label' => 'Backups', 'href' => '/admin/backups', 'permission' => 'backups.view'],
            ['key' => 'cache', 'label' => 'Cache', 'href' => '/admin/cache', 'permission' => 'cache.view'],
            ['key' => 'error-logs', 'label' => 'Error Logs', 'href' => '/admin/logs', 'permission' => 'logs.view'],
            ['key' => 'diagnostics', 'label' => 'Diagnostics & PHP Info', 'href' => '/admin/miscellaneous', 'permission' => 'diagnostics.view'],
            ['key' => 'license', 'label' => 'License & Updates', 'href' => '/admin/license', 'permission' => 'license.view'],
            ['key' => 'security-audit', 'label' => 'Security Audit', 'href' => '/admin/audit', 'permission' => 'audit.view'],
        ],
    ],
];

$renderNavIcon = static function (string $name): string {
    $s = '<svg class="nav-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
        'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'cpu' => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M15 2v2M9 2v2M15 20v2M9 20v2M2 15h2M2 9h2M20 15h2M20 9h2"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'edit' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/>',
        'palette' => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
        'map' => '<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/>',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'folder-open' => '<path d="m6 14 1.5-2.9A2 2 0 0 1 9.24 10H20a2 2 0 0 1 1.94 2.5l-1.54 6a2 2 0 0 1-1.95 1.5H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H18a2 2 0 0 1 2 2v2"/>',
        'sliders' => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'puzzle' => '<path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.968-.925a2.501 2.501 0 1 0-3.214 3.214c.446.166.855.497.925.968a.979.979 0 0 1-.276.837l-1.61 1.61a2.404 2.404 0 0 1-1.705.707 2.402 2.402 0 0 1-1.704-.706l-1.568-1.568a1.026 1.026 0 0 0-.877-.29c-.493.074-.84.504-1.02.968a2.5 2.5 0 1 1-3.237-3.237c.464-.18.894-.527.967-1.02a1.026 1.026 0 0 0-.289-.877l-1.568-1.568A2.402 2.402 0 0 1 1.998 12c0-.617.236-1.234.706-1.704L4.23 8.77c.24-.24.581-.353.917-.303.515.077.877.528 1.073 1.01a2.5 2.5 0 1 0 3.259-3.259c-.482-.196-.933-.558-1.01-1.073-.05-.336.062-.676.303-.917l1.525-1.525A2.402 2.402 0 0 1 12 1.998c.617 0 1.234.236 1.704.706l1.568 1.568c.23.23.556.338.877.29.493-.074.84-.504 1.02-.968a2.5 2.5 0 1 1 3.237 3.237c-.464.18-.894.527-.967 1.02Z"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'activity' => '<path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
        'archive' => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
    ];
    return $s . ($paths[$name] ?? '<circle cx="12" cy="12" r="4"/>') . '</svg>';
};
?>
<!doctype html>
<html lang="en" dir="ltr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · AAF Admin</title>
    <style nonce="<?= $cspNonce ?>">
        :root {
            --brand: #10b981;
            --brand-hover: #059669;
            --bg: #ecf0f5;
            --surface: #ffffff;
            --surface-2: #f9fafc;
            --text: #1e293b;
            --muted: #64748b;
            --border: #d2d6de;
            --border-light: #e5e7eb;
            --sidebar: #222d32;
            --sidebar-header: #047857;
            --sidebar-active: #1e282c;
            --sidebar-sub: #2c3b41;
            --sidebar-text: #b8c7ce;
            --success: #059669;
            --success-soft: #dcfce7;
            --warning: #f39c12;
            --warning-soft: #fef3c7;
            --danger: #dd4b39;
            --danger-soft: #fee2e2;
            --shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 76px;
            --header-height: 54px;
        }
        [data-theme="dark"] {
            --brand: #34d399;
            --brand-hover: #6ee7b7;
            --bg: #0f172a;
            --surface: #1e293b;
            --surface-2: #162032;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --border: #334155;
            --border-light: #293548;
            --sidebar: #111827;
            --sidebar-header: #064e3b;
            --sidebar-active: #1f2937;
            --sidebar-sub: #182230;
            --sidebar-text: #cbd5e1;
            --success-soft: rgba(0, 166, 90, 0.18);
            --warning-soft: rgba(243, 156, 18, 0.18);
            --danger-soft: rgba(221, 75, 57, 0.18);
            --shadow: 0 4px 16px rgba(0, 0, 0, 0.30);
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { height: 100%; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            min-height: 100%;
            overflow-x: clip;
            background: var(--bg);
            color: var(--text);
            font: 14px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        a { color: inherit; }
        button, input, select, textarea { font: inherit; }
        button, .button { border: 0; border-radius: 8px; cursor: pointer; transition: background-color .15s ease, color .15s ease; }
        .button, button.primary {
            background: var(--brand);
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            min-height: 34px;
            padding: 6px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }
        .button:hover, button.primary:hover { background: var(--brand-hover); }
        .button.secondary, button.secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .button.secondary:hover, button.secondary:hover { background: var(--surface-2); }
        .button.danger, button.danger { background: var(--danger); color: #ffffff; }
        :focus-visible { outline: 2px solid #f59e0b; outline-offset: 2px; }

        /* Shell Grid */
        .app-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: var(--sidebar-width) minmax(0, 1fr);
            transition: grid-template-columns .2s ease;
        }
        .app-shell.sidebar-collapsed { grid-template-columns: 76px minmax(0,1fr); }

        /* AfzalAheer Charcoal Sidebar */
        .sidebar {
            position: fixed;
            inset-block: 0;
            inset-inline-start: 0;
            width: var(--sidebar-width);
            background: var(--sidebar);
            color: var(--sidebar-text);
            z-index: 40;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
            transition: width .2s ease, transform .22s ease;
        }
        .sidebar.collapsed { width: var(--sidebar-collapsed-width); }
        .brand-row {
            height: var(--header-height);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-inline: 16px;
            background: var(--sidebar-header);
            color: #ffffff;
        }
        .sidebar.collapsed .brand-row { justify-content: center; padding-inline: 0; }
        .brand-mark {
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.18);
            display: grid;
            place-items: center;
            color: #ffffff;
            font-weight: 800;
            font-size: 15px;
        }
        .brand-name { color: #ffffff; font-size: 16px; font-weight: 700; white-space: nowrap; }
        .sidebar-profile {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .sidebar-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            flex-shrink: 0;
            background: linear-gradient(135deg, #00c0ef, #3c8dbc);
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 13px;
        }
        .sidebar-profile-meta { min-width: 0; }
        .sidebar-profile { color: inherit; text-decoration: none; }
        .profile-avatar-image { object-fit: cover; border: 2px solid rgba(255,255,255,.25); }
        .topbar-account { position: relative; }
        .topbar-account-trigger { display:flex; align-items:center; gap:8px; min-height:40px; padding:4px 8px; border-radius:9px; cursor:pointer; list-style:none; color:#fff; }
        .topbar-account-trigger::-webkit-details-marker { display:none; }
        .topbar-account-trigger:hover { background:rgba(255,255,255,.16); }
        .topbar-account-avatar { width:30px; height:30px; border-radius:50%; object-fit:cover; display:grid; place-items:center; background:#d1fae5; color:#065f46; font-size:12px; font-weight:800; border:1px solid rgba(255,255,255,.35); }
        .topbar-account-name { max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12px; font-weight:600; }
        .topbar-account-chevron { font-size:15px; opacity:.85; }
        .topbar-account-menu { position:absolute; top:calc(100% + 8px); inset-inline-end:0; z-index:100; min-width:210px; padding:6px; border:1px solid var(--border); border-radius:10px; background:var(--surface); box-shadow:var(--shadow); }
        .topbar-account-menu a,.topbar-account-menu button { display:block; width:100%; padding:10px 11px; text-align:start; border-radius:7px; color:var(--text); background:transparent; text-decoration:none; font-size:13px; }
        .topbar-account-menu a:hover,.topbar-account-menu button:hover { background:var(--surface-2); }
        .topbar-account-menu form { margin:0; }
        .sidebar-profile .sidebar-avatar { flex-shrink:0; }

        .sidebar-profile-meta strong { display: block; color: #ffffff; font-size: 13.5px; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-profile-status { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; color: #b8c7ce; margin-top: 2px; }
        .sidebar-profile-dot { width: 8px; height: 8px; border-radius: 50%; background: #00a65a; display: inline-block; }
        .nav-heading {
            padding: 10px 15px 8px;
            font-size: 11px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #6b7c85;
            background: #1a2226;
        }
        .sidebar.collapsed .brand-name,
        .sidebar.collapsed .sidebar-profile-meta,
        .sidebar.collapsed .nav-heading,
        .sidebar.collapsed .nav-label,
        .sidebar.collapsed .nav-chevron,
        .sidebar.collapsed .nav-submenu { display: none; }
        .sidebar.collapsed .sidebar-profile { justify-content: center; padding-inline: 0; }

        .sidebar-nav { padding: 0 0 28px; flex: 1; }
        .nav-link, .nav-accordion-btn {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 40px;
            padding: 8px 15px;
            background: transparent;
            border: 0;
            border-radius: 0;
            border-inline-start: 3px solid transparent;
            color: var(--sidebar-text);
            text-decoration: none;
            text-align: start;
            font-size: 13.5px;
            font-weight: 500;
        }
        .sidebar.collapsed .nav-link,
        .sidebar.collapsed .nav-accordion-btn { justify-content: center; padding-inline: 0; }
        .nav-link:hover, .nav-accordion-btn:hover { background: var(--sidebar-active); color: #ffffff; }
        .nav-link.active, .nav-accordion.open > .nav-accordion-btn {
            background: var(--sidebar-active);
            color: #ffffff;
            border-inline-start-color: var(--brand); box-shadow: inset 3px 0 0 rgba(16,185,129,.12);
        }
        .nav-icon { width: 18px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .nav-label { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .nav-chevron { flex-shrink: 0; transition: transform .18s ease; opacity: 0.75; }
        .nav-accordion.open > .nav-accordion-btn .nav-chevron { transform: rotate(90deg); }
        [dir="rtl"] .nav-chevron { transform: rotate(180deg); }
        [dir="rtl"] .nav-accordion.open > .nav-accordion-btn .nav-chevron { transform: rotate(90deg); }
        .nav-submenu { display: block; background: var(--sidebar-sub); padding: 0; max-height: 0; overflow: hidden; opacity: 0; transition: max-height .24s ease, opacity .18s ease, padding .2s ease; }
        .nav-accordion.open > .nav-submenu { max-height: 560px; padding: 4px 0; opacity: 1; }
        .sidebar.collapsed .nav-accordion { position: relative; }
        .sidebar.collapsed .nav-accordion-btn[title]:hover::after, .sidebar.collapsed .nav-link[title]:hover::after { content: attr(title); position: fixed; inset-inline-start: calc(var(--sidebar-collapsed-width) + 8px); z-index: 120; padding: 7px 10px; border: 1px solid rgba(255,255,255,.12); border-radius: 7px; background: #0f172a; color: #fff; font-size: 12px; white-space: nowrap; box-shadow: 0 8px 24px rgba(0,0,0,.22); pointer-events: none; }
        .nav-sublink.active { position: relative; color: #fff; background: rgba(16,185,129,.12); }
        .nav-sublink.active::before { content: ''; position: absolute; inset-block: 7px; inset-inline-start: 17px; width: 3px; border-radius: 9px; background: #34d399; box-shadow: 0 0 12px rgba(52,211,153,.55); }
        .nav-sublink {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 34px;
            padding-block: 5px;
            padding-inline-start: 38px;
            padding-inline-end: 14px;
            color: #8aa4af;
            text-decoration: none;
            font-size: 13px;
        }
        .nav-sublink:hover, .nav-sublink.active { color: #ffffff; background: rgba(16,185,129,.10); }

        /* Sticky Sky-Blue Topbar */
        .main-region { grid-column: 2; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar.site-header {
            height: var(--header-height);
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-inline: 16px;
            background: var(--brand);
            color: #ffffff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.14);
        }
        [data-theme="dark"] .topbar.site-header { background: #1e3a5f; }
        .icon-button {
            width: 38px;
            height: 38px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: inline-grid;
            place-items: center;
            flex-shrink: 0;
        }
        .icon-button:hover { background: rgba(255, 255, 255, 0.22); }
        .topbar-search { max-width: 340px; flex: 1; position: relative; }
        .topbar-search input {
            width: 100%;
            height: 34px;
            min-height: 34px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border-radius: 3px;
            padding-block: 0;
            padding-inline-start: 32px;
            padding-inline-end: 10px;
            font-size: 13px;
        }
        .topbar-search input::placeholder { color: rgba(255, 255, 255, 0.78); }
        .topbar-search-icon {
            position: absolute;
            inset-block: 0;
            inset-inline-start: 9px;
            display: grid;
            place-items: center;
            color: rgba(255, 255, 255, 0.85);
            pointer-events: none;
        }
        .topbar-actions { margin-inline-start: auto; display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .topbar-btn {
            height: 34px;
            min-height: 34px;
            padding: 0 10px;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.20);
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .topbar-btn:hover { background: rgba(255, 255, 255, 0.24); }
        /* Keep inline toolbar SVGs independent of broad admin SVG rules. */
        .topbar-btn > svg, .icon-button > svg {
            display: block;
            width: 16px;
            height: 16px;
            min-width: 16px;
            max-width: 16px;
            flex: 0 0 16px;
        }
        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.32);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 12px;
        }

        /* Content & Shared Admin Subview Styles */
        .content { flex: 1; width: 100%; padding: 20px 22px 32px; max-width: 1560px; margin: 0 auto; }
        .page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
        .page-header h1 { margin: 0; font-size: 23px; font-weight: 600; line-height: 1.2; }
        .page-header p { margin: 4px 0 0; color: var(--muted); font-size: 13.5px; }
        .page-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .card, .panel { background: var(--surface); border: 1px solid var(--border-light); border-top: 3px solid var(--brand); border-radius: 12px; box-shadow: var(--shadow); }
        .card { padding: 16px; }
        .panel { overflow: hidden; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border-light); }
        .panel-header h2, .panel-header h3 { margin: 0; font-size: 15px; font-weight: 600; }
        .panel-subtitle { margin: 2px 0 0; color: var(--muted); font-size: 12px; }
        .panel-tag { font-size: 11px; font-weight: 700; color: #ffffff; background: var(--brand); border-radius: 999px; padding: 3px 9px; white-space: nowrap; }
        .panel-body { padding: 16px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
        .kpi { position: relative; min-height: 110px; }
        .kpi-label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .kpi-value { display: block; margin-top: 8px; font-size: 28px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .kpi-change { color: var(--success); font-size: 12px; }
        .live-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #00a65a; box-shadow: 0 0 0 3px rgba(0, 166, 90, 0.25); margin-inline-end: 4px; }
        .toolbar { display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap; padding: 14px 16px; border-bottom: 1px solid var(--border-light); }
        .toolbar .search-field { flex: 1 1 240px; }
        label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 13px; }
        input, select, textarea { width: 100%; min-height: 36px; border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 8px; padding: 7px 10px; }
        textarea { min-height: 110px; resize: vertical; }
        .field { margin-bottom: 14px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums; }
        th, td { text-align: start; padding: 10px 14px; border-bottom: 1px solid var(--border-light); white-space: nowrap; font-size: 13px; }
        th { color: var(--muted); background: var(--surface-2); font-size: 11.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        tbody tr:hover { background: var(--surface-2); }
        .status { display: inline-flex; align-items: center; gap: 5px; border-radius: 3px; padding: 2px 8px; font-size: 11.5px; font-weight: 700; }
        .status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .status.active, .status.success { color: var(--success); background: var(--success-soft); }
        .status.pending, .status.warning { color: var(--warning); background: var(--warning-soft); }
        .status.suspended, .status.danger { color: var(--danger); background: var(--danger-soft); }
        .pagination { display: flex; justify-content: flex-end; align-items: center; gap: 5px; padding: 12px 16px; }
        .pagination a, .pagination span { min-width: 32px; height: 32px; display: grid; place-items: center; border: 1px solid var(--border); border-radius: 3px; text-decoration: none; }
        .pagination .current { background: var(--brand); color: #fff; border-color: var(--brand); }
        .notice { padding: 11px 14px; border-radius: 3px; margin-bottom: 16px; border-inline-start: 4px solid transparent; font-size: 13.5px; }
        .notice.success { background: var(--success-soft); color: var(--success); border-inline-start-color: var(--success); }
        .notice.error { background: var(--danger-soft); color: var(--danger); border-inline-start-color: var(--danger); }
        .modal { display: none; position: fixed; inset: 0; z-index: 100; background: rgba(15, 23, 42, 0.56); padding: 20px; }
        .modal.open { display: grid; place-items: center; }
        .modal-dialog { width: min(620px, 100%); max-height: 90vh; overflow: auto; background: var(--surface); color: var(--text); border-radius: 4px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--border-light); }
        .modal-header h2 { margin: 0; font-size: 17px; }
        .modal-body { padding: 16px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 8px; padding: 12px 16px; border-top: 1px solid var(--border-light); }
        .toast-stack { position: fixed; inset-inline-end: 18px; bottom: 18px; z-index: 120; display: grid; gap: 8px; }
        .toast { min-width: 260px; background: #222d32; color: #fff; border-radius: 3px; padding: 11px 14px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35); }
        .mobile-overlay.drawer-overlay { display: none; }
        .admin-footer { padding: 14px 22px; color: var(--muted); font-size: 12px; background: var(--surface); border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }

        /* Shared Dashboard Utility Classes */
        .rank-list { display: grid; gap: 14px; }
        .rank-label { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 6px; font-size: 13px; }
        .rank-label span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .rank-track { height: 7px; background: var(--surface-2); border-radius: 99px; overflow: hidden; }
        .rank-track span { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #00c0ef, #3c8dbc); }
        .country-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .country-list div, .device-stat { display: flex; justify-content: space-between; gap: 8px; padding: 9px 11px; border: 1px solid var(--border-light); border-radius: 3px; background: var(--surface-2); }
        .mini-heading { font-size: 11.5px; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); margin: 0 0 10px; font-weight: 700; }
        .device-heading { margin-top: 16px; }
        .device-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .device-stat { display: grid; }
        .device-stat strong { font-size: 18px; }
        .muted-copy, .empty-state { color: var(--muted); font-size: 13px; margin: 0; }
        .quick-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .quick-card { display: grid; gap: 4px; padding: 12px; border: 1px solid var(--border-light); border-radius: 3px; text-decoration: none; background: var(--surface-2); }
        .quick-card:hover { border-color: var(--brand); }
        .quick-icon { width: 28px; height: 28px; display: grid; place-items: center; border-radius: 4px; background: rgba(60, 141, 188, 0.14); color: var(--brand); font-weight: 800; }

        /* Mobile & Tablet Drawer (320px - 1023px) */
        @media (max-width: 1023px) {
            .app-shell, .app-shell.sidebar-collapsed { grid-template-columns: minmax(0, 1fr); }
            .main-region { grid-column: 1; }
            .sidebar { width: min(280px, 84vw); z-index: 70; transform: translateX(-100%); box-shadow: 0 12px 35px rgba(0, 0, 0, 0.4); }
            [dir="rtl"] .sidebar { transform: translateX(100%); }
            .sidebar.mobile-open, [dir="rtl"] .sidebar.mobile-open { transform: translateX(0); }
            .mobile-overlay.drawer-overlay.open { display: block; position: fixed; inset: 0; z-index: 60; background: rgba(0, 0, 0, 0.52); }
            .topbar.site-header { padding-inline: 12px; gap: 8px; }
            .icon-button, .topbar-btn { min-width: 44px; min-height: 44px; height: 44px; }
            .topbar-search, .topbar-actions .quick-label { display: none; }
            .content { padding: 16px 12px 26px; }
            .page-header { flex-direction: column; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-2 { grid-template-columns: 1fr; }
            /* Keep the compact account control inside narrow mobile topbars. */
            .topbar-account-trigger { min-width: 38px; padding: 4px; justify-content: center; }
            .topbar-account-name, .topbar-account-chevron { display: none; }
        }
        @media (max-width: 600px) {
            .topbar.site-header { gap: 6px; padding-inline: 8px; }
            .topbar-actions { gap: 4px; }
            .topbar-actions .topbar-btn {
                width: 36px;
                min-width: 36px;
                max-width: 36px;
                padding-inline: 0;
                justify-content: center;
            }
            .topbar-actions #rtlToggle { font-size: 11px; }
            .topbar-account-trigger { width: 36px; min-width: 36px; min-height: 36px; }
            .topbar-account-avatar { width: 28px; height: 28px; }
            .topbar-actions .topbar-btn > svg { width: 16px; height: 16px; }
        }
        @media (max-width: 360px) {
            .topbar-actions #rtlToggle { font-size: 0; }
            .topbar-actions #rtlToggle::after {
                content: "↔";
                font-size: 16px;
                line-height: 1;
            }
        }
        @media (max-width: 560px) {
            .kpi-grid, .country-list, .device-grid, .quick-grid { grid-template-columns: 1fr; }
        }
        /* Mobile toolbar sizing: keep every icon visible and prevent flex wrapping. */
        @media (max-width: 600px) {
            .topbar.site-header {
                display: flex;
                flex-wrap: nowrap;
                align-items: center;
                min-width: 0;
                width: 100%;
                overflow: hidden;
            }
            .topbar.site-header > .icon-button {
                flex: 0 0 38px;
                width: 38px;
                min-width: 38px;
                max-width: 38px;
                height: 38px;
                min-height: 38px;
                padding: 0;
            }
            .topbar-actions {
                display: flex;
                flex: 0 0 auto;
                flex-wrap: nowrap;
                align-items: center;
                gap: 4px;
                min-width: 0;
                margin-inline-start: auto;
            }
            .topbar-actions .topbar-btn,
            .topbar-account-trigger {
                box-sizing: border-box;
                display: inline-flex;
                flex: 0 0 36px;
                align-items: center;
                justify-content: center;
                width: 36px;
                min-width: 36px;
                max-width: 36px;
                height: 36px;
                min-height: 36px;
                max-height: 36px;
                padding: 0;
                overflow: hidden;
            }
            .topbar-btn > svg,
            .icon-button > svg {
                display: block !important;
                box-sizing: content-box;
                flex: 0 0 16px !important;
                width: 16px !important;
                min-width: 16px !important;
                max-width: 16px !important;
                height: 16px !important;
                min-height: 16px !important;
                max-height: 16px !important;
                fill: none !important;
                stroke: currentColor !important;
                stroke-width: 2 !important;
                stroke-linecap: round !important;
                stroke-linejoin: round !important;
                vector-effect: non-scaling-stroke;
                overflow: visible;
            }
            .topbar-btn > svg *,
            .icon-button > svg * {
                fill: none !important;
                stroke: currentColor !important;
                stroke-width: 2 !important;
                vector-effect: non-scaling-stroke;
            }
            .topbar-actions .quick-label,
            .topbar-account-name,
            .topbar-account-chevron {
                display: none !important;
            }
            .topbar-account-avatar {
                display: block;
                flex: 0 0 28px;
                width: 28px;
                min-width: 28px;
                max-width: 28px;
                height: 28px;
                min-height: 28px;
                max-height: 28px;
            }
        }
        @media (max-width: 360px) {
            .topbar.site-header { padding-inline: 6px; gap: 5px; }
            .topbar-actions { gap: 3px; }
            .topbar-actions #rtlToggle { font-size: 0; }
            .topbar-actions #rtlToggle::after {
                content: "↔";
                font-size: 16px;
                line-height: 1;
            }
        }
        /* Keep the mobile menu toggle and toolbar controls together; the desktop
           auto-margin otherwise leaves a conspicuous empty strip between them. */
        @media (max-width: 600px) {
            .topbar.site-header {
                justify-content: flex-start;
            }
            .topbar.site-header > .topbar-search {
                display: none !important;
                flex: 0 0 0 !important;
                width: 0 !important;
                min-width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .topbar.site-header > .topbar-actions {
                margin-inline-start: 0 !important;
            }
            .topbar-actions #themeToggle > .theme-toggle-icon {
                width: 18px !important;
                min-width: 18px !important;
                max-width: 18px !important;
                height: 18px !important;
                min-height: 18px !important;
                max-height: 18px !important;
                stroke-width: 1.9 !important;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars($layoutBasePath . '/assets/admin/admin-dashboard.css?v=197e7dbe', ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<div class="mobile-overlay drawer-overlay" id="mobileOverlay"></div>
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
        <div class="brand-row">
            <div class="brand-mark" aria-hidden="true">A</div>
            <div class="brand-name">AAF Control</div>
        </div>
        <a class="sidebar-profile" href="<?= htmlspecialchars($layoutBasePath . '/admin/account', ENT_QUOTES, 'UTF-8') ?>" aria-label="Open administrator account">
            <?php if ($layoutUserAvatarSafe !== ''): ?><img class="sidebar-avatar profile-avatar-image" src="<?= htmlspecialchars($layoutUserAvatarSafe, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><span class="sidebar-avatar" aria-hidden="true"><?= htmlspecialchars($layoutUserInitial, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            <span class="sidebar-profile-meta">
                <strong><?= htmlspecialchars($layoutUserName, ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="sidebar-profile-status"><span class="sidebar-profile-dot" aria-hidden="true"></span> Online · My account</span>
            </span>
        </a>
        <div class="nav-heading">MAIN NAVIGATION</div>
        <nav class="sidebar-nav">
            <?php foreach ($menuItems as $item): ?>
                <?php if ($item['type'] === 'link'): ?>
                    <?php if ($layoutHasPermission($navPermissions[$item['href']] ?? $item['permission'])): ?>
                        <a class="nav-link <?= ($active === $item['key'] || $navPathIsActive($item['href'])) ? 'active' : '' ?>" href="<?= htmlspecialchars($layoutHref($item['href']), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="nav-icon"><?= $renderNavIcon($item['icon']) ?></span>
                            <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <?php
                    $visibleChildren = array_values(array_filter(
                        $item['children'],
                        static fn (array $child): bool => $layoutHasPermission($child['permission'])
                    ));
                    if ($visibleChildren === []) {
                        continue;
                    }
                    $isOpen = in_array($active, array_column($visibleChildren, 'key'), true) || count(array_filter($visibleChildren, fn (array $child): bool => $navPathIsActive($child['href']))) > 0;
                    ?>
                    <div class="nav-accordion <?= $isOpen ? 'open' : '' ?>">
                        <button type="button" class="nav-accordion-btn" data-nav-accordion aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" title="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="nav-icon"><?= $renderNavIcon($item['icon']) ?></span>
                            <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                        <div class="nav-submenu">
                            <?php foreach ($visibleChildren as $child): ?>
                                <a class="nav-sublink <?= ($active === $child['key'] || $navPathIsActive($child['href'])) ? 'active' : '' ?>" href="<?= htmlspecialchars($layoutHref($child['href']), ENT_QUOTES, 'UTF-8') ?>">
                                    <span aria-hidden="true">&#9675;</span>
                                    <span><?= htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="main-region">
        <header class="topbar site-header">
            <button class="icon-button" id="sidebarToggle" type="button" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="topbar-search">
                <span class="topbar-search-icon" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input id="adminSearch" type="search" placeholder="Search administration…" aria-label="Search administration">
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn" id="rtlToggle" type="button" aria-label="Toggle text direction" title="Switch LTR / RTL">
                    <span id="rtlLabel">LTR</span>
                </button>
                <button class="topbar-btn" id="themeToggle" type="button" aria-label="Toggle dark mode">
                    <svg class="theme-toggle-icon" id="themeToggleIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41-1.41"/></svg>
                    <span class="quick-label">Theme</span>
                </button>
                <?php if ($layoutHasPermission('diagnostics.view')): ?>
                    <a class="topbar-btn" href="<?= htmlspecialchars($layoutBasePath . '/admin/maintenance-mode', ENT_QUOTES, 'UTF-8') ?>" aria-label="Maintenance mode" title="Maintenance mode"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.2 8 10 4.6-1.8 8-5 8-10V6l-8-3Z"/><path d="M9 12h6"/></svg><span class="quick-label">Maintenance</span></a>
                <?php endif; ?>
                <?php if ($layoutHasPermission('backups.view')): ?>
                    <a class="topbar-btn" href="<?= htmlspecialchars($layoutBasePath . '/admin/backups', ENT_QUOTES, 'UTF-8') ?>" aria-label="Create backup" title="Create backup"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg><span class="quick-label">Create backup</span></a>
                <?php endif; ?>
                <details class="topbar-account">
                    <summary class="topbar-account-trigger" aria-label="Administrator account menu">
                        <?php if ($layoutUserAvatarSafe !== ''): ?><img class="topbar-account-avatar" src="<?= htmlspecialchars($layoutUserAvatarSafe, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><span class="topbar-account-avatar topbar-account-initial"><?= htmlspecialchars($layoutUserInitial, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        <span class="topbar-account-name"><?= htmlspecialchars($layoutUserName, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="topbar-account-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="topbar-account-menu">
                        <a href="<?= htmlspecialchars($layoutBasePath . '/admin/account', ENT_QUOTES, 'UTF-8') ?>">My Account &amp; Login History</a>
                        <form method="post" action="<?= htmlspecialchars($layoutBasePath . '/auth/logout', ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                            <button type="submit">Sign out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>
        <main class="content">
            <?php if (is_string($flash) && $flash !== ''): ?>
                <div class="notice success" role="status"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?= $content ?? '' ?>
        </main>
        <footer class="admin-footer">
            <span><strong>AAF SEO Platform</strong> · Version <?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
            <span>Control Center</span>
        </footer>
    </div>
</div>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<script nonce="<?= $cspNonce ?>">
const root = document.documentElement;
const savedTheme = localStorage.getItem('aaf-admin-theme');
if (savedTheme === 'dark') root.dataset.theme = 'dark';
const themeToggle = document.getElementById('themeToggle');
const themeToggleIcon = document.getElementById('themeToggleIcon');
const syncThemeToggle = () => {
    const isDark = root.dataset.theme === 'dark';
    themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggle.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggleIcon.innerHTML = isDark
        ? '<path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"/>'
        : '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>';
};
syncThemeToggle();
themeToggle.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('aaf-admin-theme', root.dataset.theme);
    syncThemeToggle();
});

const rtlToggle = document.getElementById('rtlToggle');
const rtlLabel = document.getElementById('rtlLabel');
const applyDir = dir => {
    root.setAttribute('dir', dir === 'rtl' ? 'rtl' : 'ltr');
    if (rtlLabel) rtlLabel.textContent = dir === 'rtl' ? 'RTL' : 'LTR';
};
const savedDir = localStorage.getItem('aaf-admin-dir');
if (savedDir === 'rtl' || savedDir === 'ltr') applyDir(savedDir);
rtlToggle?.addEventListener('click', () => {
    const nextDir = root.getAttribute('dir') === 'rtl' ? 'ltr' : 'rtl';
    applyDir(nextDir);
    localStorage.setItem('aaf-admin-dir', nextDir);
});

document.querySelectorAll('[data-nav-accordion]').forEach(btn => {
    btn.addEventListener('click', () => {
        const group = btn.closest('.nav-accordion');
        if (!group) return;
        const isOpen = group.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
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
const mobileNavigationQuery = window.matchMedia('(max-width: 1023px)');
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
const adminSearch = document.getElementById('adminSearch');
adminSearch?.addEventListener('keydown', event => {
    if (event.key !== 'Enter') return;
    const term = event.currentTarget.value.trim().toLocaleLowerCase();
    if (!term) return;
    // Search only links rendered for this administrator's granted permissions.
    const links = Array.from(document.querySelectorAll('.sidebar a[href]'));
    const matches = links.filter(link => link.textContent.trim().toLocaleLowerCase().includes(term));
    if (matches.length > 0) {
        const target = new URL(matches[0].getAttribute('href'), window.location.href);
        // Keep same-page section navigation in the current document. This is
        // immediate, avoids a needless full reload, and makes the destination
        // available to keyboard and assistive-technology users.
        if (target.origin === window.location.origin
            && target.pathname === window.location.pathname
            && target.hash) {
            window.location.hash = target.hash;
            document.querySelector(target.hash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        window.location.assign(target.href);
        return;
    }
    toast('No accessible admin section matches: ' + event.currentTarget.value.trim());
});
</script>
</body>
</html>
