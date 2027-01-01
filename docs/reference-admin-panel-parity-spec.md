# the reference SEO Tools v4 package — Admin Panel Parity Specification for AAF

**Status:** Source archive re-established and menu/controller inventory completed; implementation is staged, not yet complete.  
**Reference archive:** `codecanyon-AZAorPoN-reference-seo-tools-search-engine-optimization-tools.zip`  
**Reference version:** the reference SEO Tools v4 package, supplied CodeCanyon package.  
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

This is a focused admin-panel audit, not a claim that every line of the entire the reference product archive or every runtime path has been reviewed.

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

**Important discrepancy:** The supplied archive's `links.php` registers Google Custom Search API and Homepage Categories, but does not register an AI Models menu item. A scan of first-party files under `Upload/` for `AI Models`, `OpenAI`, `Gemini`, `Claude`, and GPT identifiers returned no matches. Therefore AI Models is treated as user-observed local UI evidence from a different/customized build or add-on, not as a verified feature of this exact archive. AAF will still include a first-party AI provider manager as a requested capability, but its precise the reference product behavior cannot be claimed without that page/source.

The source `links.php` also assigns the key `'4'` twice: an initial “App Settings” sample menu is overwritten by “SEO Tools” in PHP. The rendered source menu therefore does not include that overwritten sample entry.

## 3. the reference product menu-to-source behavior map

| the reference product menu | Source submenus / actions | Primary source evidence |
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
- Several the reference product settings are serialized into `site_info.other_settings`; other settings are stored in tables including `ads`, `capthca`, `site_info`, `user_settings`, `seo_tools`, `category`, `pages`, and plugin tables.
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
| Analytics | `/admin/analytics/live` | Partial; the reference product report/log/history/online views need feature review |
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
| File Manager / Database Editor | No buyer-facing equivalent yet | Required for buyer parity: build a restricted workspace File Manager and table-scoped Database Editor with RBAC, CSRF, audit, backups and rollback; do not expose unrestricted filesystem roots, shell execution or arbitrary SQL |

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
- Buyer-facing File Manager is required, but it must be confined to administrator-approved application storage roots; reject symlinks and traversal, block executable uploads, enforce per-role operations and size limits, keep versioned backups, and log every write/delete/rename.
- Buyer-facing Database Editor is required, but it must be table-scoped with explicit schema/table allowlists, prepared-statement CRUD, row limits, pagination, read-only query inspection, destructive-action confirmation and backup/restore integration. Do not expose arbitrary SQL execution, DDL, shell access or database credentials to browser users.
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
11. **Advanced data operations:** restricted File Manager, table-scoped Database Editor, database backup/restore and reversible maintenance workflows.
12. **Final parity verification:** module-by-module tests, mobile/desktop UI QA, permission matrix, backup restore drill and documentation.

A module is “complete” only when all applicable layers and tests above are present. A visible menu item is not completion evidence.

## 7. Open questions / evidence still needed

- The local dashboard includes AI Models, but the supplied archive does not. To reproduce the exact existing AI Models screen, inspect that local page or receive its source/view. AAF can still build a secure native provider manager independently.
- Confirm whether the local installation has additional add-ons or a newer modified build beyond the supplied CodeCanyon archive. Keep this as a provenance question; do not silently merge different versions' behavior.
- Browser/runtime behavior and the user's local localhost database are not directly accessible from the GitHub workspace. Use user-supplied screenshots or exported source for those checks.

## 8. Evidence paths

the reference product:
- `Upload/admin/controllers/links.php`
- `Upload/admin/theme/default/header.php`
- `Upload/admin/app.php`
- `Upload/admin/controllers/*.php`
- `Upload/admin/theme/default/*.php`
- `Upload/admin/install/referenceseoinstall.sql`
- `Upload/core/cron.php`

AAF:
- `resources/views/admin/layout.php`
- `routes/admin.php`
- `app/Controllers/Admin/`
- `app/Controllers/Tools/ToolController.php`
- `app/Tools/ToolRegistry.php`
- `database/migrations/`
- `tests/run.php`


## 9. Deep source study — Tools Management, slugs and execution contract (2026-12-25)

