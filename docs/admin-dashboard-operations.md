# Admin dashboard operations

This guide covers the scheduled maintenance required by the AAF Admin Dashboard widgets. The dashboard reads cached or aggregated data; it does not run destructive maintenance or contact the update service during normal page rendering.

## Dashboard data definitions

| Dashboard value | Definition |
|---|---|
| Visitors online | Distinct privacy-preserving session identifiers active in the last 5 minutes. This is an estimate of active sessions, not a count of verified individual people. |
| Pageviews today | Eligible public GET page events since 00:00 UTC. Admin, API, authentication, assets, themes and analytics routes are excluded. |
| Unique visitors today | Distinct one-day HMAC session identifiers for the current UTC day. The identifier rotates daily and is not a raw IP address or browser fingerprint. |
| Seven-day traffic | UTC daily pageview and unique-session aggregates, including zero-traffic days. |
| Recent visitor activity | The latest 12 public page events; path, country when trusted, device class, referrer hostname and UTC time. Query strings and visitor identifiers are not displayed. |
| Top tools / traffic sources | Daily counts grouped by tool slug and referring hostname. Only the hostname is retained for referrers. |
| Admin login history | Up to 9 recent administrator authentication events. The dedicated stream stores keyed fingerprints, normalized event/method values, coarse browser family and UTC timestamp; it does not expose raw IP, submitted email or full user-agent strings. |
| Server health | Capability-aware PHP/database/extension and disk/storage snapshot. The storage scan is bounded to 2,000 entries or 250 ms and cached for five minutes. Unsupported host metrics are reported as unavailable. |
| Release announcements | A locally cached release manifest whose detached Ed25519 signature is independently verified by the dashboard. The cache is considered stale after seven days. |

Country attribution is only populated when the installation explicitly trusts its Cloudflare proxy country header (TRUST_CLOUDFLARE_COUNTRY=true) and traffic actually arrives through that trusted proxy. Do not enable this setting behind an untrusted proxy.

## Required scheduled tasks

Run these three CLI tasks daily. Use absolute paths and the PHP binary configured by the hosting provider.

~~~cron
15 2 * * * /usr/bin/php /path/to/aaf-seo-platform/scripts/prune-analytics.php >> /path/to/aaf-seo-platform/storage/logs/analytics-prune.log 2>&1
20 2 * * * AAF_AUTH_EVENT_RETENTION_DAYS=90 /usr/bin/php /path/to/aaf-seo-platform/scripts/prune-admin-auth-events.php >> /path/to/aaf-seo-platform/storage/logs/admin-auth-prune.log 2>&1
30 2 * * * /usr/bin/php /path/to/aaf-seo-platform/scripts/check-updates.php >> /path/to/aaf-seo-platform/storage/logs/update-check.log 2>&1
~~~

Replace /usr/bin/php and /path/to/aaf-seo-platform with the actual PHP executable and application directory. Ensure the cron user can read the application configuration and write to the private storage directory. Keep .env, update cache files and logs outside the public web root where the deployment layout permits.

### Retention controls

- Analytics events: 30 days by default; DatabaseAnalyticsService::prune() clamps configured retention to 7–90 days.
- Live visitor heartbeat sessions: stale rows are removed after 24 hours; the dashboard counts heartbeats within the configured live window.
- Administrator authentication events: 90 days by default; AAF_AUTH_EVENT_RETENTION_DAYS accepts 1–365 days.
- File-backed analytics fallback also discards events older than 30 days during locked reads and writes, and caps its event file at 100,000 rows.
- Do not disable pruning indefinitely; retention is part of the privacy and storage policy.

### Signed update checks

scripts/check-updates.php checks the configured HTTPS vendor endpoint, verifies the detached Ed25519 signature, and atomically writes storage/update-status.json with private file permissions. It does not install or extract an update package. A normal dashboard request never calls the vendor service.

The dashboard re-verifies the manifest before showing release notes or update availability. A missing, stale, malformed or unverified cache is shown as unavailable rather than being treated as a valid update. A successful no-release response is represented separately from an invalid signature.

## Permissions

The dashboard uses the same role-permission model as the route middleware:

- dashboard.view: dashboard page.
- analytics.view: traffic KPIs, chart, audience breakdown, top pages/tools, referrers, recent visitor activity and live refresh endpoint. Public themes send same-origin visitor heartbeats every 30 seconds; online status is not a socket connection count.
- analytics.identifiers.view: visitor IP, parsed browser/platform metadata and the detailed visitor log. IP addresses are encrypted at rest; full user-agent strings are not stored.
- users.view: registration KPI and latest users.
- audit.view: recent admin activity and audit count.
- auth.audit.view: administrator login history.
- tools.view: tool/category inventory metrics and tools shortcut.
- blog.view: blog inventory metric and blog shortcut.
- diagnostics.view: runtime and server-health panel.
- license.view: license/update review action.
- Other quick links are gated by their corresponding module permissions.

A hidden link is not authorization. Every admin route must remain mapped in AAF Security AdminPermissionMap and enforced by the front-controller RBAC middleware.

## Operational checks

After deployment or a migration:

1. Confirm the dashboard loads for a Super Admin and for restricted roles.
2. Confirm a role without analytics.view cannot open /admin/analytics/live and sees no analytics details or polling request.
3. Confirm user, audit, login-history and diagnostics panels are independently permission-gated.
4. Confirm analytics continue to work in database mode and file-backed fallback mode; query strings must never appear in stored event paths.
5. Confirm the three scheduled CLI tasks run successfully and their log files do not contain secrets.
6. Confirm release metadata is hidden when stale, malformed or signature-invalid.
7. Verify mobile navigation and dashboard tables at narrow viewport widths.

The dashboard exposes visitor IP and parsed browser details only to roles with `analytics.identifiers.view`; IP values are encrypted at rest and full user-agent strings are not retained. It does not expose server IPs, absolute filesystem paths, arbitrary process details, unrestricted phpinfo output or unrestricted file/database editors.
