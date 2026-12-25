# AtoZ SEO Tools v4 — Admin Panel Parity Specification for AAF

**Status:** Source archive re-established and menu/controller inventory completed; implementation is staged, not yet complete.  
**Reference archive:** `codecanyon-AZAorPoN-atoz-seo-tools-search-engine-optimization-tools.zip`  
**Reference version:** AtoZ SEO Tools v4, supplied CodeCanyon package.  
**AAF repository:** `AfzalAheer/aaf-seo-platform`  
**Evidence boundary:** Archive source inspection + the user's pasted local dashboard navigation. No claim of live localhost execution is made.

## 1. Source provenance and verified inventory

The original archive was rematerialized and checked in this work session:
- 7,919 ZIP entries.
- ZIP integrity check passed (`ZipFile.testzip() == None`).
- Selected first-party admin controllers, admin views, bootstrap files, and the installer schema were extracted for review.
- `Upload/admin/controllers/links.php` is the authoritative sidebar definition in the supplied archive.
- `Upload/admin/theme/default/header.php` renders the menu and determines active parent groups.
- `Upload/admin/app.php` resolves the admin controller from the route and loads the matching controller file.
- 46 PHP files exist in the admin controller directory (including small route/error stubs); the full controller inventory totals 4,207 lines.

This is a focused admin-panel audit, not a claim that every line of the entire AtoZ archive or every runtime path has been reviewed.

## 2. Menu evidence and discrepancy log

The user's local dashboard text includes:
- Dashboard
- Manage Site
- Analytics
- SEO Tools
- Google Custom Search API
- AI Models
- Advertisements
- Email Setup
- Administrators
- Users
- Pages
- Interface
- Sitemap
- Homepage Categories
- Miscellaneous
- Addons (Install Addons, Shop Addons)
- Cron Job
- Error Log Viewer
- PHP Information
- Advanced Features (Beta): File Manager, Database Editor, Database Backup, License Change

**Important discrepancy:** The supplied archive's `links.php` registers Google Custom Search API and Homepage Categories, but does not register an AI Models menu item. A scan of first-party files under `Upload/` for `AI Models`, `OpenAI`, `Gemini`, `Claude`, and GPT identifiers returned no matches. Therefore AI Models is treated as user-observed local UI evidence from a different/customized build or add-on, not as a verified feature of this exact archive. AAF will still include a first-party AI provider manager as a requested capability, but its precise AtoZ behavior cannot be claimed without that page/source.

The source `links.php` also assigns the key `'4'` twice: an initial “App Settings” sample menu is overwritten by “SEO Tools” in PHP. The rendered source menu therefore does not include that overwritten sample entry.

## 3. AtoZ menu-to-source behavior map

| AtoZ menu | Source submenus / actions | Primary source evidence |
|---|---|---|
| Dashboard | KPI cards, seven-day views chart, recent access, admin login history, server details, latest users, update/news panels | `admin/controllers/dashboard.php`, `admin/theme/default/dashboard.php` |
| Manage Site | Basic Settings; Maintenance; Captcha Protection; Ban IP Address; DDoS Protection; Adblock Detection | Controllers/views with matching names |
| Analytics | Overview; Overall Report; Visitors Log; Recent History; Who's Online | `analytics-overview.php`, `overall-report.php`, `visitors-log.php`, `recent-history.php`, `who-online.php` |
| SEO Tools | Manage Tools; Additional Option (API setup such as plagiarism and Moz credentials) | `manage-tools.php`, `edit-tools.php`, `additional-option.php` |
| Google Custom Search API | Configure Google Custom Search integration | `google-custom-search-api.php` + matching view |
| AI Models | Present in user's local UI text only; absent from supplied archive menu/source scan | User-provided local UI evidence; archive discrepancy above |
| Advertisements | Manage ad snippets/slots and text/small SEO ads | `site-ads.php` |
| Email Setup | Send Email; Email Templates; Mail Settings | `send-email.php`, `mail-templates.php`, `mail-settings.php` |
| Administrators | Admin profile/account, logo and credential changes, admin history | `admin-accs.php` |
| Users | Add User; Manage Users; Settings (registration/OAuth/visitor limits) | `add-user.php`, `manage-users.php`, `user-settings.php` |
| Pages | Create Page; Create Link; Manage Pages | `manage-pages.php` |
| Interface | Create New Language; Language Editor; Manage Themes; Interface Settings; theme builder | `language-editor.php`, `manage-themes.php`, `interface.php`, `builder.php`, `builder/*` |
| Sitemap | Sitemap settings and build; language alternates, gzip, cron/automatic options | `sitemap.php`, `sitemap-build.php` |
| Homepage Categories | Category list, create/edit, status, ordering/data feed | `category.php` |
| Miscellaneous | Clear temporary data, screenshot data, recent/input history, tracking and admin history; destructive user cleanup operations | `miscellaneous.php` |
| Addons | Install Addons; Shop Addons; package processing | `manage-addons.php`, `shop-addons.php`, `process-addon.php` |
| Cron Job | View/clear cron log and display cron command/path | `cron-job.php`, `core/cron.php` |
| Error Log Viewer | Read application error log | `error-log-viewer.php` |
| PHP Information | PHP runtime information | `php-info-viewer.php` |
| File Manager | Embedded file manager entry | `admin/links.php` external/embedded route; inspect trust boundary separately |
| Database Editor | Embedded database editor entry | `admin/links.php` external/embedded route; inspect trust boundary separately |
| Database Backup | Create/download database backup | `database-backup.php` |
| License Change | Purchase/license-code change flow | `license-change.php` |

