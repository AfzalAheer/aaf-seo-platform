# the reference product Reference Audit and AAF Study Register

Last consolidated: 2026-12-25  
Repository: [AfzalAheer/aaf-seo-platform](https://github.com/AfzalAheer/aaf-seo-platform)

## Purpose and evidence rules

The purchased the reference SEO Tools product archive is the reference **book**: inspect its user-visible workflows, data model, installer, extension system, themes, and operational behavior. AAF is the independent implementation **paper/exam**: implement original AAF code and architecture, not copied the reference product source. Keep the two codebases, schemas, naming, and licensing separate.

This register distinguishes:
- **Inspected/static**: source, archive, SQL, or documentation was read; this is not proof of runtime behavior.
- **Automated test**: a named test or GitHub Actions run passed.
- **Not yet verified**: requires more source inspection, live runtime checks, or a dedicated test.

Do not describe a static source review as a penetration test or a complete audit. Do not claim the entire the reference product product has been studied; this is a continuing audit register.

## Original the reference product source identity and inventory

Reference archive: `codecanyon-AZAorPoN-reference-seo-tools-search-engine-optimization-tools.zip` (about 41.56 MB).

Inspected archive facts:
- ZIP directory contained 7,919 entries; archive integrity check passed.
- Top-level entries included `Documentation/`, `Don't Upload/`, `Language Packs/`, `Readme.txt`, `URL Rewrite Rules/`, `Upgrade/`, and `Upload/`.
- Extracted inventory recorded 7,054 files and 865 directories (about 94.3 MB).
- Broad folder counts recorded: frontend themes 1,487 files; admin panel/views/assets 1,034; core 923; resources 866; upgrade history 2,699; documentation 20. Counts are inventory snapshots and may include nested assets or historical upgrade files.
- A first-pass SQL inventory recorded 24 tables; a later direct initial-schema inventory recorded 25. Treat the exact schema file and migration context as authoritative before making a table-count claim. The initial schema inspection found no foreign keys or unique indexes; `plugins` had no primary key, and several ID/status/date fields used TEXT.
- A first-pass inventory recorded three frontend themes; the later deep inspection counted 511 files in `default` and 473 in `simpleX`. Do not assume all theme directories were equally audited.

## the reference product application and installer findings

### Application layout
- Main uploaded application is under `Upload/`.
- Admin entry points include `admin/index.php` and `admin/app.php`; one inventory recorded 50 admin controllers.
- Routing/configuration includes `core/routes/` and `core/config/`.
- Dashboard areas include SEO tools/categories, add-ons, themes, security, backups/logs, cron, sitemap, and site administration.

### Installer and licensing
- Installer entry path inspected: `admin/install/index.php` redirects to `install.php`; related files include `process.php`, `finish.php`, and `upgrade.php`.
- Installer checks a legacy PHP minimum (5.4), MySQLi, mbstring, `allow_url_fopen`, PDO, WHOIS port 43, GD, cURL, XML/DOM, and writable paths.
- Existing root `config.php` can switch installer behavior into upgrade mode.
- Purchase-code/domain verification in `process.php` calls `http://lic.prothemes.biz/referenceseov2.php` (HTTP, not HTTPS). Response handling included valid/invalid/already-used/connection-error paths in the inspected flow.
- `finish.php` imports SQL, creates the administrator, and attempts to delete installer files.
- Database connection details are written to `core/config/db.config.php`; source escaping was weak.
- Transfer rules and complete licensing lifecycle were not fully verified.

### Admin tool management
- `manage-tools.php` enables/disables tools.
- `edit-tools.php` exposes tool name, URL, order, visibility, login-required, meta title, meta description, meta tags, CAPTCHA, and About content.
- Admin navigation inspected includes Dashboard; Manage Site; Analytics; SEO Tools; Advertisements; Email Setup; Administrators; Users; Pages; Interface; Sitemap; Miscellaneous; Addons; Cron Job; Error Log Viewer; PHP Information; Advanced Features (Beta), plus homepage categories and Google Custom Search API.
- Manage Themes clones themes recursively, rewrites XML metadata, and creates a `themes_data` BLOB column. Theme Builder editing is under Manage Themes, not a direct Interface submenu.
- Theme builder options inspected include logo/favicon upload, language switch, sidebar side, search, top/popular tools, and custom CSS.

### SEO tool dispatcher
- `Upload/seotools.php` is a central dispatcher of approximately 1,221 lines.
- It contains 51 branches: PR01–PR50 plus SD51. Each branch selects an output view and invokes inline logic/helpers.
- The default theme deep inventory recorded 116 PHP files, 70 CSS files, 91 JS files, and 51 output PHP files including the guard (50 tool outputs).
- `simpleX` recorded 101 PHP files, 68 CSS files, 88 JS files, and 50 output PHP files including the guard (49 tool outputs).
- Earlier helper inventory recorded 41 tool-helper files; this is a separate count from dispatcher branches and output views.
- `getTopSEOTools($con, $arr)` can throw a PHP 8 TypeError if passed null. A later SeoXTools theme issue called it with NULL from a footer.

### Themes and runtime
- `getThemeList()` scans `ROOT_DIR/theme/*`, reads `themeDetails.xml`, and checks compatibility value 1.0.
- Documentation recommends cloning the default theme instead of modifying the shipped original.
- 115 first-party PHP files across controllers/helpers/routes/bootstrap were linted in one pass with zero syntax errors; the default theme's 116 PHP files were separately linted.
- Static lint success does not establish runtime correctness, accessibility, or security.

### Add-ons
- Inspected package formats include ZIP, ZIPX, and ADDONPK.
- The legacy flow extracts packages and checks an `referenceseov4.tdata` marker.
- Packages may include `install.php`; the inspected path executes this PHP in the application privileges. Optional theme files may be copied into a theme.
- No signature/trusted-publisher verification was observed in the inspected installation path. This is a high-risk legacy design, not a pattern to reproduce in AAF.
- The exact add-on lifecycle, all package variants, and every cleanup/error branch remain to be audited.

### Database, authentication, and operations
- Admin session keys inspected include `AdminToken` and `AdminID`.
- Remember Me stored a raw password in a 300-day cookie in the inspected code.
- Legacy `passwordHash()` used an MD5/crypt combination.
- Inspected successful admin/customer login paths did not regenerate the session ID.
- Password reset generated a new random password and emailed it in plaintext.
- Customer status values observed: 0 pending verification, 1 active, 2 banned.
- Admin authorization appeared largely session-gated; granular RBAC was not evident in inspected paths.
- `core/cron.php` includes temporary cleanup/screenshot work and scheduled sitemap/database backup jobs.
- Sitemap generation includes homepage, enabled tools, active pages, optional multilingual alternates/gzip, and splitting at 50,000 URLs.
- Dashboard uses GeoIP, DB/disk information, online users, page views/unique visits, user/history data, and vendor news/update data.
- Upgrade flow appeared to use manual overwrite plus SQL upgrade scripts; a unified one-click updater/rollback was not confirmed.

## AAF independent architecture and project decisions

- AAF is an original PHP 8.2+ framework/application; do not transplant the reference product code or database schema.
- Keep framework/developer attribution distinct from the customer site's branding. Preserve third-party license notices; use a documented white-label policy if offered.
- Buyer license model under consideration: one purchase = one active installation/domain. Transfers should revoke/release the old binding before activation of the new one, with audit trail, transfer limits/cooldowns, and controlled grace periods. Do not claim PHP source can be made impossible to copy on buyer-controlled hosting.
- AddonsAF package trust must be verified before extraction and before any package code executes. Signed PHP is still executable trusted code, not sandboxed code.
- Avoid arbitrary package `install.php` execution by default. Keep capabilities/permissions explicit.
- Package validation should cover signature, file hashes, compatibility, IDs/dependencies, capabilities, paths, archive limits, symlinks, safe extraction, backups, rollback, migrations, and audit logs.

## AAF implementation record

### Provider lifecycle — PR #3
- PR: [#3 Harden AddonsAF provider lifecycle and isolate integration tests](https://github.com/AfzalAheer/aaf-seo-platform/pull/3)
- Branch: `feature/addonsaf-provider-lifecycle`
- State at consolidation: open, draft, unmerged.
- Refactors AddonsAF provider discovery to use AAF `ServiceProvider`, shared container, manifest/path validation, deterministic discovery, and register-then-boot lifecycle.
- Updates sample provider and bootstrap bindings.
- Adds isolated provider/install/rollback regression coverage.
- GitHub Actions run 51730340993 was reported passing PHP regression and phase-two security checks in the prior work record.
- Standing owner authorization permits the assistant to merge PRs; merge only in dependency order after the latest head has green CI, no unresolved conflicts, and no security gate is being bypassed.

### Signed package enforcement — PR #4
- PR: [#4 Enforce signed AddonsAF package integrity](https://github.com/AfzalAheer/aaf-seo-platform/pull/4)
- Branch: `feature/addonsaf-signed-packages`
- Depends on PR #3; its base was set to `feature/addonsaf-provider-lifecycle`.
- State at consolidation: open, draft, unmerged.
- Uses Ed25519 detached signatures and a signed manifest file map containing SHA-256 for every non-manifest archive file.
- Buyer install path fails closed if trusted public key is missing/malformed and verifies exact file set before extraction.
- Manifest path/permission validation and regression tests cover unsigned/tampered package rejection and rollback.
- Head SHA at validation: `0d0454f0e70b9f3fdad972ad7173c2b95837c352`.
- GitHub Actions run [51731122719](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51731122719) passed 36 regression checks and phase-two security checks.
- Remaining release gates at that point: publisher signing toolchain, key rotation/revocation, and production public-key provisioning.

### Current publisher signing work
- A separate publisher-only CLI signer is implemented at `vendor-service/bin/sign-addon.php`.
- It uses the same Ed25519 canonical JSON rules as the buyer verifier, hashes every package file, rejects symlinks/unsafe paths, signs the manifest, self-checks the signature, and writes a ZIP atomically.
- It reads the private signing key only from `AAF_ADDON_SIGNING_SECRET`; never commit a real key or ship it in buyer packages.
- End-to-end test invokes the CLI and verifies its generated ZIP using the buyer-side verifier. The PR #5 validation record identifies GitHub Actions run `51732033481`, which passed 37 PHP regression checks and phase-two security checks on head `98540df1eee0e494559e399cdc2e0f917825d726`.
- PR #5: https://github.com/AfzalAheer/aaf-seo-platform/pull/5 (draft follow-up based on PR #4). The single-key configuration is not rotation-ready; key IDs, multiple trusted keys, rotation, revocation, and compromise recovery remain separate work.


## AddonsAF installed-file integrity enforcement — PR #5 follow-up

- Date: 2026-12-25.
- AAF source inspected: `core/Addons/AddonManager.php`, `core/Addons/SignatureVerifier.php`, `core/Addons/AddonProviderLoader.php`, `app/Controllers/Admin/AddonsController.php`, `public/index.php`, and `tests/run.php`.
- Static finding: upload-time signature verification was present, but the active provider loader did not re-check installed files before executing provider PHP. This left a post-install modification gap.
- Implementation: `SignatureVerifier::verifyInstalledDirectory()` validates the installed manifest signature, hashes every expected file, rejects symlinks and unsafe paths, and rejects extra/missing files (excluding the root manifest and runtime activation markers).
- Integration: `AddonProviderLoader` now requires this integrity check before including any active provider. `public/index.php` supplies the buyer-side `AAF_ADDON_PUBLIC_KEY`; if it is absent, active add-ons fail closed and are not loaded.
- Regression coverage: the active provider fixture is now signed with an ephemeral test key; tests assert valid installed content loads and modified installed content is blocked before provider inclusion.
- Commits on PR #5 branch: `5436339c51ffe46b7a2823d24f20127ba6d2daba` (initial verifier), `dcd096b2285f3297507f107de83760c502f4bc2c` (loader enforcement), `a029b4df1d24a4b8e76b37ba39260cbcf55fd8a5` (runtime key wiring), `b2babdea412829926f75c9f19e870f7f7def6491` (signed fixture and tamper regression), `2f0e26668706d2db7826f31bcb0b4959635684fa` (path-handling correction), and `124b77251fbcdea5f6d9fb06d6eccf017c4b8c85` (missing-key and extra-file regression coverage).
- Evidence status: source edits committed; GitHub Actions status for the latest commit was queried but no run/status was returned at the time of this entry. Do not call this change tested until CI passes.
- Remaining risks: a local filesystem writer may race the integrity check and provider include (TOCTOU); this is not an OS sandbox. Archive installation still needs staged/atomic extraction and robust rollback-failure handling. Migration transactionality, keyring/rotation/revocation, and capability enforcement remain open.

## Outstanding the reference product study queue

Continue source-led inspection and update this register with exact file paths and evidence:
1. Complete installer/upgrade SQL path, schema deltas, and rollback behavior.
2. Admin route/controller authorization and all role/permission boundaries.
3. All 51 `seotools.php` branches: inputs, validation, helper dependencies, output templates, CAPTCHA/login behavior, and failure modes.
4. Add-on package variants, install/uninstall/migration/theme-copy behavior, cleanup, and remote catalog APIs.
5. Theme selection, cloning, settings storage, language system, and frontend request lifecycle.
6. Cron tasks, backups, restore validation, logs, and file/database maintenance.
7. Public APIs, authentication, rate limits, and third-party integrations.
8. Security review of uploads, file manager, database editor, license endpoints, SMTP, and admin utilities.
9. Live installation and runtime compatibility. Static source analysis alone is insufficient.

## Outstanding AAF engineering queue

1. **Completed CI gates:** PR #5 head run [51735125313](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51735125313) passed 48 PHP regression checks and `tests/phase2.php`; post-merge `main` run [51735278186](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51735278186) also passed both suites. These automated tests do not replace a production buyer-install test or close the other release gates.
2. Define publisher key IDs, multi-key trust configuration, key rotation/revocation, and compromise recovery.
3. Add signing provenance and reproducible package build metadata; keep secrets in a secret manager.
4. **Implemented:** installed add-on integrity is re-checked after extraction, before activation, before migration execution, and before active provider inclusion.
5. Review archive extraction atomicity and restore behavior under disk-full, permission, and process interruption failures.
6. Make migration execution transactional where supported and record applied migration provenance.
7. Complete add-on permissions/capability enforcement; a manifest declaration alone is not an OS sandbox.
8. Review PR #3 and PR #4 dependency order; the owner has authorized merging, but each PR still requires current-head green CI and conflict-free mergeability.

## Change log discipline

For every future implementation, append:
- Date and scope.
- Exact source files inspected (the reference product and/or AAF).
- Findings with evidence status (static, test, live).
- AAF files changed and commit SHA.
- PR URL, base/head branches, and merge status.
- CI run URL, test count, passed/failed/skipped results.
- Known risks and next concrete task.

Never record a planned task as completed. Never store credentials, private keys, purchase codes, or other secrets in this register.


## PR #5 CI follow-up — 2026-12-25

- Updated the existing `.github/workflows/php-security-tests.yml` trigger policy so the PHP regression and phase-two security suites run on feature-branch pushes and pull requests.
- Updated `vendor-service/ADDON-PUBLISHING.md` to accurately describe the installed-provider runtime integrity gate and its limitations.
- Commits: documentation correction `e13f5e2408a14566601ac7fc39ac18841870df9a`; CI workflow `3228b84ab220ed832ae48740d54cf06deb72b7dd`.
- The first standalone workflow attempt was invalid at the run level and was removed. The existing PHP security/regression workflow was broadened to include feature-branch pushes and pull requests. Subsequent code hardening received a fresh full run on the latest head; see the final re-audit entry below.


### Final current-head CI confirmation

- GitHub Actions run [51733668864](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51733668864) completed **successfully** on PR #5 head `ec2c5918a80c47ccc522eb443cf2527180c99546`.
- Both `php tests/run.php` and `php tests/phase2.php` passed; PHP setup and Composer installation also passed.
- This is the first successful full security/regression run on the updated PR head after the workflow trigger correction.
- No PR merge was performed. PR #5 remains a draft and depends on PR #4 / PR #3.


## the reference SEO Tools v4 package add-on workflow — direct source re-audit (2026-12-25)

Reference archive re-opened and ZIP integrity re-checked successfully (`testzip() == None`, 7,919 entries). The following are direct static-source observations:

- `Upload/admin/controllers/manage-addons.php`: checks ZIP support and writability of `admin/addons`; accepts `.zip`, `.zipx`, and `.addonpk`; upload size ceiling is approximately 999.5 MB; duplicate filenames are renamed with a random numeric prefix.
- Uploaded packages are extracted to a temporary `ad_<random>` directory. The controller checks `referenceseov4.tdata` or `referenceseov3.tdata`; `referenceseo.tdata` is treated as incompatible legacy format.
- If `install.php` exists, the controller executes it using `require_once` in the application process. If the active theme is not `default` or `simpleX`, it may recursively copy the package's `theme/default` tree into the active theme unless `$noCopyTemp` is set.
- After processing, it deletes the temporary extraction directory and uploaded package. It also lists manually uploaded `.addonpk` files for a separate install step.
- `Upload/admin/controllers/process-addon.php` repeats the marker check and direct `install.php` execution for manually uploaded packages.
- `Upload/admin/controllers/shop-addons.php` retrieves the remote add-on catalog through `getMyData('http://api.prothemes.biz/tools/shop_addon.php?...')`, an HTTP endpoint.
- The admin view `Upload/admin/theme/default/manage-addons.php` tells administrators to use authorized sources and presents ZIP/ZIPX/ADDONPK upload controls.

Security interpretation: this legacy design is highly privileged executable extension installation with no publisher-signature verification observed in the inspected path. The installer marker is a compatibility marker, not cryptographic authenticity. This is not a pattern AAF should copy.

## AAF AddonsAF implementation changes from the re-audit

- `core/Addons/AddonManager.php`: package paths now reject empty/duplicate separators, dot segments, traversal, case-colliding aliases, and duplicate normalized names. Packages are copied to a private staging workspace, inspected and extracted from the same staged bytes, verified after extraction, and published by same-filesystem rename. Existing add-ons are snapshotted and moved to a hidden atomic backup before replacement; staging is cleaned in a `finally` path.
- `core/Addons/SignatureVerifier.php`: runtime traversal uses `SELF_FIRST` so symlinked directories themselves are seen and rejected; non-regular filesystem entries fail closed.
- `core/Addons/AddonProviderLoader.php` and `public/index.php`: active provider files are verified against the trusted public key and exact signed file set before PHP inclusion.
- `app/Controllers/Admin/AddonsController.php`: activation now routes through `AddonManager::activate()`, which verifies installed integrity before writing the active marker.
- `AddonManager::migrate()` and migration-aware uninstall: installed integrity is re-checked before migration PHP is required, and the manifest must explicitly grant the `migrations` capability.
- `vendor-service/bin/sign-addon.php`: publisher traversal now detects symlinked directories rather than relying on a leaves-only walk.
- `core/Addons/SnapshotRollback.php`: snapshot creation rejects symlink roots/entries and checks copy failures; cleanup unlinks symlinks rather than traversing them.
- `README.md` and `core/Addons/AddonManager.php` identify the reference SEO Tools v4 package as a source-study reference, list inspected source paths, and explicitly state that AAF implementation code is independent and not copied.
- Regression tests now cover installed symlink directories, publisher symlink directories, ambiguous ZIP path aliases, activation integrity, explicit migration capability, snapshot symlink rejection, and atomic staging cleanup.

### Latest validation

- Latest PR #5 head at validation: `ec0d286fceebff3d9fa2b0e850fc34600167326d`.
- GitHub Actions PR run [51735014708](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51735014708) passed: `php tests/run.php` (**48 checks**) and `php tests/phase2.php`; PHP 8.3 setup and Composer install also passed.
- Matching push run [51735008049](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51735008049) also passed.
- Known remaining risks: PHP add-ons still run with buyer application privileges; signatures do not sandbox trusted code. Filesystem TOCTOU remains possible against a same-privilege concurrent writer. Key IDs/rotation/revocation and migration transactionality are not complete. Snapshot rollback restoration is not yet a fully atomic database/filesystem transaction.
- All three dependency PRs were merged into `main` in order: PR #3 merge commit `a8b8682acecd992ca12f1bed7a9fdd55b21ad10d`; PR #4 merge commit `675f449952d1b78afa34abe1860bd88603bcfe40`; PR #5 merge commit `d067b2d7f677d52da605a7482afe09d9178d7ee6`. Each was conflict-free at merge time and its corresponding head CI was green. The final post-merge main CI run [51735278186](https://github.com/AfzalAheer/aaf-seo-platform/actions/runs/51735278186) passed regression and phase-two security checks.


## Final dependency merge record — 2026-12-25

- PR #3 provider lifecycle merged first: `a8b8682acecd992ca12f1bed7a9fdd55b21ad10d`.
- PR #4 signed package enforcement merged second: `675f449952d1b78afa34abe1860bd88603bcfe40`.
- PR #5 publisher signing, installed-file integrity, atomic staging, and study register merged third: `d067b2d7f677d52da605a7482afe09d9178d7ee6`.
- Latest PR #5 head validation: run `51735014708`, 48 regression checks plus phase-two security checks passed.
- Post-merge `main` validation: run `51735278186`, PHP regression suite and phase-two security checks passed.
- Branch-protection configuration was not changed by this work. GitHub rulesets listing returned no rulesets; classic branch-protection read was denied to the connected integration. Do not claim `main` is protected until an administrator verifies/configures it in repository settings.


## AAF atomic snapshot rollback hardening — 2026-12-25

### Reference-study basis
- the reference product source paths already inspected for legacy add-on install/cleanup behavior: `Upload/admin/controllers/manage-addons.php`, `Upload/admin/controllers/process-addon.php`, and `Upload/admin/controllers/shop-addons.php`.
- The legacy workflow extracts add-on archives and may execute package `install.php` with application privileges. Its marker-file check is not cryptographic trust. AAF must not reproduce that execution model.
- the reference SEO Tools v4 package is explicitly named in AAF source comments (`core/Addons/AddonManager.php`, `core/Addons/SnapshotRollback.php`) and README reference section. This is reference attribution only; AAF source and schema remain independently implemented.

### Existing AAF code review
- Inspected `core/Addons/SnapshotRollback.php`, `core/Addons/AddonManager.php`, `app/Controllers/Admin/AddonsController.php`, and the AddonsAF regression fixture in `tests/run.php`.
- Static finding: prior rollback deleted the current add-on directory before copying snapshot contents into place. A copy failure could leave the live installation missing or partially restored.
- Existing AddonsAF installation already stages verified package contents and uses same-filesystem rename publication; rollback did not follow the same safety pattern.

### AAF implementation
- `core/Addons/SnapshotRollback.php`: restore now copies the snapshot into a private sibling staging directory first; only after a complete copy does it rename the current installation to a hidden backup and atomically rename the staged tree into place. If publication fails, it attempts to restore the previous tree. Failed cleanup leaves a hidden recovery copy and logs the condition instead of deleting the only recoverable data.
- `tests/run.php`: added a regression case with a symlink-containing invalid snapshot. It asserts that rollback rejects the snapshot while preserving the currently installed add-on, and that the failed operation cleans its temporary staging directory.
- Commit(s): atomic rollback implementation and regression test are recorded in the associated feature branch / PR.

### Evidence status and remaining risks
- Source review: static.
- Regression coverage: added; GitHub Actions result for this feature branch is pending at the time of this register update.
- Same-filesystem directory renames provide atomic publication of the directory entry, not a transaction across filesystem and database state. Power loss, filesystem errors, and a privileged concurrent writer still require operational recovery procedures.
- Next review: make migration execution transactional where the database supports it, add migration provenance, and review key rotation/revocation. Do not mark these as completed until implemented and tested.


## the reference product admin security study → AAF granular RBAC implementation — 2026-12-25

### the reference product reference observations
- Revisited the existing source-study findings for the reference SEO Tools v4 package: admin entry points `Upload/admin/index.php` and `Upload/admin/app.php`, login controller `Upload/admin/controllers/login.php`, and controller/view inventory.
- Observed the reference product admin access was primarily gated by session keys `AdminToken` and `AdminID`; the inspected paths did not establish a granular role/permission policy. Individual controller actions still require further review.
- the reference product's legacy password hashing, Remember Me cookie behavior, session rotation gap, and plaintext password-reset email were previously recorded. These are anti-patterns; AAF must retain modern password hashing, session regeneration, expiring reset tokens, and explicit authorization.
- the reference SEO Tools v4 package remains named in AAF reference comments and docs. Its source code/schema are not copied.

### Existing AAF code review
- Inspected `public/index.php`, `routes/admin.php`, `core/Security/RbacManager.php`, `core/Security/SecurityManager.php`, `core/Security/CsrfMiddleware.php`, `app/Controllers/Admin/RolesController.php`, `resources/views/admin/roles.php`, `database/migrations/001_create_rbac_and_users.php`, and `database/seeds/InitialSeeder.php`.
- Static gap: the global admin middleware only checked `admin.*`; the role editor displayed permission checkboxes but `RolesController::save()` did not persist them. Role edit did not restore checked permission assignments, and role deletion could remove a role still assigned to users or the Super Admin role.
- Route inventory: all 66 route declarations in `routes/admin.php` were compared against the new permission map; no route path was missing from the map. The map also covers three admin-only non-`/admin` POST endpoints (`/blog/save`, `/robots.txt`, `/ads.txt`).

### AAF implementation
- `core/Security/AdminPermissionMap.php`: maps every administrative method/path to an explicit permission; unmapped admin routes fail closed.
- `core/Security/RbacManager.php`: supports exact permissions, domain wildcards such as `tools.*`, and the global `admin.*` grant.
- `public/index.php`: checks the mapped permission rather than requiring only `admin.*`; non-admin routes remain outside the admin authorization middleware except the explicitly mapped admin-only POST endpoints.
- `database/migrations/011_seed_granular_admin_permissions.php` and `database/seeds/InitialSeeder.php`: add the permission catalogue for existing and fresh installations.
- `app/Controllers/Admin/RolesController.php`: persists permission assignments transactionally, validates permission IDs, reserves `admin.*` for the built-in Super Admin role, preserves that role's wildcard, and blocks deletion of Super Admin or roles still assigned to users.
- `resources/views/admin/roles.php`: edit forms now show the saved permission selections.
- `tests/run.php`: covers exact grants, domain wildcard grants, Super Admin wildcard, denied unrelated permissions, and route mapping.

### Evidence status and remaining risks
- Source review: static; the the reference product admin controller/action audit is not complete.
- Implementation committed to the granular RBAC feature branch; GitHub Actions validation is pending until the branch/PR head completes.
- Next review: inspect each admin controller for direct invocation paths, role assignment self-escalation, break-glass recovery, and safe handling of permission catalogue changes. UI hiding is not authorization; the middleware remains the enforcement boundary.


### Additional privilege-escalation review
- The first implementation pass exposed a second-order risk: a delegated `roles.manage` user could otherwise edit their own role and grant permissions they did not previously hold.
- `RolesController::save()` now limits delegated role managers to granting permissions already held by their own active role. Only a Super Admin with `admin.*` can grant broader non-global permissions; the global wildcard itself remains reserved to the built-in Super Admin role.
- `UsersController` now blocks non-Super Admins from assigning the Super Admin role and blocks an administrator from changing their own role through user management.
- Route-map regression coverage now checks every route declaration in `routes/admin.php` against `AdminPermissionMap`; adding an unmapped route causes the suite to fail.


## the reference product upgrade workflow study → AAF UpdateManager rollback hardening — 2026-12-25

### the reference product reference observations
- Existing the reference product source audit records the upgrade path as manual file overwrite plus SQL upgrade steps; no complete one-click updater with verified automatic rollback was confirmed in the inspected package.
- the reference product's installer/upgrade process is retained as a workflow reference only. AAF's update packaging, verification, snapshot, and rollback code is independently implemented.

### Existing AAF code review
- Inspected `app/Services/UpdateManager.php`, `routes/admin.php`, and `core/Database/Migrator.php`.
- Static finding: the previous `UpdateManager::rollback()` deleted current `.env`, `addons`, `themes`, and `storage` directories before copying snapshot contents. Copy failures could leave the installation incomplete.
- Static finding: snapshot copy did not consistently reject symlinks or check copy/mkdir failures.
- Structural issue: update snapshots are stored under `storage/updates/snapshots`, while `storage` itself is part of the rollback set. Snapshot history therefore needs to be excluded from the snapshot's storage copy and explicitly preserved during restoration.

### AAF implementation
- `app/Services/UpdateManager.php`: snapshots are built in a private staging directory and atomically published only after every preserved entry and the manifest are complete.
- Snapshot copying now rejects symlinks/special files, checks filesystem operations, records entry types, and excludes the nested snapshot-history directory from the captured `storage` tree.
- Rollback stages every preserved entry before touching live paths, overlays the current snapshot history into staged storage, moves existing live entries into a hidden backup, then publishes staged entries. Failed publication attempts to restore the prior tree; if restoration/cleanup fails, the hidden recovery copy is retained and logged.
- `tests/run.php`: covers restoration of `.env`, add-ons, themes and storage; preservation of snapshot history; rejection of a symlink-containing snapshot without changing live data; and cleanup of empty staging/backup directories.

### Evidence status and remaining risks
- Source and implementation review: static.
- GitHub Actions validation for this feature branch is pending at the time of this register update.
- Directory renames are atomic individually on the same filesystem, but the four preserved entries are not a single filesystem transaction. A power failure or privileged concurrent writer can still interrupt the multi-entry swap.
- `core/Database/Migrator.php` still lacks migration checksums/provenance and concurrency locking. Database DDL transaction guarantees vary by engine; a future migration-hardening task must not claim universal DDL rollback.


## the reference product SQL upgrade study → AAF migration integrity and execution locking — 2026-12-25

### the reference product reference observations
- the reference product upgrade history remains a manual file-overwrite plus SQL upgrade workflow in the inspected package; AAF is building its own migration runner rather than adopting the legacy upgrade scripts.
- The reference audit records the reference product schema/upgrade limitations and security gaps; its SQL and PHP migration implementation are not copied.

### Existing AAF code review
- Inspected `core/Database/Migrator.php`, all `database/migrations/*.php` filenames, `install/index.php`, and the installer call site that runs migrations before the initial seed.
- Static gaps: applied migrations were tracked only by ID; edited migration files were not detected; simultaneous installers could race; symlinked migration files were not rejected; a MySQL DDL failure could leave partial schema changes and then be blindly retried.

### AAF implementation
- `core/Database/Migrator.php`: adds SHA-256 checksums to migration records and rejects changes to already-applied migration files.
- Existing installations with legacy rows and no checksum receive a one-time first-observed checksum baseline. This is not historical proof of the source that originally ran; it protects against later unnoticed edits.
- MySQL runs use a database-scoped advisory lock (`GET_LOCK`) so different release directories for the same database serialize. SQLite uses a database-path-specific filesystem lock plus a PDO transaction; other drivers use a filesystem lock.
- Symlinked/out-of-directory migration files are rejected. Applied migration source files must remain present.
- A MySQL migration failure is recorded in `migration_failures` because DDL may auto-commit; later runs stop until an operator repairs the database and clears the failure record. SQLite migrations run inside a transaction and roll back on failure.
- `tests/run.php`: adds coverage for checksum recording, unchanged migration skips, changed-file rejection, legacy checksum baselining, SQLite failure rollback, and symlinked migration rejection.

### Evidence status and remaining risks
- Source review: static; migration files are trusted application code and still execute with database privileges.
- GitHub Actions validation for this feature branch is pending.
- MySQL DDL is not universally transactional. The failure ledger is a stop-and-repair safeguard, not an automatic schema rollback system.
- Legacy checksum baselining cannot prove the old migration contents. Future releases should preserve every applied migration file immutably and use forward corrective migrations rather than editing history.


## AddonsAF publisher key rotation and revocation — 2026-12-25

### the reference product reference observations
- The inspected the reference product add-on ZIP/ZIPX/ADDONPK workflow used archive extraction and application-privileged `install.php` execution; no cryptographic publisher signature verification was observed in the reviewed buyer-side flow.
- AAF's Ed25519 manifest verification, exact file hashes, and runtime installed-file verification are independent security controls, not copied from the reference product.

### Existing AAF code review
- Inspected `core/Addons/SignatureVerifier.php`, `core/Addons/AddonManager.php`, `core/Addons/AddonProviderLoader.php`, `app/Controllers/Admin/AddonsController.php`, `public/index.php`, and `vendor-service/bin/sign-addon.php`.
- Static gap: buyer verification accepted one configured public key only. There was no key ID in the signed manifest, no overlap period for key rotation, and no key revocation mechanism. Replacing the single configured key would immediately invalidate all packages signed by the previous key.

### AAF implementation
- `core/Addons/TrustedKeyring.php`: loads a JSON key-ID-to-public-key map from `AAF_ADDON_TRUSTED_KEYS`, preserves the old `AAF_ADDON_PUBLIC_KEY` setting as the `legacy` key, and reads comma-separated revoked IDs from `AAF_ADDON_REVOKED_KEY_IDS`. Invalid key material, malformed JSON, invalid IDs, and conflicting legacy configuration fail closed.
- `core/Addons/SignatureVerifier.php`: resolves the manifest's `signature_key_id`, rejects unknown/revoked keys, and verifies the key ID as part of the canonical signed payload. Legacy manifests without an ID resolve only to `legacy`.
- `core/Addons/AddonManager.php`, `core/Addons/AddonProviderLoader.php`, `public/index.php`, and `app/Controllers/Admin/AddonsController.php`: use the runtime keyring for archive inspection, installation integrity, and provider-load revalidation.
- `vendor-service/bin/sign-addon.php`: embeds `AAF_ADDON_KEY_ID` in new signed manifests (defaults to `legacy` for backward compatibility).
- `vendor-service/ADDON-PUBLISHING.md` and README document overlapping-key rotation, revocation, and legacy retirement.
- `tests/run.php`: covers overlapping old/new keys, revoked key rejection, unknown/tampered key IDs, legacy compatibility, environment loading, provider-load revocation, and publisher CLI signing with an explicit key ID.

### Evidence status and remaining risks
- Implementation committed to the keyring feature branch; GitHub Actions validation is pending.
- Revocation is configuration-driven. Buyer installations must receive updated runtime environment configuration before revocation takes effect.
- Revoking a key intentionally prevents existing add-ons signed by that key from loading; trusted packages must be re-signed and reinstalled under a new key.
- The signer remains a CLI utility without a controlled approval/signing pipeline or transparency log. Signatures do not sandbox PHP code.

## Merged implementation ledger — 2026-12-25
- PR #6 atomic AddonsAF snapshot rollback merged: `eee8f0d52425d62fd0857904e7b5321b27355ce4`.
- PR #7 granular admin RBAC merged: `731f8c4243f424677d32b77100adcaf27215abcc`.
- PR #8 staged UpdateManager rollback merged: `9f36e638ddcd36376ec45f685995a645d2818956`.
- PR #9 migration checksums/locking/failure records merged: `cdd60dacedce4343cc0001be484e2f585a7245cb`.
- Latest evidence for PR #9: 65 PHP regression checks and phase-two security checks passed on push run `51738056880`, PR run `51738065440`, and post-merge run `51738166048`.


## the reference product authentication/session study → AAF auth lifecycle hardening — 2026-12-25

### the reference product reference observations
- The original the reference product audit identified legacy password hashing, a Remember Me cookie containing the raw password, password-reset delivery of plaintext passwords, and inspected login paths without session-ID regeneration.
- the reference product's buyer login/admin/user/session workflows were studied as behavioral references. AAF's authentication, tokens, session records, and account lifecycle remain independently implemented.

### Existing AAF code review
- Inspected `core/Security/AuthManager.php`, `SessionManager.php`, `RateLimiter.php`, `SecurityManager.php`, `TwoFactorManager.php`, `app/Controllers/Auth/UserAccountController.php`, `routes/web.php`, and the login/register/dashboard templates.
- Found the login/register forms posted to `/auth/login` and `/auth/register`, but the POST routes and controller handlers were absent. The account controller existed but its routes were not wired.
- `SessionManager::track()` used an upsert that set `revoked_at = NULL`, allowing a previously revoked session hash to be reactivated if reused.
- Rate-limit files used an unlocked read/modify/write cycle, so concurrent requests could overwrite counters.
- TOTP secrets were stored as plaintext. Two-factor setup did not require current-password reauthentication.
- Successful login did not upgrade legacy password hashes. Password reset revoked browser sessions but did not revoke API tokens.

### AAF implementation
- Added `AuthController` and POST routes for login, registration, and logout; wired account profile, session, and 2FA endpoints.
- Login now applies per-IP and per-account rate limits, checks account status, supports TOTP and one-time recovery codes, rotates the PHP session ID, tracks the new session hash, and writes login audit records.
- Registration creates pending accounts and sends a one-use, hashed, 24-hour email verification token. `GET /email/verify` activates the account and consumes the token.
- Successful password authentication upgrades old hashes to the current Argon2id policy (bcrypt fallback where Argon2id is unavailable).
- Logout revokes the current session. Session tracking now uses an insert-only record and never clears an existing revocation marker.
- `RateLimiter` uses file locks for atomic counter updates and fails closed on corrupt records. Login, registration, password-reset requests, and 2FA attempts have rate limits.
- TOTP secrets are encrypted with libsodium secretbox using `AAF_2FA_ENCRYPTION_KEY`; legacy plaintext secrets remain readable for migration compatibility. 2FA setup requires current-password reauthentication and has a short-lived pending setup state.
- Password reset now revokes API tokens as well as browser sessions and requires an HTTPS `APP_URL` when `APP_ENV=production`.
- Session cookies enforce strict mode, cookie-only transport, HttpOnly, SameSite=Lax, HTTPS Secure when applicable, and a private session storage directory.
- `tests/run.php` adds coverage for rate limiting, TOTP encryption/decryption, password-hash upgrades, session revocation non-reactivation, login/logout session lifecycle, email verification token consumption, and route wiring.

### Evidence status and remaining risks
- Implementation committed to the auth/session feature branch; current-head GitHub Actions validation is pending.
- SMTP settings must be configured for registration. New accounts remain pending until email verification succeeds.
- There is no email-verification resend UI yet; add that before production rollout.
- TOTP secrets created before this change remain plaintext until users re-enroll; the login path supports them for compatibility.
- 2FA disable/recovery-code regeneration UX, login anomaly notifications, and an external durable rate-limit store for multi-node deployments remain follow-up work.
- File locks coordinate processes on one host; multi-node deployments should use a shared atomic rate-limit backend.


## Authentication CSRF follow-up and verification resend — 2026-12-25

### Review finding
- AAF already applied global `CsrfMiddleware` in `public/index.php` before router dispatch, checking `X-CSRF-Token` or form `_csrf` on POST/PUT/PATCH/DELETE requests.
- Login, registration, and verification-resend forms render the session token. Logout is also covered by the global middleware.
- Defence-in-depth gap: calling `AuthController` actions directly (or reusing them outside the current HTTP pipeline) bypasses middleware. Controller methods did not independently validate the token.

### Implementation
- Added a controller-level CSRF guard to login, registration, verification resend, and logout. It accepts the header or form token only when it matches the active session token using `hash_equals`.
- Retained the global middleware as the first request-level enforcement layer; controller validation is an additional boundary, not a replacement.
- Added regression checks for valid, missing, and forged tokens, and updated login/logout integration requests to carry the session token.
- Added rate-limited verification resend with generic response text to reduce account enumeration; the resend route and login-page form are wired.

### Validation
- New branch: `feature/auth-recovery-and-2fa-management`; current-head CI must pass before merge.
- No the reference product source code is copied. the reference SEO Tools v4 package remains the named behavioral reference for authentication and account lifecycle study.


## Email verification link-prefetch hardening — 2026-12-25

- Review identified that the verification email linked directly to a state-changing GET endpoint. Link-preview bots, mail-security scanners, and browser prefetchers can follow GET links automatically and consume one-time tokens before the account owner opens the email.
- Changed GET `/email/verify?token=...` into a confirmation page only. It validates token shape, escapes the token, emits no-store/no-referrer headers, and does not activate the account.
- Added POST `/email/verify` for the actual one-time token consumption. The controller now independently validates the session CSRF token in addition to global middleware.
- Updated regression tests for the POST flow and route/form wiring.
- This is an independent AAF implementation. the reference SEO Tools v4 package remains the named behavioral study reference; no the reference product source is copied.


## the reference product admin dashboard deep study → AAF Buyer Dashboard expansion — 2026-12-25

### Original the reference product source files directly inspected
- `Upload/admin/controllers/dashboard.php`: dashboard data assembly, metrics, GeoIP lookup, admin history, user history, tool-access history, database/disk values, and vendor update/news request.
- `Upload/admin/theme/default/dashboard.php`: rendered dashboard cards, chart container, recent-access table, admin-login table, server-information panel, latest-users table, and script-update/news panel.
- `Upload/admin/controllers/links.php`: complete admin navigation tree and submenu labels.
- `Upload/admin/app.php` and `Upload/admin/index.php`: admin request lifecycle, session gate, controller dispatch, and layout rendering.
- `Upload/core/helpers/rainbow_track_helper.php`: `getOnlineUsers()`, `getTodayViews()`, and `getTrackViews()` data calculations.
- Admin dashboard assets: `Upload/admin/theme/default/dist/js/pages/dashboard.js` and `dashboard2.js`.

### the reference product dashboard feature map (source-observed)
1. Four KPI cards: Users Online, Today Pageviews, Today New Users, and Today Unique Visitors.
2. Seven-day Pageviews History area chart with unique visitors and pageviews as separate series.
3. Recent Access History table: tool name, username, user location, and date; controller reads the latest seven `recent_history` rows.
4. Admin Login History table: date, IP, country, and browser; controller reads the latest nine `admin_history` rows and performs GeoIP/browser parsing.
5. Server Information: server IP, total/free disk space, script directory size, memory use, CPU load, PHP version, MySQL version, and database size.
6. Latest New Users table: latest seven user records with registration date and GeoIP country.
7. Script Update panel: installed/latest version, external update link, and latest news. Controller requests `http://api.prothemes.biz/tools/latest_news.php` with domain and purchase code; missing purchase-code state terminates the dashboard request.
8. The dashboard layout uses two main columns: chart/history on the left and server/latest-users/update information on the right. Dashboard widgets expose collapse/remove controls.

### the reference product metric calculation and reliability observations
- `rainbow_track` stores per-day activity in serialized hourly fields (`h0`, `h2`, ... `h22`); helpers deserialize these fields and count page hits, IP buckets, and sessions.
- The “online” calculation defaults to a 30-minute activity window, not a five-minute window. It walks serialized session data in PHP rather than using a normalized event table.
- “Unique” counts are derived from IP buckets in the hourly data structure. This is not equivalent to a privacy-preserving unique person count.
- The controller relies on GeoIP database files, user-agent parsing, host filesystem/server functions, MySQL-specific metadata, and a vendor HTTP request. These dependencies can fail or be unavailable on shared hosting.
- Admin IP/browser history and visitor location are personal data. Raw server IP, CPU/memory telemetry, and vendor news are not required for the AAF buyer's daily operational overview.
- The update/news response is decoded and inserted into dashboard output; the inspected rendering path does not consistently escape every remote news field. AAF must not repeat this trust boundary.
- The navigation tree in `links.php` includes Dashboard; Manage Site (basic settings, maintenance, CAPTCHA, IP bans, DDoS, adblock); Analytics (overview, overall report, visitors log, recent history, online users); SEO Tools; ads; email; administrators; users; pages; interface/languages/themes; sitemap; miscellaneous; add-ons; cron; error log; PHP information; file manager; database editor; database backup; license change; homepage categories; and Google Custom Search API. the reference product's sidebar is a module navigation system; these modules are not all widgets on the dashboard page.

### Existing AAF dashboard before this expansion
- Inspected `app/Controllers/Admin/AdminController.php`, `resources/views/admin/dashboard.php`, `app/Services/AnalyticsService.php`, `app/Services/DatabaseAnalyticsService.php`, `resources/views/admin/layout.php`, `routes/admin.php`, `core/Security/AdminPermissionMap.php`, and the users/analytics migrations.
- Existing dashboard already showed online visitors, today's pageviews, today's unique visitors, registered users, top pages, countries, device categories, top tools, referrer hostnames, recent visitor events, recent audit actions, update notices, and quick links.
- Existing analytics store no raw visitor IP, complete user-agent, query string, or browser fingerprint. Country attribution is accepted only from an explicitly trusted Cloudflare ingress header.
- AAF's dashboard route is protected by `dashboard.view`; detailed modules have their own route permissions. Dashboard additions must not expose account email addresses, raw login IPs, server secrets, or filesystem paths to users who only have dashboard access.

### AAF Buyer Dashboard — PR #14 (merged)
- `AnalyticsService` and `DatabaseAnalyticsService` expose seven complete UTC-day buckets with pageview and distinct rotating-HMAC visitor counts, including zero-traffic days.
- `AdminController` assembles today's new-user count, active-user count, active-tool count, category/post/audit totals, latest seven account registrations (name/status/date only), and a safe runtime snapshot (PHP version, database driver/version, required extension availability).
- `resources/views/admin/dashboard.php` renders the four KPI cards, seven-day traffic chart, top pages/tools, countries, device categories, referrer hostnames, recent visitor activity, latest registrations, recent admin activity, platform inventory, runtime checks, management shortcuts, and update notice panel. KPI values refresh every 30 seconds.
- The dashboard deliberately does not reproduce the reference product's raw IP/browser display, raw server address, CPU/memory probes, or vendor HTTP news feed. Detailed host diagnostics remain behind the dedicated Diagnostics permission/module.
- Database trend aggregation uses SQL grouping and distinct visitor hashes rather than loading all analytics events into application memory.
- `tests/run.php` covers seven-day trend completeness, zero-traffic days, UTC date alignment, and unique-visitor aggregation for database and file analytics backends.

### Evidence and release status
- the reference product dashboard source study: direct static inspection completed for the listed dashboard controller, view, navigation, request lifecycle, and tracking helper. This is not a full audit of every analytics report or every admin controller action.
- AAF PR #14, [Build complete AAF buyer dashboard from the reference product feature study](https://github.com/AfzalAheer/aaf-seo-platform/pull/14), was merged into `main`. Merge commit: `2ee7948afea10ed69656a8f96c3f46ace94a9e6d`.
- Exact-head PR validation and post-merge GitHub Actions run `51746965678` passed; the regression suite reported 84 passing checks and phase-two security checks passed.
- Remaining production QA: exercise the admin route with a migrated live MySQL database; verify empty/large datasets; check date-boundary behavior under non-UTC PHP timezone; verify responsive layout and chart labels in mobile browsers; and test least-privilege dashboard-only accounts. CI is not a substitute for these live checks.
- No the reference product source code or database schema has been copied. the reference SEO Tools v4 package remains the named behavioral reference; AAF's implementation and analytics schema are independently written.


## the reference product user, tool, theme, analytics, and backup modules — next source-led study (2026-12-25)

### the reference product source observations

- `Upload/admin/controllers/manage-users.php`: user administration supports delete, ban/unban, CSV email export, and a profile view. Status values observed are pending/unverified (0), active (1), and banned (2). Profile view reads account fields and performs GeoIP lookup using the stored IP.
- `Upload/admin/controllers/add-user.php`: admin-created users are immediately marked verified/active, assigned a direct-registration platform marker, and stored with a generated password hash. The inspected controller checks email and username collisions before insert.
- `Upload/admin/controllers/user-settings.php`: registration enablement, OAuth enablement, quick-login, visitor limit, and OAuth credentials are stored in the single `user_settings` row. OAuth redirect URLs are assembled from the site base URL.
- `Upload/admin/controllers/manage-tools.php`: tool visibility is toggled by GET parameters (`enable`/`disable`) and an ID; the controller reads the entire `seo_tools` table. This legacy state-changing GET pattern is not suitable for AAF.
- The previously inspected `edit-tools.php` exposes tool name, URL, order, visibility, login-required, meta title/description/tags, CAPTCHA, and About content.
- `Upload/admin/controllers/analytics-overview.php`: daily analytics aggregates country, browser, platform, referrer, and page-view counts by walking tracking records, resolving IPs through GeoIP databases, parsing user agents, and generating HTML tables. This is a legacy report, not a privacy-preserving analytics architecture.
- `Upload/admin/controllers/database-backup.php`: supports backup settings, immediate backup, download, and cron options. The inspected controller constructs file paths from route arguments and reads backup files directly; backup path confinement and authorization must be checked across the complete request lifecycle before any safe-equivalence claim.
- `Upload/admin/controllers/manage-themes.php`: theme cloning recursively copies files, rewrites theme metadata, and adds a per-theme BLOB column to `themes_data`. The helper recursively copies filesystem entries; cloning is not shown as an atomic staged operation.

### AAF corresponding implementation inspected

- `app/Controllers/Admin/UsersController.php`: lists users with roles, offers create/update/status actions, uses prepared statements, Argon2id password hashing, CSRF checks, audit events, and role-assignment checks. User status is represented as active/suspended rather than the reference product's numeric verification states. The current index loads all users before rendering; query, role, status, and page values are read, but this controller's query does not yet apply filtering/pagination. The create handler also contains a duplicate role-permission check. These are code-review findings requiring correction, not test-confirmed vulnerabilities.
- `core/Security/AdminPermissionMap.php` and `routes/admin.php`: users, tools, roles, themes, and backups have explicit route-to-permission mappings and dedicated handlers. The permission map is an independent AAF control model; verify the middleware enforcement path and every state-changing route in the next authorization review.
- `app/Controllers/Admin/ToolsController.php`: currently lists tools and supports enable/disable, maintenance mode, and metadata fields (title, description, canonical URL). the reference product's order, login-required, CAPTCHA, and About-content controls are not all represented in this controller yet.
- `app/Controllers/Admin/ThemeController.php`: supports theme listing, activation, sanitized customization settings, and ZIP upload through `ThemeManager`. Theme upload/activation and ZIP extraction need full safety/atomicity review before production sign-off; do not equate this with the reference product's recursive theme cloning.
- `app/Controllers/Admin/BackupController.php`: supports SQL backup creation, listing, download, and restore with a 20 MiB upload ceiling. Restore wraps execution in a PDO transaction, but MySQL DDL may auto-commit, so that transaction is not a guaranteed whole-database rollback. Backup download route authorization, SQL dump completeness, large-database behavior, and restore interruption recovery need dedicated tests.

### Findings and next gates

1. AAF already has more explicit administrative separation than the inspected the reference product flows, but code-level controls must be verified at the router/middleware boundary, not inferred from controller methods or the permission map alone.
2. User listing needs server-side pagination and functional search/role/status filters; add-user and edit flows need uniqueness and self/last-super-admin protection review. Audit all transitions, especially suspension and role changes.
3. Tool administration needs a deliberate feature-gap decision for ordering, login-required, CAPTCHA, and About content; add controls only with explicit validation and permission checks.
4. Theme ZIP validation/extraction should be reviewed for traversal, symlink entries, duplicate normalized paths, archive limits, partial extraction, and rollback.
5. Backup/restore needs database-engine-aware semantics, strict backup-file ownership/path confinement, bounded streaming, integrity checks, and documented recovery behavior.
6. Analytics reports should preserve AAF's minimization policy: no raw IP/browser exposure, and no untrusted remote values or URLs inserted into HTML.

Evidence is static source inspection only at this stage. No live MySQL restore, browser test, or dedicated adversarial test has been performed for these modules. No the reference product source code or schema has been copied.


## AAF User Management hardening — PR #15 (merged 2026-12-25)

- AAF PR #15, [Harden AAF user management and complete filtering](https://github.com/AfzalAheer/aaf-seo-platform/pull/15), was merged into `main` with squash commit `09a2f113224c3604a008a4d1cbc66440f356b7d4`.
- The user directory now performs database-side name/email search, role and status filtering, a bounded 25-row page size, a separate count query, and filter-preserving previous/next navigation.
- The user-management view no longer contains nested forms. Edit and status-change operations are separate POST forms with CSRF tokens.
- Create/update validate name, email, password length, duplicate email, and role assignment. Non-Super Admin actors cannot assign a role containing permissions they do not hold; only an active Super Admin may assign the Super Admin role.
- A user cannot suspend their own account. The last active Super Admin cannot be demoted or suspended.
- Regression coverage added for database-side filtering/pagination, duplicate-email and role-assignment guards, self-suspension/last-Super-Admin protections, and valid form structure.
- Exact PR-head CI run `51748444021` passed the PHP regression suite and phase-two security checks. Post-merge main push run `51748518294` also passed both checks.
- Remaining QA: verify filter/pagination behavior on live MySQL with large datasets and different collations; exercise all create/edit/suspend flows in desktop/mobile browsers; test concurrent Super Admin demotion/suspension requests (the current guard is application-level and must not be treated as a proven concurrency lock).