### the reference product source files directly inspected
- `Upload/admin/controllers/links.php`
- `Upload/admin/controllers/manage-tools.php`
- `Upload/admin/controllers/edit-tools.php`
- `Upload/admin/theme/default/manage-tools.php`
- `Upload/admin/theme/default/edit-tools.php`
- `Upload/core/routes/custom_router.php`
- `Upload/core/controllers/seotools.php`
- `Upload/admin/controllers/google-custom-search-api.php`
- `Upload/admin/theme/default/google-custom-search-api.php`
- `Upload/admin/controllers/sitemap.php`
- `Upload/admin/controllers/miscellaneous.php`
- `Upload/admin/controllers/cron-job.php`
- `Upload/admin/install/referenceseoinstall.sql`

### Exact the reference product tool-management data contract
The installer defines `seo_tools` with these columns:
- `id`: numeric primary key.
- `tool_name`: display name.
- `tool_url`: public URL slug used by the custom router.
- `uid`: stable internal tool identifier (dispatcher key such as PRxx/SDxx).
- `icon_name`: tool icon.
- `meta_title`, `meta_des`, `meta_tags`: page SEO metadata.
- `about_tool`: long-form tool page content.
- `captcha`: per-tool CAPTCHA switch.
- `tool_show`: public visibility/enable switch.
- `tool_no`: sort/position value.
- `tool_login`: login-required switch.

The schema stores many of these as TEXT. AAF should preserve the product capabilities but use typed columns, validation, constraints and migrations.

### Manage Tools list behavior
- Controller loads the tool records from `seo_tools`.
- List shows UID, Tool Name, Status, Position, Edit and Disable/Enable actions.
- The legacy enable/disable actions are GET query parameters and directly update `tool_show`; AAF must use CSRF-protected POST actions.
- Position is a stored ordering field (`tool_no`); it is not merely visual text.
- Tool UID is the dispatcher identity and must not be confused with the editable public slug.

### Edit Tool form — all observed fields
1. Tool Name.
2. Tool URL (public slug; UI previews the full URL and normalizes it with `uriFix()`).
3. Enable/Disable.
4. Login required / not required.
5. Sort Order.
6. Meta Title.
7. Meta Description.
8. Keywords (comma-separated).
9. CAPTCHA enabled/disabled.
10. About this SEO Tool (CKEditor rich-text field).

The form posts these fields to the edit controller. It stores the public slug in `tool_url`, display order in `tool_no`, keyword metadata in `meta_tags`, rich content in `about_tool`, and access/CAPTCHA switches in `tool_login` and `captcha`.

### Public slug and dispatcher lifecycle
- `core/routes/custom_router.php` looks up the requested route by `seo_tools.tool_url`.
- If a matching record exists and `tool_show` is true, it changes the controller to `seotools` and passes the record's `uid` as `toolUid`.
- The dispatcher in `core/controllers/seotools.php` selects the implementation/output template by stable UID (e.g. PR01, PR02, ...), not by the public slug.
- Consequently, the reference product permits a public slug to change without changing the internal UID. AAF should model this distinction explicitly: immutable registered implementation key/class + editable, unique public slug/route alias. Never let a form submit an arbitrary PHP class name.
- Disabled tools do not enter the normal tool dispatch path. The public route must not expose disabled tools.
- Login-required is checked on the public route for guest users when registration is enabled; the user is redirected to login.
- CAPTCHA is not just metadata: the dispatcher resolves global CAPTCHA settings, applies a global all-tools CAPTCHA override when configured, otherwise applies the per-tool flag, and loads generation/verification logic for the tool's output request. Premium session state can bypass the per-tool challenge.
- Tool metadata and About content are loaded from the DB and passed into the public tool page. About content is decoded for rendering; AAF must sanitize/allowlist rich HTML rather than blindly trust admin-supplied markup.

### the reference product implementation caveats found
- Manage Tools enable/disable uses GET state changes.
- Edit controller uses interpolated SQL and broad escaping; no CSRF check is visible in the inspected controller.
- Public slug is interpolated into a route lookup query; this is a legacy injection risk.
- Tool CAPTCHA configuration depends on a global provider/configuration and cannot be safely reproduced by merely adding a checkbox.
- The per-tool editor's CKEditor integration exposes a file-manager browse/upload URL; AAF must use a restricted media library with upload validation and permissions.
- the reference product's slug field is editable independently of UID; preserving this distinction is essential for URL changes without changing the tool implementation.

