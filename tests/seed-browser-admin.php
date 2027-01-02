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

$count = (int) $pdo->query('SELECT COUNT(*) FROM tools')->fetchColumn();
if ($count < 26) throw new RuntimeException('Expected enough seeded tools to exercise pagination; found ' . $count);
$pdo->prepare("INSERT INTO pages (title,slug,excerpt,content_html,meta_title,meta_description,status,published_at,menu_location,menu_order) VALUES (?,?,?,?,?,?,'published',UTC_TIMESTAMP(),'header',1) ON DUPLICATE KEY UPDATE title=VALUES(title),excerpt=VALUES(excerpt),content_html=VALUES(content_html),meta_title=VALUES(meta_title),meta_description=VALUES(meta_description),status='published',published_at=UTC_TIMESTAMP(),menu_location='header',menu_order=1")
    ->execute(['CI About Page','ci-about','A public CMS page for browser verification.','<p>Standalone page rendering works.</p>','CI About Page SEO','A test page description.']);
$adminId = (int)$pdo->query("SELECT id FROM users WHERE email=" . $pdo->quote($adminEmail) . " LIMIT 1")->fetchColumn();
$pdo->prepare("INSERT INTO blog_categories (slug,name,is_active) VALUES ('ci-category','CI Category',1) ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1")->execute();
$categoryId = (int)$pdo->query("SELECT id FROM blog_categories WHERE slug='ci-category' LIMIT 1")->fetchColumn();
$pdo->prepare("INSERT INTO blog_tags (slug,name) VALUES ('ci-tag','CI Tag') ON DUPLICATE KEY UPDATE name=VALUES(name)")->execute();
$tagId = (int)$pdo->query("SELECT id FROM blog_tags WHERE slug='ci-tag' LIMIT 1")->fetchColumn();
$pdo->prepare("INSERT INTO posts (author_id,category_id,slug,title,excerpt,content_html,meta_title,meta_description,status,published_at) VALUES (?,?,?,?,?,?,?,?,'published',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE author_id=VALUES(author_id),category_id=VALUES(category_id),title=VALUES(title),excerpt=VALUES(excerpt),content_html=VALUES(content_html),meta_title=VALUES(meta_title),meta_description=VALUES(meta_description),status='published',published_at=UTC_TIMESTAMP()")
    ->execute([$adminId,$categoryId,'ci-blog-post','CI Blog Article','A public blog article for browser verification.','<h2>What this verifies</h2><p>Database-backed blog rendering works.</p>','CI Blog Article SEO','A test blog description.']);
$postId = (int)$pdo->query("SELECT id FROM posts WHERE slug='ci-blog-post' LIMIT 1")->fetchColumn();
$pdo->prepare('INSERT IGNORE INTO post_tags (post_id,tag_id) VALUES (?,?)')->execute([$postId,$tagId]);
echo "Seeded isolated CI Super Admin and standard user; {$count} tools available for admin QA.\n";
