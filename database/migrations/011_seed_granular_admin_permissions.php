<?php

declare(strict_types=1);


/**
 * Add the fine-grained permission catalogue used by AAF AdminPermissionMap.
 * The Super Admin wildcard remains the only grant that bypasses per-area
 * permissions; other roles receive only the explicit permissions assigned.
 */
return [
    'up' => static function (PDO $pdo): void {
        $permissions = [
            ['View dashboard', 'dashboard.view'],
            ['View analytics', 'analytics.view'],
            ['View visitor IP and browser identifiers', 'analytics.identifiers.view'],
            ['View license', 'license.view'],
            ['Manage license', 'license.manage'],
            ['View tools', 'tools.view'],
            ['Manage tools', 'tools.manage'],
            ['View users', 'users.view'],
            ['Manage users', 'users.manage'],
            ['View roles', 'roles.view'],
            ['Manage roles', 'roles.manage'],
            ['View categories', 'categories.view'],
            ['Manage categories', 'categories.manage'],
            ['View settings', 'settings.view'],
            ['Manage settings', 'settings.manage'],
            ['View SMTP settings', 'smtp.view'],
            ['Manage SMTP settings', 'smtp.manage'],
            ['View cache', 'cache.view'],
            ['Manage cache', 'cache.manage'],
            ['View logs', 'logs.view'],
            ['View audit trail', 'audit.view'],
            ['View backups', 'backups.view'],
            ['Create backups', 'backups.create'],
            ['Restore backups', 'backups.restore'],
            ['Download backups', 'backups.download'],
            ['View private file workspace', 'workspace.view'],
            ['Manage private workspace files', 'workspace.manage'],
            ['Download private workspace files', 'workspace.download'],
            ['View themes', 'themes.view'],
            ['Manage themes', 'themes.manage'],
            ['View add-ons', 'addons.view'],
            ['Install add-ons', 'addons.install'],
            ['Manage add-ons', 'addons.manage'],
            ['Rollback add-ons', 'addons.rollback'],
            ['Manage add-on licenses', 'addons.license'],
            ['View advertisements', 'ads.view'],
            ['Manage advertisements', 'ads.manage'],
            ['Manage ads.txt', 'ads.txt.manage'],
            ['Manage consent settings', 'ads.gdpr.manage'],
            ['View SEO settings', 'seo.view'],
            ['Manage robots.txt', 'seo.robots.manage'],
            ['Manage sitemap', 'seo.sitemap.manage'],
            ['Manage redirects', 'seo.redirects.manage'],
            ['View blog', 'blog.view'],
            ['Manage blog', 'blog.manage'],
            ['View diagnostics', 'diagnostics.view'],
            ['View integrity status', 'system.integrity.view'],
            ['Manage integrity snapshots', 'system.integrity.manage'],
            ['View update status', 'system.updates.view'],
            ['Manage updates', 'system.updates.manage'],
            ['Rollback updates', 'system.updates.rollback'],
            ['Manage maintenance mode', 'system.maintenance.manage'],
            ['Manage recovery mode', 'system.recovery.manage'],
        ];

        $statement = $pdo->prepare('INSERT IGNORE INTO permissions (name, slug) VALUES (?, ?)');
        foreach ($permissions as [$name, $slug]) {
            $statement->execute([$name, $slug]);
        }
    },
];