### AAF parity gap — current main-branch code review
- `tools` already stores `slug`, `name`, `class_name`, `icon`, `is_active`, `maintenance_mode`, `captcha_enabled`, `access_level`, `meta_title`, `meta_description`, `canonical_url`, `long_article_html`, and `settings_json`.
- It does not yet store a dedicated sort order or meta keywords field.
- `ToolsController::index()` currently fetches all tools ordered by name. The query-string search/status/page values are read, but the DB query does not apply filters or pagination. The controller repeats the all-tools query.
- The current edit modal exposes enable, maintenance, meta title, meta description and canonical URL only. It does not expose public slug, ordering, keywords, login/access rule, CAPTCHA, icon, or About content.
- The view includes a bulk-action form targeting `/admin/tools/bulk`, but the reviewed admin route/controller does not register that endpoint.
- `ToolController::directory()` enumerates the static `ToolRegistry::all()` without checking DB activation state.
- `ToolController::execute()` dispatches by static class slug and does not load the tool's DB row to enforce `is_active`, `maintenance_mode`, `access_level`, or `captcha_enabled`.
- The static registry is the trusted implementation allowlist. Any DB-driven dispatcher must map only to a registered class and reject unknown implementation keys.

### AAF implementation contract for Tools Management
- Preserve a stable immutable implementation key (registry key/class) and expose a separately editable public slug with unique index and redirect/canonical policy for slug changes.
- Add typed `sort_order` and `meta_keywords` fields; retain existing `long_article_html` as the About field unless a migration establishes a clearer compatibility mapping.
- Support name, public slug, icon, category, status, sort order, SEO title/description/keywords, canonical, About rich content, login/access level, maintenance and CAPTCHA configuration.
- List UI must implement real search, status/category filters, stable sorting, pagination, bulk actions and per-row edit; all writes use POST + CSRF + RBAC + audit events.
- Public directory and every execution endpoint must query/enforce DB state. Disabled or maintenance tools must not execute. Login-only tools must check the authenticated user at runtime. CAPTCHA must remain unavailable in admin settings until a real challenge/verification provider is wired end-to-end.
- Validate slug syntax/uniqueness, order bounds, metadata lengths, canonical host/path, category existence, access-level enum, and sanitized rich content. Keep output escaped and use prepared statements.
- Update sitemap, internal links, canonical metadata and slug redirects when public slugs change.
- Add tests for disabled-tool directory omission and execution denial, maintenance denial, guest/login access, stable implementation mapping, slug uniqueness/redirects, ordering, filters, pagination, metadata persistence, rich-content sanitization, and bulk-action CSRF/authorization.

### Additional module source notes from this pass
- Google Custom Search API controller creates/uses a `google_custom_search_api` table with API key, total credits, available credits and date; the UI supports adding keys and a server-side DataTables list. The legacy controller's delete action is route-driven and interpolates the ID; AAF should use encrypted key storage, masked display, quota accounting and POST deletion.
- Sitemap settings are persisted inside serialized `site_info.other_settings`, including gzip, cron, multilingual, auto, priority and frequency. Build is a separate action that includes `sitemap-build.php` and checks whether `sitemap.xml` exists.
- Miscellaneous includes cleanup actions for temp files, cached screenshots, recent/input history, analytics, admin history, unverified users and all users. Several actions are destructive; AAF must use retention policies, preview/dry-run, confirmation, granular permissions and audit logs rather than a one-click wipe.
- Cron Job viewer reads/clears a cron log and displays the cron command/path. AAF must avoid exposing absolute filesystem paths or shell execution controls to ordinary admins; show scheduler health and documented setup instructions instead.

### Evidence boundary
This pass is source inspection of the exact supplied the reference product archive and static review of AAF's main-branch files. It is not a live test of the user's localhost the reference product installation or AAF's MySQL/browser runtime. The user's local dashboard includes an AI Models entry that remains a separately user-observed feature; its exact UI/behavior is not in this archive.


## 10. PR #65 — AAF Theme Studio parity implementation update (2027-01-01)

