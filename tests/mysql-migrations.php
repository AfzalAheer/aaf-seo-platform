<?php
declare(strict_types=1);
use AAF\Database\Connection;
use AAF\Database\Migrator;
use App\Controllers\Admin\BackupController;
use App\Services\SitemapBuildService;
use App\Services\ScheduledTaskRunner;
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
check(count($ran) === 41, 'Expected 41 fresh migrations, got ' . count($ran));
check(tableExists($pdo, 'public_comments'), 'public_comments table missing.');
check(tableExists($pdo, 'analytics_live_sessions'), 'analytics_live_sessions table missing.');
$databasePermissions = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('database.view', 'database.manage')")->fetchColumn();
check((int) $databasePermissions === 2, 'Database editor permissions missing.');
$fileManagerPermissions = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('filemanager.view','filemanager.manage','filemanager.download','filemanager.recover')")->fetchColumn();
check((int) $fileManagerPermissions === 4, 'File Manager permissions missing.');
$cleanupPermission = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug = 'system.cleanup.manage'")->fetchColumn();
check((int) $cleanupPermission === 1, 'Safe cleanup permission missing.');
check(tableExists($pdo, 'pages'), 'Standalone pages table missing.');
check(tableExists($pdo, 'post_revisions'), 'Blog post revision table missing.');
$blogRoleCount = $pdo->query("SELECT COUNT(*) FROM roles WHERE slug IN ('blog-writer','blog-editor')")->fetchColumn();
$blogPermissionCount = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('blog.write','blog.publish','blog.moderate')")->fetchColumn();
check((int)$blogRoleCount === 2 && (int)$blogPermissionCount === 3, 'Blog Writer/Editor RBAC roles or permissions missing.');
$blogLifecycleColumns = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='posts' AND COLUMN_NAME IN ('updated_at','archived_at','deleted_at','og_title','og_description','og_image')")->fetchColumn();
check((int)$blogLifecycleColumns === 6, 'Blog lifecycle or Open Graph columns missing.');
$scheduledPageTask = $pdo->query("SELECT COUNT(*) FROM scheduled_tasks WHERE task_key='publish_scheduled_pages'")->fetchColumn();
check((int)$scheduledPageTask === 1, 'Scheduled page publishing task missing.');
$pagesPermissionCount = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug IN ('pages.view','pages.manage','pages.publish')")->fetchColumn();
check((int)$pagesPermissionCount === 3, 'Pages CMS permissions missing.');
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
// Standalone Pages CMS, sitemap XML/gzip and scheduled publication integration.
$pdo->prepare("INSERT INTO pages (title,slug,excerpt,content_html,status,published_at,menu_location,menu_order) VALUES (?,?,?,?, 'published', UTC_TIMESTAMP(), 'header', 1)")
    ->execute(['CI About Page','ci-about','A test page description.','<p>Page CMS test content.</p>']);
$sitemapBuild = (new SitemapBuildService($pdo, $root . '/storage/blog/posts.json'))->build('https://example.test');
check(str_contains($sitemapBuild['xml'], 'https://example.test/page/ci-about'), 'Published CMS page missing from sitemap XML.');
check(is_string($sitemapBuild['gzip']) && gzdecode($sitemapBuild['gzip']) === $sitemapBuild['xml'], 'Gzip sitemap does not decompress to the XML sitemap.');
$pdo->prepare("INSERT INTO pages (title,slug,content_html,status,published_at) VALUES (?,?,?,'scheduled',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE))")
    ->execute(['CI Scheduled Page','ci-scheduled','<p>Scheduled publication test.</p>']);
$pdo->prepare("INSERT INTO posts (slug,title,excerpt,content_html,status,published_at) VALUES (?,?,?,?,'scheduled',DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE))")
    ->execute(['ci-scheduled-blog','CI Scheduled Blog','Scheduled Blog test','<p>Scheduled Blog publication test.</p>']);
