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
            $pdo->exec("INSERT IGNORE INTO roles (name, slug) VALUES ('Super Admin','super-admin'), ('Administrator','administrator'), ('User','user')");
            $pdo->exec("INSERT IGNORE INTO permissions (name, slug) VALUES ('Full administration','admin.*')");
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
                    $toolStatement->execute([$categoryIds[$category], $slug, $name, 'App\\\\Tools\\\\' . ucfirst($category) . '\\\\' . str_replace(' ', '', ucwords(str_replace('-', ' ', $slug)))]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}
