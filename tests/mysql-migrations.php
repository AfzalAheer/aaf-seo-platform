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
check(count($ran) === 14, 'Expected 14 fresh migrations, got ' . count($ran));
check($migrator->migrate() === [], 'Migrate must be idempotent.');
check(columnExists($pdo, 'tools', 'sort_order'), 'tools.sort_order missing.');
check(columnExists($pdo, 'tools', 'meta_keywords'), 'tools.meta_keywords missing.');
check(tableExists($pdo, 'tool_slug_history'), 'tool_slug_history missing.');
check(tableExists($pdo, 'user_entitlements'), 'user_entitlements missing.');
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
echo "MySQL/MariaDB migrations passed: fresh install, idempotency, rollback 013/014, re-apply.\\n";