$pdo->exec("UPDATE scheduled_tasks SET enabled=0 WHERE task_key NOT IN ('publish_scheduled_pages','publish_scheduled_posts')");
$pdo->prepare("INSERT INTO scheduled_tasks (task_key,cron_expression,enabled,last_run_at) VALUES ('publish_scheduled_pages','* * * * *',1,NULL) ON DUPLICATE KEY UPDATE cron_expression=VALUES(cron_expression),enabled=1,last_run_at=NULL")->execute();
$pdo->prepare("INSERT INTO scheduled_tasks (task_key,cron_expression,enabled,last_run_at) VALUES ('publish_scheduled_posts','* * * * *',1,NULL) ON DUPLICATE KEY UPDATE cron_expression=VALUES(cron_expression),enabled=1,last_run_at=NULL")->execute();
$ranScheduledTasks = (new ScheduledTaskRunner())->runDue($pdo, $root, time());
check(in_array('publish_scheduled_pages', $ranScheduledTasks, true), 'Scheduled page publishing task was not due or registered.');
check(in_array('publish_scheduled_posts', $ranScheduledTasks, true), 'Scheduled Blog publishing task was not due or registered.');
$scheduledStatus = $pdo->prepare('SELECT status FROM pages WHERE slug=? LIMIT 1');
$scheduledStatus->execute(['ci-scheduled']);
check($scheduledStatus->fetchColumn() === 'published', 'Scheduled page was not published by the scheduler.');
$scheduledPostStatus = $pdo->prepare('SELECT status FROM posts WHERE slug=? LIMIT 1');
$scheduledPostStatus->execute(['ci-scheduled-blog']);
check($scheduledPostStatus->fetchColumn() === 'published', 'Scheduled Blog post was not published by the scheduler.');
$pdo->exec("DELETE FROM pages WHERE slug IN ('ci-about','ci-scheduled')");
$pdo->exec("DELETE FROM posts WHERE slug='ci-scheduled-blog'");
$pdo->exec("UPDATE scheduled_tasks SET enabled=1 WHERE task_key IN ('sitemap_rebuild','cleanup_tokens','cache_cleanup','publish_scheduled_pages','publish_scheduled_posts')");
// Disposable backup/restore rehearsal: the CI database is isolated for this job.
$backupFixture = 'aaf_backup_roundtrip_fixture';
$pdo->exec('DROP TABLE IF EXISTS ' . $backupFixture);
$pdo->exec('CREATE TABLE ' . $backupFixture . ' (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, payload VARBINARY(32) NOT NULL, label VARCHAR(80) NOT NULL) ENGINE=InnoDB');
$binaryPayload = "\x00\x01\xffAAF";
$fixtureInsert = $pdo->prepare('INSERT INTO ' . $backupFixture . ' (payload, label) VALUES (?, ?)');
$fixtureInsert->execute([$binaryPayload, 'café backup']);
$backupController = new BackupController(new Connection($config->get('database')));
$backupDir = $root . '/storage/backups';
$backupsBefore = glob($backupDir . '/*.sql') ?: [];
$backupController->createSafetySnapshotForDatabaseEditor();
$backupsAfter = glob($backupDir . '/*.sql') ?: [];
$newBackups = array_values(array_diff($backupsAfter, $backupsBefore));
check(count($newBackups) === 1, 'Signed database safety backup was not created.');
$backupPath = $newBackups[0];
$manifestPath = $backupPath . '.manifest.json';
$manifestRaw = file_get_contents($manifestPath);
$manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
check(is_array($manifest) && ($manifest['format'] ?? null) === 2, 'Backup manifest is missing or invalid.');
$applicationKey = (string)(getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? $_SERVER['APP_KEY'] ?? ''));
if (str_starts_with($applicationKey, 'base64:')) {
    $decodedKey = base64_decode(substr($applicationKey, 7), true);
    if (is_string($decodedKey) && $decodedKey !== '') $applicationKey = $decodedKey;
}
$backupSigningKey = hash_hkdf('sha256', $applicationKey, 32, 'AAF database backup manifest v1');
$manifestPayload = implode("\n", ['2', $manifest['sha256'], (string)$manifest['bytes'], $manifest['created_at']]);
check(hash_equals((string)$manifest['signature'], hash_hmac('sha256', $manifestPayload, $backupSigningKey)), 'Backup HMAC signature is invalid.');
$verifiedMethod = new ReflectionMethod(BackupController::class, 'verifiedManifest');
$verifiedMethod->setAccessible(true);
check(is_array($verifiedMethod->invoke($backupController, $backupPath)), 'Fresh backup failed integrity verification.');
$badManifest = $manifest;
$badManifest['signature'] = str_repeat('0', 64);
file_put_contents($manifestPath, json_encode($badManifest, JSON_THROW_ON_ERROR));
check($verifiedMethod->invoke($backupController, $backupPath) === null, 'Tampered manifest was accepted.');
file_put_contents($manifestPath, $manifestRaw);
$backupBytes = file_get_contents($backupPath);
check(is_string($backupBytes), 'Backup SQL could not be read for tamper testing.');
file_put_contents($backupPath, $backupBytes . "\n-- tampered");
check($verifiedMethod->invoke($backupController, $backupPath) === null, 'Tampered SQL backup was accepted.');
file_put_contents($backupPath, $backupBytes);
$statementsMethod = new ReflectionMethod(BackupController::class, 'statements');
$statementsMethod->setAccessible(true);
$pdo->prepare('UPDATE ' . $backupFixture . ' SET payload=?, label=? WHERE id=1')->execute(["\\xde\\xad", 'modified']);
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
try {
    foreach ($statementsMethod->invoke($backupController, $backupPath) as $statement) $pdo->exec($statement);
} finally {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}
$restoredFixture = $pdo->query('SELECT payload, label FROM ' . $backupFixture . ' WHERE id=1')->fetch(PDO::FETCH_ASSOC);
check(is_array($restoredFixture)
    && hash_equals($binaryPayload, (string)$restoredFixture['payload'])
    && $restoredFixture['label'] === 'café backup', 'Backup restore did not preserve binary and Unicode data.');
$pdo->exec('DROP TABLE IF EXISTS ' . $backupFixture);
@unlink($backupPath);
@unlink($manifestPath);
echo "Backup integration passed: signed manifest, tamper rejection, binary/Unicode restore rehearsal.\n";

echo "MySQL/MariaDB migrations passed: fresh install, idempotency, rollback 013/014, re-apply.\\n";
