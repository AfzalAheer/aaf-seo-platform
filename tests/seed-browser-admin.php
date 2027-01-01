<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

(new AAF\Support\EnvLoader())->load($root . '/.env');
$config = new AAF\Support\ConfigManager();
$config->loadDirectory($root . '/config');
$pdo = (new AAF\Database\Connection((array) $config->get('database')))->getPdo();

$adminEmail = strtolower(trim((string) getenv('AAF_CI_ADMIN_EMAIL')));
$adminPassword = (string) getenv('AAF_CI_ADMIN_PASSWORD');
$userEmail = strtolower(trim((string) getenv('AAF_CI_USER_EMAIL')));
$userPassword = (string) getenv('AAF_CI_USER_PASSWORD');
if ($adminEmail === '' || strlen($adminPassword) < 16 || $userEmail === '' || strlen($userPassword) < 16) {
    throw new RuntimeException('CI-only admin and standard-user credentials must be configured.');
}

require_once $root . '/database/seeds/InitialSeeder.php';
$adminHash = password_hash($adminPassword, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]);
if (!is_string($adminHash)) throw new RuntimeException('Unable to hash CI admin password.');
(new Database\Seeds\InitialSeeder())->run($pdo, 'AAF CI Administrator', $adminEmail, $adminHash);

$userRoleId = (int) $pdo->query("SELECT id FROM roles WHERE slug='user' LIMIT 1")->fetchColumn();
$userHash = password_hash($userPassword, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]);
if ($userRoleId < 1 || !is_string($userHash)) throw new RuntimeException('Unable to prepare CI standard user.');
$stmt = $pdo->prepare(
    "INSERT INTO users (role_id,name,email,password_hash,status,email_verified_at)
     VALUES (?, 'AAF CI Standard User', ?, ?, 'active', UTC_TIMESTAMP())
     ON DUPLICATE KEY UPDATE role_id=VALUES(role_id),password_hash=VALUES(password_hash),status='active',email_verified_at=UTC_TIMESTAMP()"
);
$stmt->execute([$userRoleId, $userEmail, $userHash]);

$appKey = (string) (getenv('APP_KEY') ?: '');
if ($appKey === '') throw new RuntimeException('APP_KEY is required to seed a privacy-safe online visitor.');
$onlineVisitorHash = hash_hmac('sha256', 'aaf-ci-dashboard-online-visitor|' . gmdate('Y-m-d'), $appKey);
$onlineEvent = $pdo->prepare(
    'INSERT INTO analytics_events (created_at, path, tool_slug, country_code, device_type, visitor_hash, referrer_host)
     VALUES (UTC_TIMESTAMP(), ?, NULL, NULL, ?, ?, NULL)'
);
$onlineEvent->execute(['/tools/meta-tag-generator', 'desktop', $onlineVisitorHash]);

$count = (int) $pdo->query('SELECT COUNT(*) FROM tools')->fetchColumn();
if ($count < 26) throw new RuntimeException('Expected enough seeded tools to exercise pagination; found ' . $count);
echo "Seeded isolated CI Super Admin and standard user; {$count} tools available for admin QA.\n";
