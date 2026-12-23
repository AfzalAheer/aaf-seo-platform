# MASTER ENGINEERING SPECIFICATION (v2.0 – FINAL LOCK)
## Afzal Aheer Framework (AAF) – Enterprise PHP SaaS & SEO Tools Platform

- **Commercial Product:** CodeCanyon Enterprise PHP Script
- **Core Framework:** Afzal Aheer Framework (AAF v1.0.0) – Proprietary Reusable Engine
- **Extension Ecosystem:** AddonsAF (Signed, Sandboxed, Rollback-Protected Plug-in Architecture)
- **Runtime Baseline:** PHP 8.2+ (Strict Types), MySQL 8.0+ / MariaDB 10.6+, PDO, Composer PSR-4, HTML5, CSS3, Vanilla ES2022 JS, JSON i18n
- **Host Compatibility:** Shared Hosting (cPanel/DirectAdmin/Apache/LiteSpeed/Nginx) + VPS/Cloud (Capability-based Redis/APCu/WebP/AVIF/Brotli)
- **Engineering Benchmarks:** < 5ms Framework Cold Boot, 90–98+ Lighthouse/PageSpeed Target, WCAG 2.2 AA Compliant, Zero OWASP Top-10 Vulnerabilities

---

## 1. NON-NEGOTIABLE ARCHITECTURAL & COMMERCIAL RULES
1. **Strict Separation of Concerns:**
   - `core/` (`AAF\`) is 100% domain-agnostic and reusable for future SaaS products. It must NEVER import classes from `app/`, `addons/`, or `themes/`.
   - `app/` (`App\`) implements the SEO Tools SaaS application using `AAF\` contracts and services.
   - `addons/` (`Addons\`) contains self-contained paid/free extensions. Installing, updating, or removing an add-on must NEVER modify files inside `core/` or `app/`.
   - `themes/` contains presentation-only templates and assets. Themes must NEVER execute raw SQL or bypass `SecurityManager`.
2. **Zero-Bloat Performance First:** No heavy third-party frameworks, no mandatory Node.js build steps on customer servers, and no mandatory Redis daemons.
3. **Production Completeness:** Zero stub methods, dummy buttons, hardcoded demo credentials, or placeholder features. Every admin control, tool, migration, and diagnostic check must be 100% functional.
4. **Disclosure & Originality:** 100% original code authored under Afzal Aheer Framework (AAF) copyright. Any third-party permissive library (if used via Composer) must be disclosed in `docs/licenses.html`.

---

## 2. COMPLETE DIRECTORY & PSR-4 NAMESPACE BLUEPRINT

```text
aaf-seo-platform/
├── .devcontainer/
│   └── devcontainer.json           # One-click GitHub Codespaces PHP 8.2 + MariaDB setup
├── addons/                         # AddonsAF Ecosystem (Namespace: Addons\)
├── app/                            # Application Domain (Namespace: App\)
│   ├── Controllers/
│   │   ├── Admin/                  # Dashboard, Users, Roles, Tools, Categories, Themes, Addons, Ads, Seo, Blog, Settings, Backups, Diagnostics
│   │   ├── Api/V1/                 # Versioned REST API Controllers (ToolsApi, AuthApi, StatsApi)
│   │   ├── Auth/                   # AuthController, OAuthController, SecurityController, UserAccountController
│   │   ├── Blog/                   # BlogController (Index, Post, Category, Tag, Author, Feed)
│   │   └── Tools/                  # ToolController (Directory, Category, SingleTool, Execute, Favorite, Dashboard)
│   ├── Middleware/                 # AuthMiddleware, AdminMiddleware, PermissionMiddleware, MaintenanceMiddleware, RateLimitMiddleware, IpGuardMiddleware, ApiTokenMiddleware
│   ├── Models/                     # Strict PDO Repositories (Parameterized SQL only)
│   ├── Services/                   # SeoMetaBuilder, SitemapGenerator, JsonLdBuilder, RedirectManager, AnalyticsService, AdManagerService, BackupService
│   └── Tools/                      # 32+ Modular Tools
│       ├── Contracts/              # ToolInterface.php, AbstractTool.php, ToolResult.php
│       ├── Seo/                    # 8 SEO Tools
│       ├── Text/                   # 7 Text Tools
│       ├── Image/                  # 6 Image Tools
│       ├── Developer/              # 6 Developer Tools
│       └── Calculator/             # 5 Calculator Tools
├── bootstrap/
│   ├── app.php                     # Deterministic Lifecycle Boot & Service Bindings
│   └── providers.php               # Ordered Service Providers Registry
├── config/
│   ├── app.php                     # App Name, Version, URL, Timezone, Locale, Maintenance, Feature Flags
│   ├── database.php                # PDO MySQL/MariaDB DSN, utf8mb4, Slow Query Threshold (100ms)
│   ├── oauth.php                   # Google, Facebook, Twitter/X (OAuth 2.0 + PKCE) Config
│   ├── performance.php             # Cache Driver (file/apcu/redis), Minify, WebP/AVIF, ETag, Critical CSS, CDN
│   └── security.php                # Session Flags, CSRF, Rate Limits, IP Rules, MIME Whitelist, License Grace Days
├── core/                           # AFZAL AHEER FRAMEWORK (Namespace: AAF\)
│   ├── Addons/                     # AddonManager, ManifestValidator, SignatureVerifier, SnapshotRollback, LicenseClient
│   ├── Cache/                      # CacheInterface, FileCache, ApcuCache, RedisCache, CacheFactory
│   ├── Container/                  # Container, ServiceProvider
│   ├── Database/                   # Connection, QueryBuilder, Migrator, SlowQueryMonitor
│   ├── Diagnostics/                # HealthMonitor, SecurityAuditor, FileIntegrityMonitor, RecoveryManager
│   ├── Events/                     # HookManager (addAction, doAction, addFilter, applyFilters)
│   ├── Http/                       # Request, Response, Router, MiddlewarePipeline, InputValidator
│   ├── Performance/                # AssetMinifier, ImageOptimizer, ETagHandler, HtmlCompressor
│   ├── Queue/                      # QueueInterface, SyncQueue, DatabaseQueue, CronScheduler
│   ├── Security/                   # SecurityManager, AuthManager, RbacManager, RateLimiter, IpGuard, TwoFactorManager, OAuthManager, SessionManager, UploadValidator, AuditLogger, SecretVault
│   ├── Support/                    # EnvLoader, ConfigManager, Logger, ExceptionHandler, FeatureFlags, Translator
│   └── Theme/                      # ThemeManager, ChildThemeResolver, NavigationBuilder, AccessibilityManager
├── database/
│   ├── migrations/                 # 001_... through 012_... Sequential Schema Migrations
│   └── seeds/                      # InitialSeeder (Roles, Permissions, Admin, 32 Tools, Settings, Starter Pages)
├── docs/                           # Offline Searchable HTML Documentation Suite
├── install/                        # Self-Locking Web Installer (/install -> writes storage/install.lock)
├── public/                         # Web Document Root
│   ├── assets/                     # Core Admin & System Minified Assets
│   ├── themes/                     # Published Active Theme Assets
│   ├── uploads/                    # Avatars, Blog Media, WebP/AVIF Cache (.htaccess blocks PHP/CGI)
│   ├── .htaccess                   # Brotli/GZIP, Cache-Control, Security Headers, Front Controller Rewrite
│   └── index.php                   # Single Entry Point (< 5ms cold boot)
├── storage/                        # Protected Internal Storage (Deny All .htaccess)
│   ├── backups/                    # Automated Pre-Update & Pre-Addon DB/ZIP Snapshots
│   ├── cache/                      # Compiled Routes/Config, Query Cache, Page Cache, License Grace Cache
│   ├── logs/                       # app.log, security.log, slow_queries.log, addons.log, queue.log
│   └── sessions/                   # Hardened Session Storage
├── themes/
│   ├── aaf-default/                # Theme 1: Clean Modern SaaS (Light/Dark + RTL + WCAG 2.2 AA)
│   └── aaf-pro-grid/               # Theme 2: High-Density Fast Tool Directory (Light/Dark + RTL)
├── tests/                          # Automated PHP CLI Test & Security Verification Suite
├── .env.example
├── aaf                             # CLI Runner (migrate, rollback, seed, backup, health, integrity:build, schedule:run, key:generate)
└── composer.json
```

---

## 3. CORE DATABASE SCHEMA CONTRACT (`database/migrations/`)
All tables must use `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` with proper foreign keys and composite indexes for zero N+1 bottlenecks:

1. **`001_create_rbac_and_users.php`:** `roles`, `permissions`, `role_permissions`, `users` (with `two_factor_secret`, `two_factor_enabled`, `two_factor_recovery_codes`, `avatar`, `email_verified_at`, `status`), `user_login_logs`.
2. **`002_create_oauth_and_sessions.php`:** `user_oauth_accounts` (`provider`, `provider_user_id`, tokens), `user_sessions` (`session_id_hash`, `ip_address`, `device_label`, `last_active_at`), `password_reset_tokens`, `email_verification_tokens`, `api_tokens` (hashed bearer keys + scopes).
3. **`003_create_settings_and_audit.php`:** `settings` (`group`, `key`, `value`, `is_encrypted`, `autoload`), `feature_flags`, `admin_audit_logs` (immutable actor, action, entity, old/new JSON, IP).
4. **`004_create_tools_engine.php`:** `tool_categories` (slug, icon, sort_order, meta_title, meta_description, is_active), `tools` (category_id, slug, class_name, icon, is_featured, is_active, maintenance_mode, captcha_enabled, access_level, views_count, uses_count, meta_title, meta_description, canonical_url, long_article_html, settings_json), `tool_usage_logs`, `user_favorite_tools`.
5. **`005_create_seo_and_blog.php`:** `redirects` (source_path, target_url, status_code `301`/`302`, hits, is_active), `blog_categories`, `blog_tags`, `posts` (author_id, category_id, slug, title, excerpt, content_html, featured_image, featured_alt, meta_title, meta_description, canonical_url, noindex, status, published_at), `post_tags`.
6. **`006_create_ads_and_analytics.php`:** `ad_placements` (zone, name, provider `adsense`/`html`, code, device_rule, role_rule, starts_at, ends_at, impressions, clicks, is_active), `analytics_daily_stats` (date, path, tool_slug, country_code, device_type, views, unique_visitors), `analytics_query_logs` (masked query hash, tool_slug, created_at).
7. 007_create_addons_and_themes.php: installed_addons (slug, name, version, status, license_key_encrypted, license_status, license_verified_at, manifest_json), addon_history_logs, installed_themes (slug, name, version, parent_slug, is_active, settings_json), navigation_menus.
8. 008_create_queue_and_jobs.php: jobs (queue, payload, attempts, available_at, created_at), failed_jobs.

4. ADDONSAF HOOKS & DEVELOPER API CONTRACT

Add-ons register via addons/{slug}/AddonServiceProvider.php using HookManager:
• Actions: aaf.booted, aaf.admin.menu, aaf.user.registered, aaf.user.logged_in, aaf.tool.before_execute, aaf.tool.after_execute, aaf.theme.head, aaf.theme.footer
• Filters: aaf.tools.register (allows add-ons like ai-tools-pro to inject new tools), aaf.tool.access_check (allows subscription-pro or credit-engine-pro to gate/deduct credits before execution), aaf.seo.meta, aaf.sitemap.urls, aaf.admin.dashboard_widgets
• Official Paid Add-on Compatibility Targets: subscription-pro, credit-engine-pro, payment-gateway-pro (Stripe/PayPal/Local), coupon-manager-pro, affiliate-pro, invoice-manager-pro (PDF invoices), white-label-pro, team-collaboration-pro.

5. SEO, SPEED & ACCESSIBILITY ENGINEERING LOCKS

• Fast Loading (< 5ms Boot / 90–98+ PageSpeed):
	• Autoloaded settings cached in storage/cache/settings.php (invalidated automatically on admin save) so normal page loads execute <= 3 SQL queries.
	• AssetMinifier compiles and hashes theme CSS/JS into public/themes/{slug}/build/ with Cache-Control: public, max-age=31536000, immutable and ETag headers.
	• ImageOptimizer converts uploaded images to WebP (and AVIF when supported) while keeping originals, generating responsive sizes, and enforcing loading="lazy" + explicit dimensions to prevent CLS.
	• Zero external render-blocking fonts or heavy JS frameworks; Vanilla JS progressive enhancement only.
• Technical SEO Engine:
	• Clean slug URLs (/tool/{slug}, /category/{slug}, /blog/{slug}), self-referencing canonicals, Open Graph + Twitter Cards, dynamic JSON-LD (WebApplication, SoftwareApplication, Article, BreadcrumbList), dynamic /sitemap.xml + /sitemap-index.xml, editable /robots.txt and /ads.txt, 301/302 redirect middleware, and custom 404 response.
• WCAG 2.2 AA Accessibility:
	• Skip-to-content link, keyboard-navigable menus and modals with focus traps, ARIA live regions for tool results, :focus-visible high-contrast indicators, >= 4.5:1 contrast defaults, and persistent user toggles for High Contrast, Font Scale (100%/115%/130%), and Reduced Motion.

6. SEQUENTIAL AI AGENT EXECUTION PROMPTS (RUN ONE BY ONE)


Prompt 1 — Environment & Phase 1 (AAF Core & Centralized Security)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 1, 2, 5). Verify PHP 8.2+ and MariaDB/MySQL in this Codespace. Build Phase 1: AAF Core Framework & Centralized Security: composer.json, PSR-4 autoloader, Container, ServiceProvider, EnvLoader, ConfigManager, HookManager, Logger, ExceptionHandler, Request, Response, Router, MiddlewarePipeline, SecurityManager (HTTP security headers, secure sessions, CSRF, XSS escape, Argon2id), CsrfMiddleware, and public/index.php with / and /health JSON diagnostics. Run php -l on every file and verify HTTP 200 responses.

Prompt 2 — Phase 2 (Database Engine, Migrations, Auth, RBAC, OAuth & 2FA)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 2 & 3). Build Phase 2: Database Engine & Complete User Management: PDO Connection, whitelist QueryBuilder, SlowQueryMonitor, CLI php aaf migrate, and migrations 001 through 003. Implement AuthManager (with sliding-window RateLimiter and IpGuard), RbacManager, OAuthManager (Google, Facebook, Twitter/X PKCE), TwoFactorManager (RFC 6238 TOTP + recovery codes), SessionManager (device tracking & remote revocation), UploadValidator (magic-byte MIME check), AuditLogger, and UserAccountController. Run migrations and test auth/2FA/session endpoints.

Prompt 3 — Phase 3 (Admin Control Panel & 32 Built-in Modular Tools)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 2, 3 & 4). Build Phase 3: Admin Control Panel & 32 Modular Tools. Run migration 004. Implement ToolInterface, AbstractTool, ToolResult, and all 32 fully working tools across SEO (8), Text (7), Image (6), Developer (6), and Calculator (5) categories with server-side validation, favorites, history, and usage stats. Build the complete Admin Panel UI and controllers for Dashboard KPIs, Users, Roles, Tools, Categories, Settings, SMTP, Cache, Logs, Audit Trail, and One-Click DB Backup/Restore.

Prompt 4 — Phase 4 (Theme Engine, WCAG 2.2 AA & Two Starter Themes)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 2, 3 & 5). Build Phase 4: Advanced Theme Engine & Two Complete Themes. Run migration 007 (theme tables). Implement ThemeManager, ChildThemeResolver, NavigationBuilder, and AccessibilityManager supporting ZIP validation, live preview, brand color variables, logo/favicon, custom CSS/JS, header/footer/homepage section manager, Light/Dark mode, RTL/LTR switching, WCAG 2.2 AA accessibility toolbar, and theme backup/restore. Build two complete, fast-loading, zero-business-logic themes: themes/aaf-default and themes/aaf-pro-grid.

Prompt 5 — Phase 5 (SEO Engine, Blog CMS, AdSense Monetization & Analytics)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 3 & 5). Build Phase 5: SEO, Content, Monetization & Analytics. Run migrations 005 and 006. Implement SeoMetaBuilder, JsonLdBuilder, dynamic /sitemap.xml & sitemap index, /robots.txt editor, 301/302 RedirectManager, custom 404, built-in Blog CMS (posts, categories, tags, authors, related posts), AdSense/HTML Ad Manager (7 zones, device/role rules, scheduling, /ads.txt editor, Anti-AdBlock option, GDPR cookie consent), and privacy-safe Analytics with CSV/JSON export.

Prompt 6 — Phase 6 (AddonsAF Ecosystem & Grace-Period License Engine)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 1, 3 & 4). Build Phase 6: AddonsAF Extension & Licensing Engine. Implement AddonManager, ManifestValidator, SignatureVerifier, SnapshotRollback, and LicenseClient (with encrypted 7-day offline grace cache). Build the Admin AddonsAF UI (upload ZIP, inspect manifest/permissions, install with automatic snapshot backup, rollback on failure, activate/deactivate, update, uninstall, license activation). Build a working sample extension addons/sample-seo-audit-pro/ demonstrating hooks, isolated migrations, and settings without modifying core/.

Prompt 7 — Phase 7 (Performance Engine, Queue/Scheduler & System Diagnostics)

Read AAF-Master-Blueprint-and-Prompts.md (Sections 2, 3 & 5). Build Phase 7: Performance, Queue & System Diagnostics. Run migration 008. Implement capability-based CacheManager (FileCache, ApcuCache, RedisCache), AssetMinifier (CSS/JS/HTML + content-hash cache busting), ETagHandler, ImageOptimizer (WebP/AVIF + responsive thumbnails), DatabaseQueue + CronScheduler (php aaf schedule:run), and Admin System Diagnostics (HealthMonitor, SecurityAuditor, SHA-256 FileIntegrityMonitor, PHP/extension/DB checks, Maintenance Mode, and Recovery Mode).

Prompt 8 — Phase 8 (Self-Locking Web Installer & Update Manager)

Read AAF-Master-Blueprint-and-Prompts.md (Section 2). Build Phase 8: Installation Wizard & Update Manager. Create /install multi-step web wizard (PHP 8.2+ check, required extensions check, directory write permissions, live PDO DB connection test, automated migrations + InitialSeeder, Super Admin creation, .env generation, storage/install.lock enforcement, and post-install diagnostics). Build Admin UpdateManager (version check, changelog viewer, pre-update snapshot backup, migration runner, preservation of customer settings/addons/themes, and one-click rollback).

Prompt 9 — Phase 9 (Automated Test Suite & Security Audit)

Read AAF-Master-Blueprint-and-Prompts.md. Build Phase 9: Automated Testing & Security Verification. Create CLI test runner php tests/run.php verifying: 100% PHP 8.2 syntax (php -l), DI container resolution, CSRF rejection on forged POST requests, XSS escaping, SQLi parameterization, RBAC access enforcement, AddonsAF install + migration + rollback, Theme switching, Installer lock, and execution of all 32 tools. Fix any bugs or performance bottlenecks found.

Prompt 10 — Phase 10 (Offline Documentation & CodeCanyon Release Package)

Read AAF-Master-Blueprint-and-Prompts.md. Complete Phase 10: CodeCanyon Delivery Package. Generate clean, searchable offline HTML documentation inside docs/ (index.html, installation.html, admin-guide.html, developer-api.html, addons-development.html, theme-development.html, rest-api.html, changelog.html, security-audit-report.html). Audit all files to ensure zero hardcoded secrets or dummy data, verify .env.example, and generate the clean CodeCanyon release archive.
