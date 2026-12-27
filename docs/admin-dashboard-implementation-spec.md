# AAF Admin Dashboard — Implementation Specification

**Status:** Specification prepared from the purchased the reference SEO Tools product archive and the current AAF `main` implementation.  
**Reference product:** the reference SEO Tools v4 package supplied archive (`REFERENCE-SEO-TOOLS-ORIGNAL.zip`).  
**Target:** AAF Admin Dashboard.  
**Implementation milestone:** Dashboard completion (planned as a separate implementation PR after this specification is reviewed).  
**Evidence boundary:** The the reference product ZIP was integrity-checked and the listed source files were read directly. AAF controller, view, analytics services, route registration, migration inventory and tests were inspected on `main`. This document is not a claim of live/staging runtime verification.

## 1. Goals and non-goals

### Goals

1. Deliver a useful, data-backed admin overview, not a static visual imitation.
2. Preserve the AAF privacy-first analytics model and signed-update trust model.
3. Cover the functional dashboard concepts observed in the reference product: four headline metrics, seven-day traffic history, recent public tool activity, admin sign-in history, server health, latest users, update status and release news.
4. Give every panel explicit data definitions, access rules, empty/error states and automated acceptance tests.
5. Keep the dashboard responsive, accessible and performant on desktop and mobile.

### Non-goals

- Do not copy the reference product's raw-IP visitor tracking, serialized hourly tracking blobs, unsafe output rendering, or external unsigned news request.
- Do not expose raw IP addresses, full user-agent strings, filesystem paths, server IPs, secrets, or unrestricted PHP diagnostics on the dashboard.
- Do not create an unrestricted visitor surveillance screen.
- Do not implement update installation or arbitrary release-note HTML inside the dashboard. The dashboard may link to the existing signed update review flow.
- Do not treat ordinary admin activity audit records as proof of authentication events.

## 2. Source evidence

### the reference product source files inspected

- `Upload/admin/controllers/dashboard.php`
- `Upload/admin/theme/default/dashboard.php`
- `Upload/core/helpers/rainbow_track_helper.php`
- `Upload/admin/install/referenceseoinstall.sql`

### the reference product data behavior confirmed

| Panel | Source behavior |
|---|---|
| Users Online | `getOnlineUsers()` scans today's `rainbow_track` hourly buckets and counts tracked sessions whose `last_visit` is within the last 30 minutes. It also checks the prior day during the first 30 minutes after midnight. This is session count, not necessarily distinct people. |
| Today Pageviews | `getTodayViews()` decodes the hourly `h0`...`h22` blobs and sums each stored page counter. |
| Today Unique Visitors | The same helper counts distinct IP-keyed entries in the day's tracking buckets. This is IP-based and can over/under-count people. |
| Pageviews History | `getTrackViews($con, 7)` returns daily totals; the dashboard reverses the result and plots unique visitors and pageviews in a Morris area chart. |
| Admin Login History | `admin_history` stores `last_date`, `ip`, and `browser`; dashboard displays the newest 9 entries and performs local GeoIP/browser parsing. The table does not itself identify the admin account or clearly distinguish failed sign-ins. |
| Recent Access History | `recent_history` stores `visitor_ip`, `tool_name`, `user`, `date`, and `intDate`; dashboard displays newest 7 entries. |
| Server Information | Dashboard view displays server IP, disk total/free, script directory size, memory/CPU and PHP/MySQL/database details. Some values depend on host capabilities and should not be assumed available. |
| Latest New Users | Newest 7 rows from `users`; displays username, registration date and GeoIP-derived country. |
| Script Update / Latest News | Dashboard calls an external HTTP endpoint using the purchase code and domain, reads the returned version and two news strings, and compares the version to the installed version. This is a legacy trust and availability risk; AAF must use its signed update mechanism and trusted local release content instead. |

### Original schema evidence

- `admin_history`: `id`, `last_date`, `ip`, `browser`.
- `recent_history`: `id`, `visitor_ip`, `tool_name`, `user`, `date`, `intDate`.
- `rainbow_track`: date plus 12 serialized hourly BLOB fields (`h0` through `h22`).
- `users`: legacy identity/profile fields including username, email, name, registration dates and IP.

