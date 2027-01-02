<?php

declare(strict_types=1);

use AAF\Http\Request;
use AAF\Http\Response;
use App\Controllers\Admin\AddonsController;
use App\Controllers\Admin\AdminAjaxController;
use App\Controllers\Admin\AdblockDiagnosticsController;
use App\Controllers\Admin\BasicSettingsController;
use App\Controllers\Admin\MiscellaneousController;
use App\Controllers\Admin\AdminMailController;
use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\AdminAccountController;
use App\Controllers\Admin\AdsController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\BackupController;
use App\Controllers\Admin\DatabaseEditorController;
use App\Controllers\Admin\BlogCmsController;
use App\Controllers\Admin\PagesController;
use App\Controllers\Admin\CacheController;
use App\Controllers\Admin\CategoriesController;
use App\Controllers\Admin\LicenseController;
use App\Controllers\Admin\IpDenylistController;
use App\Controllers\Admin\LogsController;
use App\Controllers\Admin\GoogleSearchController;
use App\Controllers\Admin\LocalizationController;
use App\Controllers\Admin\MailTemplatesController;
use App\Controllers\Admin\OperationsController;
use App\Controllers\Admin\RolesController;
use App\Controllers\Admin\ReportsController;
use App\Controllers\Admin\VisitorInsightsController;
use App\Controllers\Admin\UserSettingsController;
use App\Controllers\Admin\FeatureFlagsController;
use App\Controllers\Admin\FileWorkspaceController;
use App\Controllers\Admin\FileManagerController;
use App\Controllers\Admin\SchedulerController;
use App\Controllers\Admin\SecurityPolicyController;
use App\Controllers\Admin\SeoController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SmtpController;
use App\Controllers\Admin\ThemeController;
use App\Controllers\Admin\ThemeBuilderController;
use App\Controllers\Admin\ToolsController;
use App\Controllers\Admin\ToolContentUploadController;
use App\Controllers\Admin\UsersController;

$connection = $container->get(\AAF\Database\Connection::class);
$security = $container->get(\AAF\Security\SecurityManager::class);

