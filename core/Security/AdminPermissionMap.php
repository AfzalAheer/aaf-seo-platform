<?php

declare(strict_types=1);

namespace AAF\Security;

/**
 * Maps each administrative route to its least-privilege permission.
 * Authentication, authorization, and route policy are enforced by this application.
 */
final class AdminPermissionMap
{
    /** @var array<string,string> */
    private const ROUTES = [
        'GET /admin' => 'dashboard.view',
        'GET /admin/analytics' => 'analytics.view',
        'GET /admin/reports' => 'analytics.view',
        'GET /admin/visitors' => 'analytics.view',
        'GET /admin/user-settings' => 'users.preferences.view',
        'GET /admin/features' => 'features.view',
        'POST /admin/features/save' => 'features.manage',
        'POST /admin/user-settings/save' => 'users.preferences.manage',
        'GET /admin/reports/export' => 'analytics.export',
        'GET /admin/analytics/live' => 'analytics.view',
        'GET /analytics/export.json' => 'analytics.view',
        'GET /analytics/export.csv' => 'analytics.view',
        'GET /admin/license' => 'license.view',
        'POST /admin/license/refresh' => 'license.manage',
        'POST /admin/license/stage' => 'license.manage',
        'GET /admin/tools' => 'tools.view',
        'GET /admin/tools/edit' => 'tools.view',
        'POST /admin/tools/update' => 'tools.manage',
        'POST /admin/tools/bulk' => 'tools.manage',
        'GET /admin/users' => 'users.view',
        'POST /admin/users/create' => 'users.manage',
        'POST /admin/users/update' => 'users.manage',
        'POST /admin/users/status' => 'users.manage',
        'GET /admin/roles' => 'roles.view',
        'POST /admin/roles/save' => 'roles.manage',
        'POST /admin/roles/delete' => 'roles.manage',
        'GET /admin/categories' => 'categories.view',
        'POST /admin/categories/save' => 'categories.manage',
        'POST /admin/categories/delete' => 'categories.manage',
        'GET /admin/settings' => 'settings.view',
        'POST /admin/settings/save' => 'settings.manage',
        'GET /admin/basic-settings' => 'settings.view',
        'POST /admin/basic-settings/save' => 'settings.manage',
        'GET /admin/smtp' => 'smtp.view',
        'POST /admin/smtp/save' => 'smtp.manage',
        'POST /admin/smtp/test' => 'smtp.manage',
        'GET /admin/mail-templates' => 'mail.templates.view',
        'POST /admin/mail-templates/save' => 'mail.templates.manage',
        'GET /admin/send-email' => 'mail.send',
        'POST /admin/send-email/send' => 'mail.send',
        'GET /admin/cache' => 'cache.view',
        'POST /admin/cache/clear' => 'cache.manage',
        'GET /admin/logs' => 'logs.view',
        'GET /admin/google-search' => 'google_search.view',
        'POST /admin/google-search/save' => 'google_search.manage',
        'POST /admin/google-search/test' => 'google_search.manage',
        'GET /admin/audit' => 'audit.view',
        'GET /admin/backup' => 'backups.view',
        'GET /admin/backups' => 'backups.view',
        'POST /admin/backup/create' => 'backups.create',
        'POST /admin/backup/restore' => 'backups.restore',
        'GET /admin/backup/download' => 'backups.download',
        'GET /admin/themes' => 'themes.view',
        'GET /admin/themes/builder' => 'themes.builder.view',
        'POST /admin/themes/builder/save' => 'themes.builder.manage',
        'POST /admin/themes/builder/preset' => 'themes.builder.manage',
        'POST /admin/themes/activate' => 'themes.manage',
        'POST /admin/themes/customize' => 'themes.manage',
        'POST /admin/themes/upload' => 'themes.manage',
        'GET /admin/addons' => 'addons.view',
        'POST /admin/addons/upload' => 'addons.install',
        'POST /admin/addons/inspect' => 'addons.install',
        'POST /admin/addons/install' => 'addons.install',
        'POST /admin/addons/rollback' => 'addons.rollback',
        'POST /admin/addons/activate' => 'addons.manage',
        'POST /admin/addons/license' => 'addons.license',
        'GET /admin/ads' => 'ads.view',
        'POST /admin/ads/placement' => 'ads.manage',
        'POST /admin/ads/ads-txt' => 'ads.txt.manage',
        'POST /admin/ads/gdpr' => 'ads.gdpr.manage',
        'GET /admin/seo' => 'seo.view',
        'POST /admin/seo/robots' => 'seo.robots.manage',
        'POST /admin/seo/sitemap' => 'seo.sitemap.manage',
        'POST /admin/seo/redirect/save' => 'seo.redirects.manage',
        'POST /admin/seo/redirect/delete' => 'seo.redirects.manage',
        'GET /admin/blog' => 'blog.view',
        'POST /admin/blog/post/save' => 'blog.manage',
        'POST /admin/blog/post/delete' => 'blog.manage',
        'POST /admin/blog/category/save' => 'blog.manage',
        'POST /admin/blog/category/delete' => 'blog.manage',
        'POST /admin/blog/tag/save' => 'blog.manage',
        'POST /admin/blog/tag/delete' => 'blog.manage',
        'GET /admin/maintenance-mode' => 'diagnostics.view',
        'POST /admin/maintenance-mode/save' => 'system.maintenance.manage',
        'GET /admin/miscellaneous' => 'diagnostics.view',
        'GET /admin/adblock-diagnostics' => 'diagnostics.view',
        'POST /admin/adblock-detection/save' => 'ads.manage',
        'GET /admin/ajax/health' => 'diagnostics.view',
        'GET /admin/ajax/cache' => 'cache.view',
        'GET /admin/ajax/scheduler' => 'scheduler.view',
        'GET /admin/ip-access' => 'security.ip.view',
        'GET /admin/localization' => 'localization.view',
        'GET /admin/scheduler' => 'scheduler.view',
        'POST /admin/scheduler/tasks/save' => 'scheduler.manage',
        'GET /admin/security/policies' => 'security.policy.view',
        'POST /admin/security/policies/save' => 'security.policy.manage',
        'POST /admin/localization/locale/save' => 'localization.manage',
        'POST /admin/localization/string/save' => 'localization.manage',
        'POST /admin/localization/string/remove' => 'localization.manage',
        'POST /admin/ip-access/add' => 'security.ip.manage',
        'POST /admin/ip-access/remove' => 'security.ip.manage',
        'POST /admin/maintenance' => 'system.maintenance.manage',
        'POST /admin/recovery' => 'system.recovery.manage',
        'GET /admin/integrity/build' => 'system.integrity.view',
        'POST /admin/integrity/build' => 'system.integrity.manage',
        'GET /admin/updates' => 'system.updates.view',
        'POST /admin/updates/run' => 'system.updates.manage',
        'POST /admin/updates/rollback' => 'system.updates.rollback',
        'POST /blog/save' => 'blog.manage',
        'POST /robots.txt' => 'seo.robots.manage',
        'POST /ads.txt' => 'ads.txt.manage',
    ];

    public static function resolve(string $method, string $path): ?string
    {
        return self::ROUTES[strtoupper($method) . ' ' . $path] ?? null;
    }

    /** @return array<string,string> */
    public static function all(): array
    {
        return self::ROUTES;
    }
}
