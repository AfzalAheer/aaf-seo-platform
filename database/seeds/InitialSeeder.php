<?php

declare(strict_types=1);

namespace Database\Seeds;

use PDO;

final class InitialSeeder
{
    public function run(PDO $pdo, string $adminName, string $adminEmail, string $passwordHash): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->exec("INSERT IGNORE INTO roles (name, slug) VALUES ('Super Admin','super-admin'), ('Administrator','administrator'), ('User','user'), ('Blog Writer','blog-writer'), ('Blog Editor','blog-editor')");
            $permissionDefinitions = [
                'Full administration' => 'admin.*',
                'View dashboard' => 'dashboard.view',
                'View analytics' => 'analytics.view',
                'View visitor IP and browser identifiers' => 'analytics.identifiers.view',
                'View license' => 'license.view',
                'Manage license' => 'license.manage',
                'View tools' => 'tools.view',
                'Manage tools' => 'tools.manage',
                'View users' => 'users.view',
                'Manage users' => 'users.manage',
                'View roles' => 'roles.view',
                'Manage roles' => 'roles.manage',
                'View categories' => 'categories.view',
                'Manage categories' => 'categories.manage',
                'View settings' => 'settings.view',
                'Manage settings' => 'settings.manage',
                'View SMTP settings' => 'smtp.view',
                'Manage SMTP settings' => 'smtp.manage',
                'Manage safe system cleanup' => 'system.cleanup.manage',
                'View cache' => 'cache.view',
                'Manage cache' => 'cache.manage',
                'View logs' => 'logs.view',
                'View audit trail' => 'audit.view',
                'View administrator sign-in history' => 'auth.audit.view',
                'View approved database tables' => 'database.view',
                'Manage approved database records' => 'database.manage',
                'View backups' => 'backups.view',
                'Create backups' => 'backups.create',
                'Restore backups' => 'backups.restore',
                'Download backups' => 'backups.download',
                'View private File Manager' => 'filemanager.view',
                'Manage private File Manager files' => 'filemanager.manage',
                'Download private File Manager files' => 'filemanager.download',
                'Recover File Manager files and snapshots' => 'filemanager.recover',
                'View private file workspace' => 'workspace.view',
                'Manage private workspace files' => 'workspace.manage',
                'Download private workspace files' => 'workspace.download',
                'View themes' => 'themes.view',
                'Manage themes' => 'themes.manage',
                'View add-ons' => 'addons.view',
                'Install add-ons' => 'addons.install',
                'Manage add-ons' => 'addons.manage',
                'Rollback add-ons' => 'addons.rollback',
                'Manage add-on licenses' => 'addons.license',
                'View advertisements' => 'ads.view',
                'Manage advertisements' => 'ads.manage',
                'Manage ads.txt' => 'ads.txt.manage',
                'Manage consent settings' => 'ads.gdpr.manage',
                'View SEO settings' => 'seo.view',
                'Manage robots.txt' => 'seo.robots.manage',
                'Manage sitemap' => 'seo.sitemap.manage',
                'Manage redirects' => 'seo.redirects.manage',
                'View CMS pages' => 'pages.view',
                'Manage CMS pages' => 'pages.manage',
                'Publish and schedule CMS pages' => 'pages.publish',
                'View blog' => 'blog.view',
                'Manage blog' => 'blog.manage',
                'Write Blog drafts' => 'blog.write',
                'Publish Blog articles' => 'blog.publish',
                'Moderate Blog comments' => 'blog.moderate',
                'View diagnostics' => 'diagnostics.view',
                'View integrity status' => 'system.integrity.view',
                'Manage integrity snapshots' => 'system.integrity.manage',
                'View update status' => 'system.updates.view',
                'Manage updates' => 'system.updates.manage',
                'Rollback updates' => 'system.updates.rollback',
                'Manage maintenance mode' => 'system.maintenance.manage',
                'Manage recovery mode' => 'system.recovery.manage',
            ];
            $permissionInsert = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
            foreach ($permissionDefinitions as $permissionName => $permissionSlug) {
                $permissionInsert->execute([$permissionName, $permissionSlug]);
            }
            $roleId = (int) $pdo->query("SELECT id FROM roles WHERE slug='super-admin' LIMIT 1")->fetchColumn();
            $permissionId = (int) $pdo->query("SELECT id FROM permissions WHERE slug='admin.*' LIMIT 1")->fetchColumn();
            $statement = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            $statement->execute([$roleId, $permissionId]);
            $statement = $pdo->prepare('INSERT INTO users (role_id,name,email,password_hash,status,email_verified_at) VALUES (?, ?, ?, ?, "active", UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name), password_hash=VALUES(password_hash), role_id=VALUES(role_id)');
            $statement->execute([$roleId, $adminName, strtolower(trim($adminEmail)), $passwordHash]);
            $categories = [
                'seo' => 'SEO',
                'text' => 'Text',
                'image' => 'Image',
                'developer' => 'Developer',
                'calculator' => 'Calculator',
            ];
            $categoryIds = [];
            foreach ($categories as $slug => $name) {
                $pdo->prepare('INSERT INTO tool_categories (slug,name,is_active) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1')->execute([$slug, $name]);
                $categoryIds[$slug] = (int) $pdo->query("SELECT id FROM tool_categories WHERE slug=" . $pdo->quote($slug))->fetchColumn();
            }
            $tools = [
                'seo' => ['meta-tag-generator'=>'Meta Tag Generator','keyword-density'=>'Keyword Density Checker','robots-txt-generator'=>'Robots.txt Generator','sitemap-builder'=>'Sitemap Builder','slug-generator'=>'Slug Generator','serp-preview'=>'SERP Preview','redirect-generator'=>'Redirect Generator','canonical-url-generator'=>'Canonical URL Generator'],
                'text' => ['word-counter'=>'Word Counter','case-converter'=>'Case Converter','lorem-ipsum'=>'Lorem Ipsum Generator','text-reverser'=>'Text Reverser','remove-duplicates'=>'Remove Duplicate Lines','whitespace-cleaner'=>'Whitespace Cleaner','markdown-preview'=>'Markdown Preview'],
                'image' => ['image-resizer'=>'Image Resizer','image-cropper'=>'Image Cropper','image-compressor'=>'Image Compressor','format-converter'=>'Format Converter','watermark-tool'=>'Watermark Tool','base64-image'=>'Base64 Image'],
                'developer' => ['json-formatter'=>'JSON Formatter','regex-tester'=>'Regex Tester','hash-generator'=>'Hash Generator','uuid-generator'=>'UUID Generator','timestamp-converter'=>'Timestamp Converter','url-encoder'=>'URL Encoder/Decoder'],
                'calculator' => ['percentage-calculator'=>'Percentage Calculator','loan-calculator'=>'Loan Calculator','bmi-calculator'=>'BMI Calculator','age-calculator'=>'Age Calculator','unit-converter'=>'Unit Converter'],
            ];
            $toolStatement = $pdo->prepare('INSERT INTO tools (category_id,slug,name,class_name,is_active) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id),name=VALUES(name),class_name=VALUES(class_name),is_active=1');
            foreach ($tools as $category => $entries) {
                foreach ($entries as $slug => $name) {
                    $toolStatement->execute([$categoryIds[$category], $slug, $name, 'App\\Tools\\' . ucfirst($category) . '\\' . str_replace(' ', '', ucwords(str_replace('-', ' ', $slug)))]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}
