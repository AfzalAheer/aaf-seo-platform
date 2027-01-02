# Admin Module Implementation Register

Date: 2026-12-27

## Purpose and implementation rule

The purchased reference package contains 50 PHP files under `Upload/admin/controllers/` (46 at the directory root, including `builder.php`, plus four files under `builder/`). AAF is an independent framework with a different routing, service, permission and view architecture. Therefore, these files are **not copied or recreated as empty one-to-one PHP shells**. Their user-visible capabilities are mapped into AAF's modular controllers, services, routes, migrations and views.


## Current inventory status

| Status | Count |
|---|---:|
| Implemented | 46 |
| Partial | 2 |
| Planned | 1 |
| Shared entry point | 1 |
| **Total** | **50** |

This register distinguishes:
- **Implemented** — a corresponding AAF route/controller/service and view exist in the inspected repository.
- **Partial** — related functionality exists, but the module capability is not fully represented or requires a dedicated workflow.
- **Planned** — no equivalent feature was confirmed in the inspected AAF tree.
- **Shared entry point** — framework bootstrap/router infrastructure, not a standalone feature page.

A mapping is not proof of complete behavioral parity. Every implemented module still requires ongoing regression coverage. The marketplace integration remains intentionally planned because its external trust and commerce provider is not configured.

## Additional advanced admin modules

These AtoZ advanced tools are outside the 50 root controller inventory and must be tracked separately. They are not marked implemented until their complete workflows and security tests pass.

| Module | Current AAF state | Required completion |
|---|---|---|
| File Manager | Partial — private text-only File Workspace exists | Premium file browser rooted in approved private/application-owned directories; folder navigation, create, upload, rename, move, copy, download, delete, text preview/edit, recoverable trash, version snapshots, per-operation RBAC, CSRF, audit, MIME/size limits, traversal and symlink rejection. Never expose document-root browsing, .env, credentials, vendor/core PHP editing or shell execution. |
| Database Editor | Planned — no dedicated route/controller/service/view | Allowlisted schema/table browser, read-only schema inspection, paginated row view, safe filters, per-table and per-column permissions, prepared-statement CRUD, bounded exports, destructive confirmation, audit and automatic pre-change recovery snapshot. No Adminer, arbitrary SQL, DDL, shell or credential display. |
| Database Backup/Restore | Partial — existing controller requires replacement/hardening | Streamed bounded dumps, atomic publication, SHA-256 plus HMAC manifests, tamper detection, private off-webroot storage, retention policy, verified downloads, pre-restore snapshot, generated-format validation and documented recovery drill. MySQL DDL is not fully transactional; never claim transaction rollback as full restore recovery. |
| Pages CMS | Partial — Blog CMS is separate and must remain separate | Dedicated page lifecycle with SEO fields, canonical/noindex controls, safe content rendering, preview, revision/recovery, status transitions and independent permissions. |
| Shop Addons | Planned | Remains pending until official catalog, signing trust root, distribution and licensing/purchase API are available. |
## Controller mapping