The following Theme Studio implementation has been added on feat/premium-theme-manager-clone-workflow (PR #65 remains draft and unmerged):

- Per-theme settings are stored independently; cloned themes can be edited and visually configured without activating them.
- Theme cards expose independent Edit, Visual Builder, Live Preview and Apply actions. Clone completion opens the clone's editor.
- Branding supports image, text and allowlisted safe-HTML logos; image and favicon uploads are validated, path-contained and previewable in the browser. ICO favicon files are supported.
- Layout controls now affect both shipped storefront themes: left/right sidebar, optional sidebar search, language switcher, homepage search, Browse More Tools, popular tools and footer tools.
- Popular tools are loaded from the active tool/category catalogue, in configured order, with disabled and maintenance tools excluded.
- The language switcher reads the active Localization Catalog and only replaces explicitly keyed data-i18n text/attributes.
- Theme Builder is now a visual section editor with add/remove/reorder, validated section types and live section preview; the saved section JSON remains a server-side validated contract.
- /theme-preview renders the selected installed theme's actual template. Public homepage, category, tool and blog-post routes resolve the active theme's matching template with realpath containment and default-theme fallback.
- Theme defaults for dark mode and RTL are respected unless a visitor has already saved a local accessibility preference.
- Theme ZIP import has bounded archive/entry sizes, traversal/symlink/duplicate-path rejection, staging and cleanup protections.

**Verification status:** source changes and regression/browser test updates are committed, but the newest CI run must complete before claiming PHP, MariaDB, MySQL or browser checks pass. Visual verification on real desktop/tablet/mobile devices is still outstanding. No merge has been performed.

**Still outstanding in this Theme Studio workstream:** verify all new controls in a browser against both themes; exercise real logo/favicon uploads and failed-save cleanup; confirm clone metadata and independent settings; verify the live preview and visual editor through Playwright; finish MySQL 8.0 browser, MariaDB and PHP regression runs.

The wider AtoZ dashboard parity program remains separate from PR #65. In particular, the buyer-facing File Manager and Database Editor are required work items under the restricted design above; they are not marked complete by this Theme Studio implementation.


## 11. Advanced Features — exact AtoZ behavior and AAF buyer-facing replacement

Direct inspection of the AtoZ source repository confirms:

- File Manager is exposed at Upload/admin/exploder/index.php. Its checked-in defaults include $use_auth = false, $root_path = $_SERVER['DOCUMENT_ROOT'], and $edit_files = true; this exposes a broad document-root file surface and editing capability.
- Database Editor is exposed at Upload/admin/exploder/db-editor.php. It checks an AtoZ admin session token, then loads an Adminer plugin with a one-click login populated from the application's database host, username, password and database name.
- Database Backup is a separate admin controller with settings for gzip and scheduled backups, plus immediate backup, download and backup-list actions.

AAF will include buyer-facing equivalents rather than omitting these menu capabilities:

1. **File Manager:** a polished file browser rooted only in explicitly approved application-owned directories (for example, a theme's public assets or a dedicated uploads workspace). Include list/search, folder navigation, upload, rename, move, copy, download, delete, text preview and safe text editing where the file type is explicitly allowed. Enforce RBAC per operation, CSRF, MIME/extension and size checks, symlink/traversal rejection, executable-file blocking, versioned backups, audit records and recoverable trash. No document-root browsing, .env/secret access, vendor/core PHP editing or shell execution.
2. **Database Editor:** a polished schema/table browser for explicitly approved business tables. Include paginated row browsing, safe search/filter, allowlisted column editing, insert/update/delete through prepared statements, export with permission checks, read-only schema inspection and transaction-aware rollback where supported. Enforce table/column allowlists, role permissions, row and export limits, CSRF, audit records, destructive confirmations and automatic pre-change backups. Do not expose Adminer, database credentials, arbitrary SQL execution or DDL through the browser.
3. **Database Backup:** retain the existing backup service and complete the buyer workflow with encrypted/off-webroot storage, integrity verification, scheduled retention, authenticated downloads and tested restore/rollback.

These are required parity features, not optional exclusions. They will be implemented as a dedicated advanced-operations workstream after Theme Studio verification so their security tests and backup/restore behavior can be reviewed independently.