These are reference semantics only. AAF must not import these legacy storage designs.

## 3. AAF baseline observed on main

### Existing controller and services

- `app/Controllers/Admin/AdminController.php`
  - Dashboard currently calculates account/tool/content/audit inventory counts and today's new registrations.
  - Fetches latest 7 users and latest 8 generic admin audit rows.
  - Builds a limited server snapshot (PHP version, database driver/version and selected extension availability).
  - Loads analytics from `DatabaseAnalyticsService`, falling back to file-backed `AnalyticsService` if the database analytics read throws.
  - Renders `resources/views/admin/dashboard.php`.
- `app/Services/DatabaseAnalyticsService.php`
  - Records public GET events only, excludes admin/API/auth/assets/theme/analytics paths, stores path/tool slug, optional trusted Cloudflare country, device class, daily HMAC visitor identifier and referrer hostname.
  - Does not persist raw IP, full user-agent, query strings or a fingerprint.
  - Returns online estimate, today's pageviews and unique visitors, seven-day trend, top pages/tools/countries/devices/referrers and recent events.
  - Declares 30-day retention in its summary and has a bounded prune operation.
- `app/Services/AnalyticsService.php`
  - File-backed fallback with similar aggregate concepts and seven-day trend.
- `resources/views/admin/dashboard.php`
  - Has four KPIs, seven-day pageview bar chart, top pages, audience snapshot, top tools, traffic sources, recent visitor activity, latest users, recent admin activity, platform inventory, quick links and update notice.
  - Chart currently plots pageviews only even though its subtitle mentions pageviews and unique visitors.
  - No dedicated admin login history panel is confirmed in the inspected view/controller.
  - Server snapshot is limited; no dedicated latest-news/release-announcements panel is confirmed.
- `tests/run.php`
  - Contains analytics tests for seven-day trend, aggregate counts, referrer query removal and exclusion of admin/non-GET events.
  - Dashboard-specific login-history, dual-series chart, server metric privacy and release-news tests are not confirmed in the inspected test coverage.

### Baseline status

| the reference product concept | AAF baseline | Required outcome |
|---|---|---|
| Users Online | Present; distinct visitor hashes active in a 5-minute window | Keep the AAF definition, label it clearly, test boundary conditions |
| Today Pageviews | Present | Keep public GET event definition and UTC day |
| Today New Users | Present | Keep UTC registration definition |
| Today Unique Visitors | Present; daily HMAC visitor hashes | Keep privacy-preserving estimate and explain it |
| Pageviews History | Partial; pageviews rendered, unique series not plotted | Render pageviews and unique visitors together |
| Recent Access History | Partial; privacy-safe recent public events, not the reference product's legacy user/IP table | Improve columns and label it recent public activity |
| Admin Login History | No dedicated panel confirmed | Add a dedicated authentication event stream |
| Server Information | Partial; PHP/database/extension details | Add safe, capability-aware operational metrics |
| Latest New Users | Present; name/status/UTC registration | Keep useful account fields; do not invent GeoIP country |
| Script Update | Signed update status foundation exists | Present verified installed/latest version and link to review flow |
| Latest News | Dedicated panel not confirmed | Add trusted, locally sourced release announcements |

## 4. Metric definitions and data contracts

All dashboard date ranges use UTC unless a future explicit site-timezone setting is implemented consistently across analytics, registrations and display.

### 4.1 Headline KPIs

1. **Visitors online**
   - Definition: distinct daily HMAC visitor identifiers with at least one eligible public GET event inside the last 5 minutes.
   - Display helper text: `Active in the last 5 minutes`.
   - This is an estimate based on recorded public page activity, not a count of authenticated accounts or all open browser tabs.
2. **Today pageviews**
   - Definition: count of eligible public GET analytics events since 00:00:00 UTC.
   - Excluded routes remain excluded by the analytics service.