| Reference module | AAF destination / closest module | Status | Notes |
|---|---|---|---|
| `adblock-detection.php` | `AdblockDiagnosticsController`, `AdblockNoticeSettings`, public layout and `/ads/zones` | Implemented | Admin-configurable notice is rendered on public pages when a local DOM bait probe is hidden. Visitors can dismiss it for the current tab session. Detection is heuristic and browser-local; no detection results, IPs or fingerprints are sent or stored. Advisory only: no access blocking, forced disabling or IP bans. PHP and browser tests cover settings, display, dismissal and disable. |
| `add-user.php` | `UsersController`, `/admin/users` | Implemented | User creation belongs in the unified user-management workflow. |
| `additional-option.php` | `FeatureFlagsController`, `/admin/features` | Implemented | Allowlisted registration, guest-tool and premium-tool controls are persisted and enforced in server-side flows. |
| `admin-accs.php` | `RolesController`, `/admin/roles` | Implemented | AAF uses explicit roles and granular permissions. |
| `ajax.php` | `AdminAjaxController`, `/admin/ajax/health`, `/admin/ajax/cache`, `/admin/ajax/scheduler` | Implemented | Explicit read-only JSON status endpoints use dedicated least-privilege permissions, no-store responses, bounded filesystem inspection and no generic dispatcher. |
| `analytics-overview.php` | `AdminController`, `AnalyticsService`, `DatabaseAnalyticsService` | Implemented | Dashboard and analytics routes use privacy-minimized events. |
| `ban-ip-address.php` | `IpDenylistController`, `/admin/ip-access` | Implemented | Exact IPv4/IPv6 rules use keyed HMAC fingerprints, optional expiry, CSRF, RBAC, audit and public-route enforcement; raw IPs are not stored or displayed. |
| `basic-settings.php` | `BasicSettingsController`, `/admin/basic-settings` | Implemented | Dedicated dashboard-linked settings persist title, description, keywords, site name, contact email, copyright, validated analytics measurement ID, HTTPS/www preferences and allowlisted social URLs. Public homepage title, description/keywords, Open Graph/Twitter metadata, organization schema, social links, analytics bootstrap, contact and copyright render from persisted values. Global URL middleware enforces canonical HTTPS/www using APP_URL, exact trusted-proxy IPs, method-preserving redirects and local-environment bypass; policy and middleware regression tests cover redirects, query preservation, malformed hosts and pass-through. |
| `builder.php` | `ThemeBuilderController`, `/admin/themes/builder` | Implemented | Safe schema-driven homepage section editor with bounded text fields, URL validation, escaping, atomic persistence, RBAC and audit. |
| `builder/default-extended.php` | `ThemePresetRegistry::extended` | Implemented | Extended homepage preset provides additional content sections without executable template code. |
| `builder/default-theme.php` | `ThemePresetRegistry::default` | Implemented | Default Studio homepage preset is schema-validated and applied atomically. |
| `builder/index.php` | `ThemeBuilderController`, `/admin/themes/builder` | Implemented | The schema-based builder entry page supports bounded content editing and safe preset application. |
| `builder/simplex-theme.php` | `ThemePresetRegistry::simplex` | Implemented | Simplex Minimal preset provides a compact, safe homepage section set. |
| `captcha-protection.php` | `ToolsController` / Cloudflare Turnstile | Implemented | Per-tool Turnstile enforcement, server-side Siteverify, hostname validation and environment-only secrets are covered by integration tests. |
| `category.php` | `CategoriesController`, `/admin/categories` | Implemented | AAF tool-category management. |
| `cron-job.php` | `SchedulerController`, `ScheduledTaskRunner`, `CronScheduler`, CLI runner | Implemented | Admin-configurable UTC schedules run sitemap rebuild, 30-day token cleanup and seven-day cache cleanup through a CLI-only, flock-guarded allowlist with run history. |
| `dashboard.php` | `AdminController::dashboard()`, dashboard view | Implemented | Premium dashboard, KPIs, 7-day chart, recent activity, users, server snapshot, signed release status and login history are in the dashboard implementation branch. |
| `database-backup.php` | `BackupController`, `/admin/backups` | Partial | Existing create/download/restore foundation is not production-complete: streamed atomic snapshots, authenticated integrity manifests, restore preflight, automatic pre-restore recovery and rehearsed failure recovery remain required. |
| `ddos-protection.php` | `SecurityPolicyController`, `/admin/security/policies` | Implemented | Bounded DB-backed limits now drive login, registration, password-reset and two-factor throttles; this remains application-level protection, not CDN/WAF mitigation. |
| `edit-tools.php` | `ToolsController::edit()`, `/admin/tools/edit` | Implemented | Dedicated responsive editor for tool identity, category, access, visibility, CAPTCHA, ordering, SEO metadata and safe About content; catalogue availability can also be toggled through a CSRF-protected, permission-gated JSON endpoint. |
| `error-log-viewer.php` | `LogsController`, `/admin/logs` | Implemented | AAF log viewer. |
| `error.php` | centralized error handling, `DiagnosticsController`, redacted `LogsController` | Implemented | Centralized error responses, diagnostics and bounded/redacted log review provide the safe admin error workflow. |
| `google-custom-search-api.php` | `GoogleSearchController`, `SearchController`, encrypted settings and public search | Implemented | Admin-managed encrypted API credentials, verified HTTPS connection test, rate-limited public search and cached/sanitized results are implemented. |
| `index.php` | `public/index.php`, `bootstrap/app.php`, `routes/api.php`, `routes/web.php`, `routes/admin.php`, middleware pipeline and `Router` | Shared entry point | AAF uses one explicit front controller: installation gating, environment/bootstrap, provider boot, secure session/headers, CSRF, fail-closed route-to-permission authorization, active-session checks, and explicit router dispatch. Admin route coverage is checked against `AdminPermissionMap`; no query-string action dispatcher is used. The shared entry point is infrastructure, not a separate feature page. |
| `interface.php` | `ThemeController`, `/admin/themes` | Implemented | Theme and branding management. |
| `language-editor.php` | `LocalizationController`, `/admin/localization` | Implemented | Database-backed locale and translation editor with runtime catalog service, public read-only locale endpoint, CSRF, RBAC and audit. |
| `license-change.php` | `LicenseController`, `/admin/license` | Implemented | License and signed update workflows. |
| `links.php` | `SeoController`, `/admin/seo` | Implemented | Redirect create/update/delete workflows are permission-gated, validated and audited. |
| `login.php` | `AuthController`, admin authentication routes | Implemented | AAF authentication is centralized and uses modern password/session controls. |
| `mail-settings.php` | `SmtpController`, `/admin/smtp` | Implemented | SMTP configuration. |
| `mail-templates.php` | `MailTemplatesController`, `/admin/mail-templates` | Implemented | Database-backed plain-text templates are used by verification and password-reset email flows; CSRF, allowlisted placeholders, RBAC and audit are enforced. |
| `maintenance.php` | `OperationsController`, maintenance middleware and diagnostics | Implemented | Lock toggles are CSRF/RBAC protected; public traffic receives 503 while admin access remains available for recovery. |
| `manage-addons.php` | `AddonsController`, `/admin/addons` | Implemented | AAF add-on management. |
| `manage-pages.php` | Dedicated Pages CMS | Partial | Blog CMS exists separately, but the standalone Pages lifecycle (create/edit/publish/draft/archive, slug/canonical/SEO metadata, preview and safe deletion) is not yet implemented. Blog must remain a separate module. |
| `manage-themes.php` | `ThemeController`, `/admin/themes` | Implemented | Theme management. |
| `manage-tools.php` | `ToolsController`, `/admin/tools` | Implemented | Searchable, filterable catalogue, bulk activation, dashboard shortcut and signed add-on tool discovery. |
| `manage-users.php` | `UsersController`, `/admin/users` | Implemented | User management. |
| `miscellaneous.php` | `MiscellaneousController`, `/admin/miscellaneous` | Implemented | Functional operations overview reports bounded cache usage, enabled scheduled tasks and maintenance/recovery state, and links to the owning settings, diagnostics, logs, scheduler and backup workflows. No catch-all settings mutation page is created. |
| `overall-report.php` | `ReportsController`, `/admin/reports` | Implemented | UTC date-range reports and 10,000-row CSV exports use privacy-safe aggregate fields, bounded filters and analytics.export RBAC. |
| `php-info-viewer.php` | `DiagnosticsController`, `AdminServerHealthService` | Implemented | Safe capability-aware health summary is available; raw phpinfo, secrets, server paths and environment values are intentionally excluded. |
| `process-addon.php` | `AddonsController`, AddonManager services | Implemented | AAF uses manifest validation, signatures, capability declarations and rollback. |
| `recent-history.php` | `DatabaseAnalyticsService`, recent public activity panel | Implemented | Uses privacy-minimized analytics events rather than legacy raw visitor identifiers. |
| `send-email.php` | `AdminMailController`, `/admin/send-email` | Implemented | Permissioned single-recipient plain-text sending with CSRF, per-admin rate limit, SMTP delivery and privacy-minimized audit; bulk broadcast is intentionally excluded. |
| `shop-addons.php` | Add-on marketplace integration | Planned | Local signed-package installation, inspection, activation, licensing and rollback exist. A real marketplace cannot be implemented safely until an official catalog/feed endpoint, signing trust root, package distribution contract and purchase/licensing API are supplied; the UI will not fabricate products or accept arbitrary remote package URLs. |
| `site-ads.php` | `AdsController`, `/admin/ads` | Implemented | Ad placement management. |
| `sitemap-build.php` | `SitemapBuildService`, `SeoController::sitemap()` | Implemented | Dynamic sitemap includes active tools, routable categories and published posts; excludes disabled/maintenance content and writes atomically. |
| `sitemap.php` | `SeoController`, `/admin/seo` | Implemented | Admin can regenerate and inspect sitemap timestamp/count; production requires HTTPS and target symlinks are rejected. |
| `user-settings.php` | `UserSettingsController`, `/admin/user-settings` | Implemented | Per-user theme, active locale, timezone, email-notification and compact-layout preferences are validated and persisted; credentials and authentication secrets are excluded. |
| `visitors-log.php` | `AnalyticsService`, `DatabaseAnalyticsService` | Implemented | Aggregate/recent public activity only; no raw-IP visitor surveillance. |
| `who-online.php` | `DatabaseAnalyticsService`, live analytics endpoint | Implemented | Online estimate is distinct daily HMAC visitors active in the last five minutes. |