### Source behavior notes

- Admin routing is a separate controller include flow. `admin/app.php` reads the route, selects a controller file, and includes it.
- The admin sidebar is generated from arrays in `links.php`; nested submenu active-state is inferred from child route names.
- Several AtoZ settings are serialized into `site_info.other_settings`; other settings are stored in tables including `ads`, `capthca`, `site_info`, `user_settings`, `seo_tools`, `category`, `pages`, and plugin tables.
- Analytics depends on tracking helpers and tracking/history tables, not merely dashboard markup.
- Sitemap generation reads enabled tools, active pages, languages and optional content sources; it supports multilingual entries and gzip.
- Add-on processing extracts packages and includes package `install.php`. This is arbitrary application-privileged PHP execution and must not be reproduced as the default AAF install model.
- Miscellaneous includes destructive cleanup actions. AAF equivalents must be individually scoped, permission-gated, CSRF-protected, confirmed, logged, and reversible where practical.
- The legacy File Manager and Database Editor are privileged attack surfaces. They are not required to be exposed as unrestricted web-based shells or arbitrary SQL editors in AAF.

## 4. AAF current implementation map (repository review)

AAF already has a working foundation for several corresponding areas:

| Capability | AAF implementation observed | Parity state |
|---|---|---|
| Dashboard | `AdminController`, dashboard view | Existing; dashboard widgets need parity review |
| Analytics | `/admin/analytics/live` | Partial; AtoZ report/log/history/online views need feature review |
| SEO Tools | `ToolsController`, tool registry, tools table and tool execution controller | Partial; ordering/metadata/content and runtime access enforcement need completion |
| Categories / Homepage Categories | `CategoriesController`, category table/view | Partial; compare homepage-specific category behavior |
| Advertisements | `AdsController` and ad placements/ads.txt/GDPR routes | Existing foundation; verify slot coverage and frontend rendering |
| Email Setup | `SmtpController` | Partial; Send Email and Email Templates are not equivalent yet |
| Administrators / Users | `UsersController`, `RolesController` | Existing foundation; dedicated admin profile/account features need review |
| Pages | `BlogCmsController` | Partial; page/link lifecycle and public routing parity need review |
| Interface | `ThemeController` | Partial; language editor and full interface settings need review |
| Sitemap / SEO | `SeoController` | Partial; verify builder, schedules, alternates and gzip |
| Addons | `AddonsController` | Existing foundation; preserve manifest, trust, validation and rollback controls |
| Cron Job | queue/job migration exists | Partial; admin schedule/health/log view needs implementation |
| Error Log Viewer | `LogsController` | Existing foundation; safe redaction and filtering review |
| PHP Information | `DiagnosticsController` | Deliberately safer diagnostics; do not publish unrestricted `phpinfo()` |
| Database Backup | `BackupController` | Existing foundation; verify create/download/restore and restore rehearsal |
| License Change | `LicenseController` | Existing license refresh/stage flow; no blind purchase-code replacement |
| Maintenance | `/admin/maintenance` | Existing route; review user-facing maintenance workflow |
| Captcha, IP ban, DDoS, adblock | No matching dedicated AAF controllers/routes found in current admin route inventory | Missing |
| Google Custom Search API | No matching dedicated AAF controller/route found | Missing |
| AI Models | No matching dedicated AAF controller/route found | Missing; provider manager requested |
| Miscellaneous cleanup | No equivalent dedicated AAF module found | Missing; design narrow, auditable maintenance tasks |
| File Manager / Database Editor | No equivalent unrestricted web tools | Intentionally not copied; use narrow file/DB maintenance operations instead |

The sidebar change in PR #16 is only a navigation organization step. It does not complete any of the above feature gaps.

## 5. AAF implementation requirements