3. **Today new users**
   - Definition: user accounts whose `created_at` is at or after 00:00:00 UTC today.
   - Keep the total registered-account context if available.
4. **Today unique visitors**
   - Definition: distinct daily HMAC visitor identifiers among eligible public GET events since 00:00:00 UTC.
   - This is a privacy-preserving estimate, not a person-level identity metric.

The dashboard must not silently change a metric's definition. The UI help text and tests must match the service query.

### 4.2 Seven-day traffic history

Data contract per UTC day:

```php
[
    'date' => 'YYYY-MM-DD',
    'pageviews' => 0,
    'unique_visitors' => 0,
]
```

Requirements:
- Always return seven ordered day buckets, including zero-traffic days.
- Plot two distinguishable series: pageviews and unique visitors.
- Provide an accessible textual/table summary with exact values; do not rely on color alone.
- Correctly handle zero-only datasets, missing days, UTC day boundaries and DST-independent UTC dates.
- Ensure the chart's accessible label describes both series.

### 4.3 Recent public access history

Use the existing analytics event data. Suggested display fields:
- Page path or tool slug (escaped, bounded length).
- Country code only when supplied by the trusted Cloudflare integration; otherwise “Unavailable”.
- Device class.
- Referrer hostname only; never query strings or full referrer URLs.
- Event timestamp in UTC.

Requirements:
- Default to the latest 7 or 10 events (choose one limit and test it).
- Do not display visitor hashes or attempt to resolve them to people.
- Do not add raw IP, full user-agent, precise location or query strings.
- Empty state: “No public visitor activity recorded yet.”
- Panel description must say this is public page activity, not authenticated user history.

### 4.4 Admin login history — new dedicated data source

Generic `admin_audit_logs` is for administrative actions and must remain distinct from authentication history.

Create a dedicated authentication-event persistence layer through a migration. Final table and column names should follow repository naming conventions, but the minimum logical fields are:

| Field | Purpose |
|---|---|
| id | Primary key |
| user_id nullable | Account ID for successful sign-in; nullable when account lookup fails |
| identifier_fingerprint nullable | Keyed HMAC of normalized attempted identifier for failed-attempt correlation; never store the raw submitted password or raw identifier |
| event_type | Controlled values such as `login_success`, `login_failure`, `logout`, `mfa_challenge`, `mfa_failure` |
| auth_method | Controlled value such as password, OAuth provider key, or TOTP; no token/secret |
| source_fingerprint nullable | Keyed HMAC of normalized source IP for limited abuse investigation; never render it in the dashboard |
| browser_family nullable | Coarse parsed family only; do not store the full user-agent |
| occurred_at | UTC timestamp |
| metadata_json nullable | Strict allowlisted, non-secret metadata only; do not use as an unbounded arbitrary payload |

