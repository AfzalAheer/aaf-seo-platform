<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("INSERT IGNORE INTO roles (name,slug) VALUES
            ('Super Admin','super-admin'),('Administrator','administrator'),('User','user'),
            ('Blog Writer','blog-writer'),('Blog Editor','blog-editor')");
        $insert = $pdo->prepare('INSERT IGNORE INTO permissions (name,slug) VALUES (?,?)');
        foreach ([
            ['View Blog','blog.view'],['Manage Blog','blog.manage'],
            ['Write Blog drafts','blog.write'],['Publish Blog articles','blog.publish'],
            ['Moderate Blog comments','blog.moderate'],
        ] as [$name,$slug]) $insert->execute([$name,$slug]);
        $ids = $pdo->query("SELECT slug,id FROM permissions WHERE slug IN ('blog.view','blog.manage','blog.write','blog.publish','blog.moderate')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $roles = $pdo->query("SELECT slug,id FROM roles WHERE slug IN ('super-admin','administrator','blog-writer','blog-editor')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $grant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id,permission_id) VALUES (?,?)');
        foreach (['super-admin','administrator'] as $roleSlug) {
            foreach (['blog.view','blog.manage','blog.write','blog.publish','blog.moderate'] as $permissionSlug) {
                if (isset($roles[$roleSlug],$ids[$permissionSlug])) $grant->execute([(int)$roles[$roleSlug],(int)$ids[$permissionSlug]]);
            }
        }
        foreach (['blog.view','blog.write'] as $permissionSlug) {
            if (isset($roles['blog-writer'],$ids[$permissionSlug])) $grant->execute([(int)$roles['blog-writer'],(int)$ids[$permissionSlug]]);
        }
        foreach (['blog.view','blog.write','blog.publish','blog.moderate'] as $permissionSlug) {
            if (isset($roles['blog-editor'],$ids[$permissionSlug])) $grant->execute([(int)$roles['blog-editor'],(int)$ids[$permissionSlug]]);
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("DELETE FROM role_permissions WHERE role_id IN (SELECT id FROM roles WHERE slug IN ('blog-writer','blog-editor'))");
        $pdo->exec("DELETE FROM roles WHERE slug IN ('blog-writer','blog-editor')");
        $pdo->exec("DELETE FROM permissions WHERE slug IN ('blog.write','blog.publish','blog.moderate')");
    },
];
