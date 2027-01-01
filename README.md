# Afzal Aheer Framework (AAF) — SEO Tools Platform

AAF is a PHP 8.2+ SEO tools platform built on a reusable framework, with 32 built-in tools, an administrative control center, a theme engine, AddonsAF extensions, content/SEO modules, privacy-conscious analytics, and a separate vendor licensing service.

## Runtime requirements

- PHP 8.2 or newer.
- MySQL 8.0+ or MariaDB 10.6+ with PDO MySQL.
- PHP extensions: PDO, pdo_mysql, mbstring, OpenSSL, JSON, Sodium, ZIP (for add-on/update archives), GD (for image tools).
- HTTPS in production.
- Writable `storage/`, `addons/`, and `themes/` directories during installation/management.

Redis/APCu and a Node.js build step are not required.

## Repository structure

- `core/`: reusable AAF framework components.
- `app/`: SEO Tools application, controllers, services, and built-in tools.
- `addons/`: AddonsAF extensions.
- `themes/`: presentation-only themes.
- `database/migrations/`: sequential database migrations.
- `install/`: self-locking web installer.
- `vendor-service/`: separately deployed vendor licensing API and Main Admin.
- `scripts/`: CLI maintenance and scheduled tasks.

## Build and install

1. Deploy the buyer application with the web document root pointed at `public/`.
2. Configure the buyer build with the vendor HTTPS verification URL and matching Ed25519 public key (`AAF_LICENSE_API_URL`, `AAF_LICENSE_PUBLIC_KEY`). Do not put the Envato personal token or signing private key in the buyer package.
3. Configure PHP hosting with the required extensions and create a dedicated MySQL database/user.
4. Open `/install`, enter the original CodeCanyon purchase code, verify it, then complete database and administrator setup.
5. Confirm `storage/install.lock` exists and remove write access to the installer if the hosting setup permits.
6. Set up the three daily cron jobs documented below.

The installer intentionally refuses to continue when production vendor verification is not configured. Do not distribute a production package with empty licensing settings.

## Buyer administration

The buyer admin includes dashboard analytics, users, roles, tools, categories, themes, AddonsAF, ads, SEO/redirects, blog CMS, settings, SMTP, cache, logs, audit trail, backups, diagnostics, and License & Updates.

Administrative routes are protected by an explicit least-privilege permission map. Roles can receive exact permissions or domain-level grants; the global `admin.*` grant is reserved for the built-in Super Admin role. Unmapped administrative routes fail closed.

Analytics stores page paths without query strings, daily HMAC visitor IDs, device category, optional trusted Cloudflare country, referrer hostname and parsed browser/platform names. Visitor IP addresses are encrypted at rest and shown only to roles granted `analytics.identifiers.view`; complete user-agent strings and browser fingerprints are not retained. Online visitors are updated by same-origin storefront heartbeats every 30 seconds and expire after the configured live window; this is an application-level active-session count, not a socket-level connection count. Pageviews are counted on public page requests; reaching the bottom of a page is an engagement/completed-read metric, not another pageview.

For country and client-IP attribution behind Cloudflare, set `TRUST_CLOUDFLARE_COUNTRY=true` only if requests cannot bypass Cloudflare and the origin trusts Cloudflare's country and connecting-IP headers. Direct-origin deployments use `REMOTE_ADDR` for IP and require a trusted geo-IP source for country attribution.

## Scheduled tasks

Run these using the same PHP CLI runtime as the website:

- Daily: `php /absolute/path/to/aaf/scripts/refresh-license.php`
- Daily: `php /absolute/path/to/aaf/scripts/check-updates.php`
- Daily: `php /absolute/path/to/aaf/scripts/prune-analytics.php`

License entitlements are signed and locally verifiable for up to 30 days. Revocation takes effect on the next successful heartbeat; if the cron job is not run, the cached entitlement can remain valid until its expiry.

## Vendor service

Deploy `vendor-service/` separately on an HTTPS host with its own database. Import `vendor-service/schema.sql`, configure its secret environment variables, and use the separate `/admin` control center to review activations, revoke/transfer licenses, and publish signed release manifests.

Before production, configure the real Envato CodeCanyon item ID, private Envato personal token, vendor database credentials, Ed25519 signing secret, vendor admin token/password hash, and buyer public key. See `vendor-service/README.md`.

## Reference product study and independent implementation

The purchased CodeCanyon SEO Tools v4 package is maintained outside this repository as a functional study reference for workflows such as tool administration, add-on packaging, themes, installation, and upgrades. AAF is a separately written framework: no application source files or database schema from that package are copied into this repository. Internal notes distinguish observed legacy behavior from AAF design decisions. See `docs/reference-audit-and-aaf-study-register.md`.

