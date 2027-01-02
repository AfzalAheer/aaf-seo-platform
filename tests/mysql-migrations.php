<?php
declare(strict_types=1);
use AAF\Database\Connection;
use AAF\Database\Migrator;
use AAF\Support\ConfigManager;
use AAF\Support\EnvLoader;
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
(new EnvLoader())->load($root . '/.env');
$config = new ConfigManager();
$config->loadDirectory($root . '/config');
$pdo = (new Connection($config->get('database')))->getPdo();
$migrator = new Migrator($pdo, $root . '/database/migrations');
function check(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
function tableExists(PDO $pdo, string $table): bool {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $s->execute([$table]); return (int) $s->fetchColumn() === 1;
}
function columnExists(PDO $pdo, string $table, string $column): bool {
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $s->execute([$table, $column]); return (int) $s->fetchColumn() === 1;
}
$ran = $migrator->migrate();
check(count($ran) === 36, 'Expected 36 fresh migrations, got ' . count($ran));
check(tableExists($pdo, 'public_comments'), 'public_comments table missing.');
check(tableExists($pdo, 'analytics_live_sessions'), 'analytics_live_sessions table missing.');
$databasePermissions = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('database.view', 'database.manage')")->fetchColumn();
check((int) $databasePermissions === 2, 'Database editor permissions missing.');
$fileManagerPermissions = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('filemanager.view','filemanager.manage','filemanager.download','filemanager.recover')")->fetchColumn();
check((int) $fileManagerPermissions === 4, 'File Manager permissions missing.');
$cleanupPermission = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug = 'system.cleanup.manage'")->fetchColumn();
check((int) $cleanupPermission === 1, 'Safe cleanup permission missing.');
check($migrator->migrate() === [], 'Migrate must be idempotent.');
check(columnExists($pdo, 'tools', 'sort_order'), 'tools.sort_order missing.');
check(columnExists($pdo, 'tools', 'meta_keywords'), 'tools.meta_keywords missing.');
check(columnExists($pdo, 'tools', 'daily_limit'), 'tools.daily_limit missing.');
check(columnExists($pdo, 'analytics_events', 'ip_encrypted') && columnExists($pdo, 'analytics_events', 'browser_name') && columnExists($pdo, 'analytics_events', 'platform_name'), 'Encrypted visitor metadata columns missing.');
check(columnExists($pdo, 'tools', 'addon_slug') && columnExists($pdo, 'tools', 'addon_tool_key'), 'Add-on tool ownership columns missing.');
check(tableExists($pdo, 'tool_slug_history'), 'tool_slug_history missing.');
check(tableExists($pdo, 'user_entitlements'), 'user_entitlements missing.');
$authPermission = $pdo->prepare('SELECT COUNT(*) FROM permissions WHERE slug = ?');
$authPermission->execute(['auth.audit.view']);
check((int) $authPermission->fetchColumn() === 1, 'auth.audit.view permission missing.');
check(tableExists($pdo, 'admin_auth_events'), 'admin_auth_events missing.');
foreach (['auth.account.view', 'auth.account.manage'] as $slug) {
    $authPermission->execute([$slug]);
    check((int) $authPermission->fetchColumn() === 1, $slug . ' permission missing.');
}

check(tableExists($pdo, 'mail_templates'), 'mail_templates missing.');
check(tableExists($pdo, 'ip_denylist'), 'ip_denylist missing.');
check(tableExists($pdo, 'locales') && tableExists($pdo, 'locale_strings'), 'Localization tables missing.');
check(tableExists($pdo, 'scheduler_runs'), 'scheduler_runs missing.');
foreach (['mail.templates.view', 'mail.templates.manage', 'security.ip.view', 'security.ip.manage', 'localization.view', 'localization.manage', 'scheduler.view', 'mail.send', 'themes.builder.view', 'themes.builder.manage', 'security.policy.view', 'security.policy.manage', 'analytics.export', 'users.preferences.view', 'users.preferences.manage', 'features.view', 'features.manage', 'google_search.view', 'google_search.manage', 'scheduler.manage'] as $slug) {
    $authPermission->execute([$slug]);
    check((int) $authPermission->fetchColumn() === 1, $slug . ' permission missing.');
}

foreach ([
    '029_add_admin_account_permissions',
    '028_register_addon_tools',
    '027_create_scheduled_tasks',
    '026_create_google_search_settings',
    '025_add_feature_flag_permissions',
    '024_create_user_preferences',
    '023_add_analytics_export_permission',
    '022_create_security_policies',
    '021_add_theme_builder_permissions',
    '020_add_admin_mail_permission',
    '019_create_scheduler_runs',
    '018_create_localization_catalog',
    '017_create_ip_denylist',
    '016_create_mail_templates',
] as $migrationName) {
    $migration = require $root . '/database/migrations/' . $migrationName . '.php';
    ($migration['down'])($pdo);
    $pdo->prepare('DELETE FROM migrations WHERE id = ?')->execute([$migrationName]);
}
check(!tableExists($pdo, 'scheduler_runs'), '019 rollback failed.');
check(!tableExists($pdo, 'locales') && !tableExists($pdo, 'locale_strings'), '018 rollback failed.');
check(!tableExists($pdo, 'ip_denylist'), '017 rollback failed.');
check(!tableExists($pdo, 'mail_templates'), '016 rollback failed.');
$reappliedNew = $migrator->migrate();
check($reappliedNew === [
    '016_create_mail_templates',
    '017_create_ip_denylist',
    '018_create_localization_catalog',
    '019_create_scheduler_runs',
    '020_add_admin_mail_permission',
    '021_add_theme_builder_permissions',
    '022_create_security_policies',
    '023_add_analytics_export_permission',
    '024_create_user_preferences',
    '025_add_feature_flag_permissions',
    '026_create_google_search_settings',
    '027_create_scheduled_tasks',
    '028_register_addon_tools',
    '029_add_admin_account_permissions',
], 'New admin module migration re-apply failed: ' . implode(', ', $reappliedNew));

check(columnExists($pdo, 'tools', 'addon_slug') && columnExists($pdo, 'tools', 'addon_tool_key'), '028 re-apply columns missing.');

$m15 = require $root . '/database/migrations/015_add_admin_auth_history_permission.php';
($m15['down'])($pdo);
$pdo->prepare('DELETE FROM migrations WHERE id = ?')->execute(['015_add_admin_auth_history_permission']);
check(!tableExists($pdo, 'admin_auth_events'), '015 rollback failed.');
$authPermission->execute(['auth.audit.view']);
check((int) $authPermission->fetchColumn() === 0, '015 permission rollback failed.');
$reapplied15 = $migrator->migrate();
check($reapplied15 === ['015_add_admin_auth_history_permission'], '015 re-apply failed.');
check(tableExists($pdo, 'admin_auth_events'), '015 re-applied table missing.');

$m14 = require $root . '/database/migrations/014_create_user_entitlements.php';
($m14['down'])($pdo);
$pdo->prepare('DELETE FROM migrations WHERE id = ?')->execute(['014_create_user_entitlements']);
$m13 = require $root . '/database/migrations/013_complete_tool_management.php';
($m13['down'])($pdo);
$pdo->prepare('DELETE FROM migrations WHERE id = ?')->execute(['013_complete_tool_management']);
check(!tableExists($pdo, 'user_entitlements'), '014 rollback failed.');
check(!tableExists($pdo, 'tool_slug_history'), '013 history rollback failed.');
check(!columnExists($pdo, 'tools', 'sort_order'), '013 sort_order rollback failed.');
check(!columnExists($pdo, 'tools', 'meta_keywords'), '013 meta_keywords rollback failed.');
$again = $migrator->migrate();
check($again === ['013_complete_tool_management', '014_create_user_entitlements'], 'Re-apply failed: ' . implode(', ', $again));
check(tableExists($pdo, 'tool_slug_history') && tableExists($pdo, 'user_entitlements'), 'Re-applied tables missing.');
check(columnExists($pdo, 'tools', 'addon_slug') && columnExists($pdo, 'tools', 'addon_tool_key'), 'Re-applied add-on ownership columns missing.');
echo "MySQL/MariaDB migrations passed: fresh install, idempotency, rollback 013/014, re-apply.\\n";