Security and lifecycle:
- Record successful and failed admin authentication events at the authentication boundary, not in a dashboard GET request.
- Never log passwords, one-time codes, recovery codes, session IDs, OAuth tokens, cookies or raw request headers.
- Use prepared statements, strict event-type allowlists and bounded fields.
- Apply a documented retention period and an indexed cleanup process.
- Protect the panel with a dedicated permission such as `auth.audit.view` (or the repository's equivalent permission naming convention); enforce it server-side.
- Show the newest 9 events to match the reference panel's approximate density.
- Display account name when known, event/result, authentication method, coarse browser family and UTC timestamp. For failed attempts with no resolved account, display a neutral “Unmatched account” label; never reveal the raw attempted identifier.
- Do not display raw IP or source fingerprint. If operational staff later need network investigation, build a separate, narrowly permissioned workflow with its own privacy review.
- Empty state and database-error state must be explicit; no silent fake records.

### 4.5 Server information and health

Display only safe, useful, capability-aware fields:
- PHP runtime version.
- Database driver and server version, if the driver reports it.
- Required extension availability (present/missing).
- Storage usage for an explicitly configured application storage directory, only if filesystem functions are enabled and the path is within the application storage root.
- Disk total/free only if the host supports the functions and the values can be read safely.
- Application storage size only when calculated with bounded traversal, symlink rejection and time/size limits; otherwise report “Not available”.
- Database size only if a safe, bounded query is supported and the current DB account has permission.
- Last successful backup timestamp, if a trusted backup manifest exists.
- Queue/cron health only if AAF has an actual scheduler/heartbeat source.

Do not expose:
- Server public/private IP, hostname, absolute filesystem paths, environment variables, credentials, phpinfo output, raw exception traces, process lists or arbitrary host configuration.
- CPU load or memory figures unless portable, supported and clearly defined; do not show fabricated placeholders.
- A “healthy” badge unless the corresponding check actually ran and passed.

Every metric must return a typed value plus availability/status metadata. Unsupported functions, permission errors and timeouts must produce “Not available” or “Check failed” without breaking the dashboard request.

### 4.6 Latest registered users

- Show newest 7 accounts by `created_at DESC, id DESC`.
- Display name, account status and UTC registration timestamp.
- Link to user management only when the viewer has the required permission.
- Do not derive country from a raw IP or display private email/phone fields on the dashboard.
- Escape all user-controlled values and truncate long names visually without corrupting stored values.

### 4.7 Signed update status

- Use the existing signed update verification flow as the only source of update availability.
- Display installed version, verified latest version, check timestamp and a short safe release summary when present.
- The “Review update” link must point to the existing authenticated update review flow.
- Never fetch unsigned update JSON directly from the dashboard view.
- If update metadata is stale, unavailable or signature-invalid, display a neutral status and do not claim an update is available.
- Dashboard rendering must continue if the update service is unavailable.

### 4.8 Latest news / release announcements

- Source announcements from trusted, version-controlled release notes or a locally stored, verified update manifest.
- Display at most two concise items, each with title, publication date and safe internal link when available.
- Render text with escaping; if limited Markdown/HTML is supported, sanitize through an explicit allowlist.
- No arbitrary external HTML, remote scripts, purchase-code query parameters or blocking network call during dashboard render.
- Provide a clear empty state when no announcements exist.

## 5. Authorization and route requirements

- Dashboard itself remains behind existing admin authentication and dashboard permission.
- Each sensitive panel must be protected by server-side permission checks, not merely hidden links or frontend conditions.
- Admin login history: dedicated authentication audit view permission.
- Detailed diagnostics: dedicated diagnostics permission; general dashboard shows only redacted summary.
- Update review: existing license/update permission and route.
- User-management links: user read/manage permission.
- Unauthorized requests must return 401/403 according to existing application conventions; they must not return partial sensitive data.
- Read-only dashboard endpoints must use GET. Any cleanup/retention operation must be a separately authorized, CSRF-protected POST/CLI job and never be triggered by dashboard rendering.

## 6. UI and accessibility requirements

- Modern AAF SaaS admin visual language; do not reproduce the legacy AdminLTE layout literally.
- KPI hierarchy first, then traffic trend, then audience/recent public activity, then login history/users/operations/news.
- Desktop: balanced multi-column panels with readable tables and no excessive empty space.
- Mobile: single-column flow, horizontally scrollable tables only when necessary, no page-level horizontal overflow.
- Loading/empty/unavailable/error states must be visually distinct.
- Keyboard-accessible links and controls, visible focus indicators, semantic headings and table headers.
- Charts must have a textual summary or data table; color is not the sole differentiator.
- Respect reduced-motion preferences and existing theme/dark-mode tokens.
- Avoid inline untrusted HTML; preserve the existing CSP nonce requirements for any necessary inline style/script.

## 7. Performance and reliability

- Dashboard should use bounded queries and indexes for event timestamps, event type and user ID.
- Do not perform GeoIP network calls, update checks, filesystem-wide scans or expensive database-size scans synchronously on every dashboard request.
- Expensive operational metrics should be cached with short, explicit TTLs or generated by a bounded background/CLI task.
- Analytics failure must not turn a healthy admin dashboard into a 500 response, but fallback behavior must be observable and must not mask schema errors indefinitely.
- Use one consistent source of truth for DB-backed analytics when configured. Do not silently mix file and DB analytics counts in one response.
- Log operational failures without leaking sensitive values to the UI.
- Ensure retention pruning is scheduled and tested; the UI's stated retention must match actual pruning behavior.

## 8. Implementation work breakdown

1. **Data contract and baseline tests**
   - Add focused tests for existing dashboard KPI definitions and current data source behavior.
   - Verify all dashboard routes and permissions.
2. **Analytics chart and recent activity**
   - Add unique visitor series to the visual chart and accessible summary.
   - Refine recent public activity labels/columns and empty/error states.
3. **Authentication history**
   - Add migration, service/repository, event hooks at authentication success/failure/logout/MFA boundaries, permission, dashboard panel and retention.
4. **Server health**
   - Add a typed health snapshot service with capability detection, bounded operations, caching and redaction.
5. **Users and update status**
   - Verify newest-user ordering/escaping/permissions.
   - Integrate signed update status without network work during dashboard rendering.
6. **Release news**
   - Add trusted release-note source and safe dashboard presentation.
7. **Final quality gate**
   - Run PHP syntax and unit tests, MySQL 8.0 and MariaDB 10.11 migration/integration tests, permission tests and browser tests at desktop/mobile widths.
   - Verify empty data, analytics unavailable, missing extension, denied diagnostics, stale update manifest, invalid signature, failed login and retention expiry cases.

## 9. Acceptance criteria

The dashboard milestone is not complete until all applicable criteria pass:

- [ ] Four headline KPIs use the definitions in §4.1 and display the correct UTC labels.
- [ ] Online count is distinct visitor estimates within the configured 5-minute window, with boundary tests.
- [ ] Seven complete UTC day buckets are returned, including zero days.
- [ ] Chart plots both pageviews and unique visitors and has an accessible textual equivalent.
- [ ] Recent activity contains no raw IP, visitor hash, full user-agent, query string or precise location.
- [ ] Authentication events are recorded at auth boundaries and are not inferred from generic audit logs.
- [ ] Login history is permission-gated and contains no raw IP, password, MFA code, session ID, token or raw attempted identifier.
- [ ] Authentication-event migration is idempotent and tested on MySQL 8.0 and MariaDB 10.11.
- [ ] Retention policy and cleanup are implemented, bounded and tested.
- [ ] Server metrics are capability-aware, bounded, cached where needed and redacted.
- [ ] Latest users show no private contact fields and all values are escaped.
- [ ] Update availability is shown only after signature verification; update-service failure does not break dashboard rendering.
- [ ] News is local/trusted, escaped/sanitized and never blocks rendering on a remote request.
- [ ] All sensitive panels enforce backend permissions and return correct unauthorized responses.
- [ ] Desktop and mobile layouts have no unintended horizontal overflow.
- [ ] Empty, unavailable, permission-denied and recoverable-error states are covered.
- [ ] CI passes PHP tests, migration integrations and relevant browser tests.
- [ ] No changes are made directly to `main`; implementation is delivered through a feature branch and PR.

## 10. Implementation boundaries and open decisions

- The exact permission slug for authentication history must be reconciled with the existing permission registry before migration seeding.
- The existing authentication controller/service names and event boundaries must be rechecked immediately before implementation; this specification intentionally does not guess their paths.
- Release news should initially be sourced from repository release notes or verified update metadata. A separate remote news service is not required for dashboard parity.
- Any country field on the latest-user panel is intentionally omitted unless AAF later introduces an explicit, privacy-reviewed country attribution captured at registration.
- The dashboard's “online” metric intentionally remains a five-minute distinct visitor estimate rather than copying the reference product's thirty-minute session count.

## 11. Project workflow

- Implement on a dedicated feature branch and submit a pull request to `main`.
- Do not modify `main` directly.
- Do not merge a pull request without the user's explicit approval.
- Keep this specification updated when implementation decisions or verified test evidence change.
- A panel is complete only when its data source, backend behavior, authorization, persistence/retention where applicable, UI states and tests are complete. A label or mock row is not completion.