// Control Center Overview & Live Analytics
$router->get('/admin', static fn(): Response => (new AdminController($connection, $security))->dashboard(Request::fromGlobals()));
$router->get('/admin/account', static fn(): Response => (new AdminAccountController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/account/credentials', static fn(): Response => (new AdminAccountController($connection, $security))->updateCredentials(Request::fromGlobals()));
$router->post('/admin/account/avatar', static fn(): Response => (new AdminAccountController($connection, $security))->uploadAvatar(Request::fromGlobals()));
$router->get('/admin/analytics', static fn(): Response => (new AdminController($connection, $security))->dashboard(Request::fromGlobals()));
$router->get('/admin/reports', static fn(): Response => (new ReportsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/visitors', static fn(): Response => (new VisitorInsightsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/visitors/live', static fn(): Response => (new VisitorInsightsController($connection, $security))->live(Request::fromGlobals()));
$router->get('/admin/user-settings', static fn(): Response => (new UserSettingsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/features', static fn(): Response => (new FeatureFlagsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/features/save', static fn(): Response => (new FeatureFlagsController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/user-settings/save', static fn(): Response => (new UserSettingsController($connection, $security))->save(Request::fromGlobals()));
$router->get('/admin/reports/export', static fn(): Response => (new ReportsController($connection, $security))->export(Request::fromGlobals()));
$router->get('/admin/analytics/live', static fn(): Response => (new AdminController($connection, $security))->liveAnalytics(Request::fromGlobals()));

// License & Signed Updates
$router->get('/admin/license', static fn(): Response => (new LicenseController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/license/refresh', static fn(): Response => (new LicenseController($connection, $security))->refresh(Request::fromGlobals()));
$router->post('/admin/license/stage', static fn(): Response => (new LicenseController($connection, $security))->stage(Request::fromGlobals()));

// Tools & Categories
$router->get('/admin/tools', static fn(): Response => (new ToolsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/tools/edit', static fn(): Response => (new ToolsController($connection, $security))->edit(Request::fromGlobals()));
$router->post('/admin/tools/update', static fn(): Response => (new ToolsController($connection, $security))->update(Request::fromGlobals()));
$router->post('/admin/tools/toggle', static fn(): Response => (new ToolsController($connection, $security))->toggle(Request::fromGlobals()));
$router->post('/admin/tools/upload-image', static fn(): Response => (new ToolContentUploadController($connection, $security))->upload(Request::fromGlobals()));
$router->post('/admin/tools/bulk', static fn(): Response => (new ToolsController($connection, $security))->bulk(Request::fromGlobals()));
$router->get('/admin/categories', static fn(): Response => (new CategoriesController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/categories/save', static fn(): Response => (new CategoriesController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/categories/delete', static fn(): Response => (new CategoriesController($connection, $security))->delete(Request::fromGlobals()));

// Users & Roles
$router->get('/admin/users', static fn(): Response => (new UsersController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/users/create', static fn(): Response => (new UsersController($connection, $security))->create(Request::fromGlobals()));
$router->post('/admin/users/update', static fn(): Response => (new UsersController($connection, $security))->update(Request::fromGlobals()));
$router->post('/admin/users/status', static fn(): Response => (new UsersController($connection, $security))->status(Request::fromGlobals()));
$router->get('/admin/roles', static fn(): Response => (new RolesController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/roles/save', static fn(): Response => (new RolesController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/roles/delete', static fn(): Response => (new RolesController($connection, $security))->delete(Request::fromGlobals()));

// Settings, Email / SMTP & Cache
$router->get('/admin/settings', static fn(): Response => (new SettingsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/settings/save', static fn(): Response => (new SettingsController($connection, $security))->save(Request::fromGlobals()));
$router->get('/admin/basic-settings', static fn(): Response => (new BasicSettingsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/basic-settings/save', static fn(): Response => (new BasicSettingsController($connection, $security))->save(Request::fromGlobals()));
$router->get('/admin/smtp', static fn(): Response => (new SmtpController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/smtp/save', static fn(): Response => (new SmtpController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/smtp/test', static fn(): Response => (new SmtpController($connection, $security))->test(Request::fromGlobals()));
$router->get('/admin/mail-templates', static fn(): Response => (new MailTemplatesController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/send-email', static fn(): Response => (new AdminMailController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/send-email/send', static fn(): Response => (new AdminMailController($connection, $security))->send(Request::fromGlobals()));
$router->post('/admin/mail-templates/save', static fn(): Response => (new MailTemplatesController($connection, $security))->save(Request::fromGlobals()));
$router->get('/admin/cache', static fn(): Response => (new CacheController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/cache/clear', static fn(): Response => (new CacheController($connection, $security))->clear(Request::fromGlobals()));

// Logs, Audit, Backups & Private Workspace
$router->get('/admin/database-editor', static fn(): Response => (new DatabaseEditorController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/database-editor/save', static fn(): Response => (new DatabaseEditorController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/database-editor/delete', static fn(): Response => (new DatabaseEditorController($connection, $security))->delete(Request::fromGlobals()));
$router->get('/admin/file-manager', static fn(): Response => (new FileManagerController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/file-manager/save', static fn(): Response => (new FileManagerController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/file-manager/folder', static fn(): Response => (new FileManagerController($connection, $security))->createFolder(Request::fromGlobals()));
$router->post('/admin/file-manager/upload', static fn(): Response => (new FileManagerController($connection, $security))->upload(Request::fromGlobals()));
$router->post('/admin/file-manager/rename', static fn(): Response => (new FileManagerController($connection, $security))->rename(Request::fromGlobals()));
$router->post('/admin/file-manager/move', static fn(): Response => (new FileManagerController($connection, $security))->move(Request::fromGlobals()));
$router->post('/admin/file-manager/delete', static fn(): Response => (new FileManagerController($connection, $security))->delete(Request::fromGlobals()));
$router->post('/admin/file-manager/folder/delete', static fn(): Response => (new FileManagerController($connection, $security))->deleteFolder(Request::fromGlobals()));
$router->post('/admin/file-manager/recover', static fn(): Response => (new FileManagerController($connection, $security))->recover(Request::fromGlobals()));
$router->post('/admin/file-manager/snapshot/restore', static fn(): Response => (new FileManagerController($connection, $security))->restoreSnapshot(Request::fromGlobals()));
$router->get('/admin/file-manager/download', static fn(): Response => (new FileManagerController($connection, $security))->download(Request::fromGlobals()));
$router->post('/admin/file-manager/zip', static fn(): Response => (new FileManagerController($connection, $security))->zip(Request::fromGlobals()));
$router->get('/admin/file-workspace', static fn(): Response => (new FileWorkspaceController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/file-workspace/save', static fn(): Response => (new FileWorkspaceController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/file-workspace/delete', static fn(): Response => (new FileWorkspaceController($connection, $security))->delete(Request::fromGlobals()));
$router->get('/admin/file-workspace/download', static fn(): Response => (new FileWorkspaceController($connection, $security))->download(Request::fromGlobals()));
$router->get('/admin/logs', static fn(): Response => (new LogsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/google-search', static fn(): Response => (new GoogleSearchController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/google-search/save', static fn(): Response => (new GoogleSearchController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/google-search/test', static fn(): Response => (new GoogleSearchController($connection, $security))->test(Request::fromGlobals()));
$router->get('/admin/audit', static fn(): Response => (new AuditController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/backup', static fn(): Response => (new BackupController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/backups', static fn(): Response => (new BackupController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/backup/create', static fn(): Response => (new BackupController($connection, $security))->create(Request::fromGlobals()));
$router->post('/admin/backup/restore', static fn(): Response => (new BackupController($connection, $security))->restore(Request::fromGlobals()));
$router->get('/admin/backup/download', static fn(): Response => (new BackupController($connection, $security))->download(Request::fromGlobals()));

// Themes & Addons
$router->get('/admin/themes', static fn(): Response => (new ThemeController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/themes/builder', static fn(): Response => (new ThemeBuilderController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/themes/builder/save', static fn(): Response => (new ThemeBuilderController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/themes/builder/preset', static fn(): Response => (new ThemeBuilderController($connection, $security))->applyPreset(Request::fromGlobals()));
$router->post('/admin/themes/activate', static fn(): Response => (new ThemeController($connection, $security))->activate(Request::fromGlobals()));
$router->post('/admin/themes/clone', static fn(): Response => (new ThemeController($connection, $security))->clone(Request::fromGlobals()));
$router->post('/admin/themes/customize', static fn(): Response => (new ThemeController($connection, $security))->customize(Request::fromGlobals()));
$router->post('/admin/themes/upload', static fn(): Response => (new ThemeController($connection, $security))->upload(Request::fromGlobals()));
$router->get('/admin/addons', static fn(): Response => (new AddonsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/addons/upload', static fn(): Response => (new AddonsController($connection, $security))->install(Request::fromGlobals()));
$router->post('/admin/addons/inspect', static fn(): Response => (new AddonsController($connection, $security))->inspect(Request::fromGlobals()));
$router->post('/admin/addons/rollback', static fn(): Response => (new AddonsController($connection, $security))->rollback(Request::fromGlobals()));
$router->post('/admin/addons/activate', static fn(): Response => (new AddonsController($connection, $security))->activate(Request::fromGlobals()));
$router->post('/admin/addons/license', static fn(): Response => (new AddonsController($connection, $security))->license(Request::fromGlobals()));
$router->post('/admin/addons/install', static fn(): Response => (new AddonsController($connection, $security))->install(Request::fromGlobals()));

// Ads, SEO & Blog CMS
$router->get('/admin/ads', static fn(): Response => (new AdsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/ads/placement', static fn(): Response => (new AdsController($connection, $security))->savePlacement(Request::fromGlobals()));
$router->post('/admin/ads/ads-txt', static fn(): Response => (new AdsController($connection, $security))->saveAdsTxt(Request::fromGlobals()));
$router->post('/admin/ads/gdpr', static fn(): Response => (new AdsController($connection, $security))->saveGdpr(Request::fromGlobals()));
$router->get('/admin/seo', static fn(): Response => (new SeoController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/seo/robots', static fn(): Response => (new SeoController($connection, $security))->robots(Request::fromGlobals()));
$router->post('/admin/seo/sitemap', static fn(): Response => (new SeoController($connection, $security))->sitemap(Request::fromGlobals()));
$router->post('/admin/seo/redirect/save', static fn(): Response => (new SeoController($connection, $security))->redirectSave(Request::fromGlobals()));
$router->post('/admin/seo/redirect/delete', static fn(): Response => (new SeoController($connection, $security))->redirectDelete(Request::fromGlobals()));
$router->get('/admin/pages', static fn(): Response => (new PagesController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/pages/save', static fn(): Response => (new PagesController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/pages/publish', static fn(): Response => (new PagesController($connection, $security))->publish(Request::fromGlobals()));
$router->post('/admin/pages/archive', static fn(): Response => (new PagesController($connection, $security))->archive(Request::fromGlobals()));
$router->post('/admin/pages/trash', static fn(): Response => (new PagesController($connection, $security))->trash(Request::fromGlobals()));
$router->post('/admin/pages/restore', static fn(): Response => (new PagesController($connection, $security))->restore(Request::fromGlobals()));
$router->post('/admin/pages/menu-order', static fn(): Response => (new PagesController($connection, $security))->menuOrder(Request::fromGlobals()));
$router->get('/admin/blog', static fn(): Response => (new BlogCmsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/blog/post/save', static fn(): Response => (new BlogCmsController($connection, $security))->postSave(Request::fromGlobals()));
$router->post('/admin/blog/post/save-draft', static fn(): Response => (new BlogCmsController($connection, $security))->postSaveDraft(Request::fromGlobals()));
$router->post('/admin/blog/upload-image', static fn(): Response => (new ToolContentUploadController($connection, $security))->upload(Request::fromGlobals()));
$router->post('/admin/blog/post/delete', static fn(): Response => (new BlogCmsController($connection, $security))->postDelete(Request::fromGlobals()));
$router->post('/admin/blog/post/autosave', static fn(): Response => (new BlogCmsController($connection, $security))->postAutosave(Request::fromGlobals()));
$router->post('/admin/blog/post/archive', static fn(): Response => (new BlogCmsController($connection, $security))->postArchive(Request::fromGlobals()));
$router->post('/admin/blog/post/restore', static fn(): Response => (new BlogCmsController($connection, $security))->postRestore(Request::fromGlobals()));
$router->post('/admin/blog/post/bulk', static fn(): Response => (new BlogCmsController($connection, $security))->postBulk(Request::fromGlobals()));
$router->post('/admin/blog/post/revision/restore', static fn(): Response => (new BlogCmsController($connection, $security))->revisionRestore(Request::fromGlobals()));

$router->post('/admin/blog/category/save', static fn(): Response => (new BlogCmsController($connection, $security))->categorySave(Request::fromGlobals()));
$router->post('/admin/blog/category/delete', static fn(): Response => (new BlogCmsController($connection, $security))->categoryDelete(Request::fromGlobals()));
$router->post('/admin/blog/tag/save', static fn(): Response => (new BlogCmsController($connection, $security))->tagSave(Request::fromGlobals()));
$router->post('/admin/blog/tag/delete', static fn(): Response => (new BlogCmsController($connection, $security))->tagDelete(Request::fromGlobals()));
$router->post('/admin/blog/comment/status', static fn(): Response => (new BlogCmsController($connection, $security))->commentStatus(Request::fromGlobals()));
$router->post('/admin/blog/comment/delete', static fn(): Response => (new BlogCmsController($connection, $security))->commentDelete(Request::fromGlobals()));

// Diagnostics, Maintenance, Integrity & Snapshot Updates
$router->get('/admin/maintenance-mode', static fn(): Response => (new OperationsController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/miscellaneous', static fn(): Response => (new MiscellaneousController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/miscellaneous/cleanup/preview', static fn(): Response => (new MiscellaneousController($connection, $security))->previewCleanup(Request::fromGlobals()));
$router->post('/admin/miscellaneous/cleanup/run', static fn(): Response => (new MiscellaneousController($connection, $security))->runCleanup(Request::fromGlobals()));
$router->get('/admin/adblock-diagnostics', static fn(): Response => (new AdblockDiagnosticsController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/adblock-detection/save', static fn(): Response => (new AdblockDiagnosticsController($connection, $security))->save(Request::fromGlobals()));
$router->get('/admin/ajax/health', static fn(): Response => (new AdminAjaxController($connection, $security))->health(Request::fromGlobals()));
$router->get('/admin/ajax/cache', static fn(): Response => (new AdminAjaxController($connection, $security))->cache(Request::fromGlobals()));
$router->get('/admin/ajax/scheduler', static fn(): Response => (new AdminAjaxController($connection, $security))->scheduler(Request::fromGlobals()));
$router->get('/admin/ip-access', static fn(): Response => (new IpDenylistController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/localization', static fn(): Response => (new LocalizationController($connection, $security))->index(Request::fromGlobals()));
$router->get('/admin/scheduler', static fn(): Response => (new SchedulerController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/scheduler/tasks/save', static fn(): Response => (new SchedulerController($connection, $security))->saveTask(Request::fromGlobals()));
$router->get('/admin/security/policies', static fn(): Response => (new SecurityPolicyController($connection, $security))->index(Request::fromGlobals()));
$router->post('/admin/security/policies/save', static fn(): Response => (new SecurityPolicyController($connection, $security))->save(Request::fromGlobals()));
$router->post('/admin/localization/locale/save', static fn(): Response => (new LocalizationController($connection, $security))->saveLocale(Request::fromGlobals()));
$router->post('/admin/localization/string/save', static fn(): Response => (new LocalizationController($connection, $security))->saveString(Request::fromGlobals()));
$router->post('/admin/localization/string/remove', static fn(): Response => (new LocalizationController($connection, $security))->removeString(Request::fromGlobals()));
$router->post('/admin/ip-access/add', static fn(): Response => (new IpDenylistController($connection, $security))->add(Request::fromGlobals()));
$router->post('/admin/ip-access/remove', static fn(): Response => (new IpDenylistController($connection, $security))->remove(Request::fromGlobals()));
$router->post('/admin/maintenance-mode/save', static fn(): Response => (new OperationsController($connection, $security))->saveMaintenance(Request::fromGlobals()));
$router->get('/admin/integrity/build', static fn(): Response => (new Response())->json(['status' => 'Use POST /admin/integrity/build']));
$router->post('/admin/integrity/build', static function () use ($basePath): Response {
    $files = (new \AAF\Diagnostics\FileIntegrityMonitor())->build($basePath, $basePath . '/storage/integrity.json');
    return (new Response())->json(['files' => count($files)]);
});
$router->get('/admin/updates', static function () use ($basePath): Response {
    $manifest = $basePath . '/storage/updates/latest.json';
    $latest = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
    return (new Response())->json(['current' => '1.0.0', 'latest' => $latest]);
});
$router->post('/admin/updates/run', static function () use ($basePath): Response {
    $snapshot = (new \App\Services\UpdateManager($basePath, $basePath . '/storage/updates/snapshots'))->snapshot('1.0.0');
    return (new Response())->json(['status' => 'snapshot_created', 'snapshot' => $snapshot]);
});
$router->post('/admin/updates/rollback', static function (Request $request) use ($basePath): Response {
    $snapshot = (string) $request->input('snapshot', '');
    if ($snapshot === '') return (new Response())->json(['error' => 'Snapshot is required'], 422);
    (new \App\Services\UpdateManager($basePath, $basePath . '/storage/updates/snapshots'))->rollback($snapshot);
    return (new Response())->json(['status' => 'rolled_back']);
});