Every module must include all applicable layers before being marked complete:
1. Admin route and controller.
2. Permission key and backend authorization (not only hidden navigation).
3. GET/read and POST/state-change separation; CSRF on every state-changing action.
4. Typed validation, prepared SQL, output escaping, and safe error handling.
5. Audit event for privileged changes and destructive actions.
6. Persistence/migration with indexes, constraints and rollback strategy.
7. UI states: empty, loading, success, validation failure, permission denied, and recoverable error.
8. Public/runtime enforcement where settings affect public routes or tool execution.
9. Automated regression/security tests.
10. Documentation and module parity checklist.

### Security and architecture rules

- No GET-based state changes.
- No raw password or API secret storage; secrets must be encrypted at rest and never re-rendered in forms.
- No arbitrary shell execution, unrestricted file browsing, or unrestricted SQL editor in the public admin application.
- Do not expose raw visitor IP, full user-agent, server IP, filesystem paths or sensitive server telemetry on general dashboard pages. Use role-restricted, redacted diagnostics where operationally necessary.
- DDoS controls must be rate-limited and resilient; avoid self-lockout and denial-of-service controls that can be abused by an attacker.
- CAPTCHA must have an actual provider verification flow and must be enforced on public endpoints before the setting is exposed.
- AI provider management must use provider adapters, encrypted API credentials, model allowlists, timeouts, usage limits, redacted request logs and explicit enable/disable controls. No secret is committed to Git.
- Google Custom Search integration must validate API configuration and quotas; keys are stored encrypted and are never embedded in public HTML.
- Add-on installation must validate manifests, compatibility, paths, archive limits, integrity/signatures where supported, declared capabilities and migrations; arbitrary PHP install scripts are not trusted by default.
- Backups must be stored outside the public web root, protected from cross-tenant access, integrity checked and tested through restore.
- Destructive cleanup must use scoped retention policies, dry-run previews, explicit confirmation and audit records.

## 6. Implementation sequence

This is a multi-PR program. The order is dependency-driven:

1. **Admin parity foundation:** exact navigation map, permission matrix, route registry, module status and documentation.
2. **Tools Management completion:** stable registry mapping, enabled/disabled enforcement, ordering, category assignment, SEO metadata, keywords, About content and access rules.
3. **Manage Site controls:** basic settings, maintenance, CAPTCHA provider, IP blocklist, rate limiting/DDoS protection, privacy-safe bot/adblock handling.
4. **Analytics parity:** overview, aggregate reports, visitor/event logs, recent tool activity and online estimates with privacy controls.
5. **SEO integrations:** Google Custom Search, tool API settings, robots/sitemap generation, scheduled sitemap builds.
6. **AI Models:** provider registry, encrypted credentials, model configuration, health checks, quotas and audit.
7. **Content and interface:** pages/links, language management, homepage categories, themes/interface settings.
8. **Email:** SMTP, test mail, templated messages, controlled admin email sending and delivery logs.
9. **Operations:** cron scheduler/status, error logs, diagnostics, safe maintenance/cleanup tasks.
10. **Add-ons:** secure marketplace metadata, package inspection, install/activate/rollback and capability permissions.
11. **Advanced data operations:** database backup/restore and restricted maintenance workflows. No unrestricted web File Manager or Database Editor.
12. **Final parity verification:** module-by-module tests, mobile/desktop UI QA, permission matrix, backup restore drill and documentation.

A module is “complete” only when all applicable layers and tests above are present. A visible menu item is not completion evidence.

## 7. Open questions / evidence still needed

- The local dashboard includes AI Models, but the supplied archive does not. To reproduce the exact existing AI Models screen, inspect that local page or receive its source/view. AAF can still build a secure native provider manager independently.
- Confirm whether the local installation has additional add-ons or a newer modified build beyond the supplied CodeCanyon archive. Keep this as a provenance question; do not silently merge different versions' behavior.
- Browser/runtime behavior and the user's local localhost database are not directly accessible from the GitHub workspace. Use user-supplied screenshots or exported source for those checks.

## 8. Evidence paths

AtoZ:
- `Upload/admin/controllers/links.php`
- `Upload/admin/theme/default/header.php`
- `Upload/admin/app.php`
- `Upload/admin/controllers/*.php`
- `Upload/admin/theme/default/*.php`
- `Upload/admin/install/atozseoinstall.sql`
- `Upload/core/cron.php`

AAF:
- `resources/views/admin/layout.php`
- `routes/admin.php`
- `app/Controllers/Admin/`
- `app/Controllers/Tools/ToolController.php`
- `app/Tools/ToolRegistry.php`
- `database/migrations/`
- `tests/run.php`