## AddonsAF package trust

Add-on ZIP files are accepted only when their `addon.json` contains a publisher
Ed25519 signature and a complete `files` map of SHA-256 hashes for every
non-manifest archive file. The signature covers the canonical JSON manifest
with the `signature` field omitted, including the `signature_key_id`; the
signed file map binds the signature to the archive contents. Unsigned packages,
unknown or revoked signing keys, missing files, extra files, and changed file
contents are rejected before extraction and before provider loading.

Configure `AAF_ADDON_TRUSTED_KEYS` as a JSON object mapping stable key IDs to
base64-encoded 32-byte Ed25519 public keys. Use `AAF_ADDON_REVOKED_KEY_IDS` as
a comma-separated list of revoked IDs. The legacy `AAF_ADDON_PUBLIC_KEY`
setting remains supported as the `legacy` key for existing manifests without
a key ID. The corresponding private signing keys must remain outside buyer
installations. If the keyring is missing or malformed, verification fails
closed. Do not use a private key as a buyer setting.

Publisher signing, overlapping key rotation, and revocation are documented in
`vendor-service/ADDON-PUBLISHING.md`; the publisher-only CLI is
`vendor-service/bin/sign-addon.php`. Keep signing secrets in a publisher
secret manager and never include them in buyer packages.

Add-on PHP providers and PHP migrations execute with the permissions of the
buyer application. A valid signature proves publisher integrity, not that the
code is harmless; install only packages from a publisher you trust. The
publisher-side package signing and key-rotation/revocation workflow must be
configured before distributing production add-ons.

## Updates

The buyer verifies signed release metadata and package SHA-256, checks compatibility, and stages a ZIP only after rejecting unsafe paths, symlinks, and oversized archives. The update manager can create snapshots and restore the preserved application entries through staged rollback while retaining snapshot history. Applying a package to the live tree is intentionally not enabled yet. A complete one-click updater still requires atomic deployment or a tested shared-hosting fallback, database backup/migration strategy, post-update health checks, and an end-to-end rollback test.

## Development and tests

For local testing with PHP's built-in server, use the development router so existing
CSS, JavaScript, image, and font files are served directly while application URLs
continue through `public/index.php`:

```sh
APP_ENV=local AAF_LOCAL_INSTALL_MODE=true php -S 127.0.0.1:8081 -t public scripts/dev-router.php
```

This helper is only for local development. Production deployments should point the
web-server document root at `public/` and use the appropriate Apache/Nginx front-controller
configuration.


```sh
composer dump-autoload
php tests/run.php
php tests/phase2.php
```

Run the full test suite and live database/browser checks before deployment. Automated syntax/regression tests do not replace a shared-hosting compatibility test, subdirectory routing test, or Lighthouse/WCAG audit.

The migration runner records SHA-256 checksums, serializes migration execution, and rejects edited applied migrations. Existing migration rows without checksums are baselined on first run; that baseline cannot prove historical source contents. If a MySQL migration fails, inspect `migration_failures`, repair any partially applied DDL, and clear the failure record only after manual verification. MySQL DDL is not universally transactional.

## Release status

The buyer dashboard, database analytics, installer purchase gate, signed entitlement client, vendor service foundation, signed release verification/staging, provider lifecycle, event dispatcher, AddonsAF provider discovery, publisher key rotation/revocation, granular admin RBAC, staged update rollback, and migration integrity checks are implemented on main and remain under active development. This is not yet a production-ready release: live shared-hosting deployment, vendor service configuration, migration recovery drills, and full update-package deployment tests remain outstanding. This repository alone does not provide the actual Envato credentials or item ID.


## Authentication and account security

The account lifecycle uses server-side login, registration, logout, and email-verification routes. New registrations remain pending until their one-use email-verification link is confirmed, so configure SMTP settings before enabling public registration. Set `APP_URL` to the canonical HTTPS origin and `APP_ENV=production` in production.

Login rotates the PHP session ID, records a hash of the new ID, applies per-IP/per-account rate limits, and upgrades legacy password hashes after successful authentication. Logout and account session revocation invalidate the tracked session; a revoked session identifier is never reactivated. Password reset also revokes the user's API tokens.

TOTP secrets are encrypted at rest with libsodium secretbox. Configure a unique, random `AAF_2FA_ENCRYPTION_KEY` of at least 32 characters before users enable 2FA. Existing plaintext TOTP secrets remain readable for compatibility and should be replaced through user re-enrollment. Recovery codes are stored as password hashes and consumed once.

The file-backed rate limiter uses process locks and is suitable for a single-host deployment. Multi-node deployments should replace it with a shared atomic store. Email-verification resend UI, 2FA disable/recovery-code regeneration UX, and login anomaly notifications remain release follow-ups.