## Dashboard baseline

The dashboard implementation branch is `feat/premium-dashboard-analytics-actions-v2` (PR #30). It contains:
- Permission-aware KPI cards and dashboard sections.
- Seven-day SVG chart with pageviews and unique visitors.
- Recent public activity and top pages/tools/referrers.
- Latest users and generic admin activity.
- Separate, permission-gated administrator authentication history.
- Capability-aware server health snapshot with bounded storage measurement/cache.
- Signed update status and verified release announcement states.
- Manual analytics refresh, pause/resume, visible refresh status and CSV export.
- Responsive dashboard header, panels, and role-aware actions.

The dashboard CI run last inspected: `52097028999`, conclusion `success`. This is automated CI evidence, not a substitute for checking the page in the user's local Android browser.

## Next implementation queue

1. Review the admin pages visually at desktop and mobile widths; automated browser coverage does not replace the user's local Android review.
2. Complete the external add-on marketplace only after an official catalog endpoint, signing trust root, package distribution contract and purchase/licensing API are supplied.
3. Continue regression and permission tests as new workflows are added.

## Non-negotiable AAF design constraints

- Do not copy proprietary  source code, vendor branding, legacy database tables or unsafe behaviors.
- Keep authentication, CSRF, RBAC, audit events, validation and persistence in AAF's existing architecture.
- Never expose raw IP addresses, raw user-agent strings, passwords, OTPs, tokens, cookies, server paths or phpinfo output in dashboard UI.
- Dashboard GET requests must remain read-only; cleanup and maintenance mutations require separately authorized POST/CLI paths.
- Never mark a mapped feature complete based only on a matching filename. Require a working route, permission enforcement, persistence, view and tests.


Admin dashboard and tool management deployment-prefix coverage is exercised by `tests/subfolder-browser-smoke.cjs` using the isolated `/MYOWNSCRIPT` CI mount. The smoke verifies sidebar destinations, dashboard and tool assets, live analytics AJAX, tool availability AJAX, editor save redirects, both theme modes, CSP violations and browser console errors.
