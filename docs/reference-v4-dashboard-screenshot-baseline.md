# the reference SEO Tools v4 package — Dashboard Screenshot Baseline

**Purpose:** Preserve the user's three the reference product v4 admin screenshots as a durable visual and functional reference for AAF's Admin Dashboard & Navigation Parity milestone.
**Repository:** `AfzalAheer/aaf-seo-platform`
**Reference specification:** [reference-admin-panel-parity-spec.md](./reference-admin-panel-parity-spec.md)
**Reference version:** The user's local the reference SEO Tools v4 package installation, shown at `localhost:8000/admin/`.
**Evidence boundary:** This document records what is visible in the three screenshots and combines it with the existing source-archive study. The screenshot files themselves were supplied in chat; they are not embedded in this commit. Do not claim a screenshot asset is stored in Git unless it is separately added.

## 1. Screenshots captured

The user supplied three mobile-browser screenshots:

1. **Admin login:** the reference SEO Tools v4 package branding, centered Admin Section panel, email and password fields, Remember Me, Sign In, and Forgot Password.
2. **Dashboard upper section:** Top navigation bar and admin identity, left sidebar, four colored KPI cards, Pageviews History chart, Recent Access History, and beginning of Admin Login History.
3. **Dashboard lower section:** Continuation of Admin Login History, Server Information, Latest New Users, Script Update, Latest News, and footer/version information.

The screenshots show the legacy desktop-style admin layout rendered in a mobile browser, with a persistent left sidebar and compact dashboard panels. AAF should preserve the information architecture and useful workflows, not copy the legacy styling or its mobile overflow behavior.

## 2. Login page parity checklist

- [ ] Admin sign-in using email/username policy defined by AAF.
- [ ] Password field with safe autocomplete and accessible labels.
- [ ] Remember-me behavior with secure persistent-session rotation and expiry.
- [ ] Password reset flow with single-use, expiring tokens.
- [ ] Clear validation and authentication error states without account enumeration.
- [ ] CSRF protection, rate limiting, session regeneration, secure cookies and audit events.
- [ ] Responsive layout and keyboard/screen-reader accessibility.
- [ ] Product branding configurable for the installation.

The screenshot confirms the visible the reference product controls only; it does not establish the security behavior of the underlying login implementation. AAF must follow its own authentication/session architecture.

## 3. Dashboard widgets confirmed visually

| Widget | Visible fields / behavior in screenshot | AAF target |
|---|---|---|
| Users Online | Count of currently online users | Privacy-preserving online estimate with documented activity window |
| Today Pageviews | Today's pageview count | Accurate date-bound aggregate with timezone policy |
| Today New Users | Number of registrations today | Registration aggregate; exclude deleted/test accounts as defined |
| Today Unique Visitors | Unique visitor count | Privacy-preserving unique estimate; document identifier/retention policy |
| Pageviews History | Multi-day line/area chart with date and tooltip values | Accessible chart, date range, timezone-consistent series and empty/error states |
| Recent Access History | Tool name, username/Guest, location, time | Recent tool/page events; minimize personal data and redact location where unavailable |
| Admin Login History | Login date, IP indicator, country, browser | Restricted audit view with redacted IP, coarse location and normalized browser; never expose secrets |
| Server Information | Server IP, disk capacity/free space, script disk use, memory, CPU load, PHP version, MySQL version, database size | Safe operational health snapshot; omit or restrict sensitive host/path/IP details and handle unavailable metrics honestly |
| Latest New Users | Username, registration timestamp, country | Recent registration list subject to permission and privacy policy |
| Script Update | Installed version, latest version, update availability | Signed update metadata, compatibility result, release notes and safe update workflow |
| Latest News | Product news/announcements with links | Curated release announcements; safe external links and clear publication dates |
| Footer | Copyright, vendor attribution, installed version | AAF/installation branding and truthful version/build identifier |

### Screenshot-specific notes

- The four KPI cards are a distinct first-row dashboard element.
- Pageviews History follows directly below the KPIs.
- Recent Access History and Admin Login History are separate panels, not one combined table.
- Server Information is a dedicated panel, not merely a generic health badge.
- Latest New Users, Script Update and Latest News are separate lower-page panels.
- Panel collapse/close controls are visible in the legacy UI. AAF may implement accessible collapse controls, but must not make critical status content disappear by default or persist a broken hidden state.
- The screenshot contains example values and dates. They are not production requirements or seed data; AAF must display real values and honest empty/unavailable states.

## 4. the reference product sidebar inventory to use as navigation baseline

### Main Navigation

- Dashboard
- Manage Site
  - Basic Settings
  - Maintenance
  - Captcha Protection
  - Ban IP Address
  - DDoS Protection
  - Adblock Detection
- Analytics
  - Overview
  - Overall Report
  - Visitors Log
  - Recent History
  - Who's Online
- SEO Tools
  - Manage Tools
  - Additional Options
- Google Custom Search API
- AI Models
- Advertisements
- Email Setup
  - Send Email
  - Email Templates
  - Mail Settings
- Administrators
- Users
- Pages
- Interface
  - Languages
  - Themes
  - Interface Settings
- Sitemap
- Homepage Categories
- Miscellaneous
- Addons
  - Install Addons
  - Shop Addons
- Cron Job
- Error Log Viewer
- PHP Information

### Advanced Features (Beta)

- File Manager
- Database Editor
- Database Backup
- License Change

**Provenance note:** The AI Models entry is visible in the user's local screenshot/navigation evidence but was not found in the supplied original the reference product archive source scan. Treat it as a user-observed customization or build discrepancy, not as a verified feature of that exact archive.

## 5. AAF parity status — baseline, not a completion claim

The following is the previously inspected PR #18 feature-branch assessment. Re-check the current branch before changing status; do not treat this table as live CI or deployment evidence.

| Area | Previously observed AAF state | Remaining verification / work |
|---|---|---|
| Dashboard KPIs and traffic chart | Four KPI cards and seven-day chart present | Confirm definitions, timezone, date filters and empty states |
| Analytics breakdowns | Top pages, audience/country/device, top tools and traffic sources present | Complete report/log/history/online workflows and permissions |
| Recent activity | Recent visitor/tool activity and recent admin activity present | Ensure distinct Recent Access and Admin Login History panels with privacy controls |
| Latest users | Latest registrations panel present | Verify filtering, permissions and privacy |
| Server information | Safe runtime snapshot present | Expand only to reliable metrics; redact sensitive host details |
| Script Update | Signed update foundation exists | Complete dashboard status, compatibility, release notes and end-to-end update verification |
| Latest News | Dedicated equivalent not confirmed | Add curated announcements/release notes |
| Manage Site | Maintenance/CAPTCHA foundations exist | IP blocklist, rate limiting, safe bot/adblock policy and remaining settings |
| Analytics | Partial | Complete overview, aggregate reports, visitors log, recent history and online estimate |
| SEO Tools | Tools Management work in PR #18 | Verify all controls and public runtime enforcement |
| Google Custom Search API | Dedicated module not confirmed | Secure key storage, quota tracking and test workflow |
| AI Models | Dedicated module not confirmed | Provider adapters, encrypted secrets, model allowlist, quotas and audit |
| Advertisements | Ads foundation exists | Verify all slots, previews, consent behavior and frontend rendering |
| Email Setup | SMTP foundation exists | Test mail, templates, controlled send workflow and delivery logs |
| Administrators / Users | User and role foundations exist | Dedicated administrator profile/account workflows and permission matrix |
| Pages | Blog/CMS foundation exists | Complete page/link lifecycle and public routing |
| Interface | Theme foundation exists | Language editor and complete interface settings |
| Sitemap | SEO controller foundation exists | Builder, schedules, multilingual alternates, gzip and recovery tests |
| Homepage Categories | Category foundation exists | Verify homepage-specific ordering, visibility and rendering |
| Miscellaneous | Dedicated equivalent not confirmed | Narrow, auditable maintenance and retention tasks |
| Addons | Secure lifecycle foundation exists | Marketplace/install UI parity without trusting arbitrary package PHP |
| Cron Job | Queue/job infrastructure exists | Admin schedule, health, logs and safe setup guidance |
| Error Log Viewer | Logs foundation exists | Filtering, redaction and permission tests |
| PHP Information | Restricted diagnostics exist | Safe extension/runtime diagnostics; no unrestricted phpinfo exposure |
| Database Backup | Backup foundation exists | Backup integrity, download controls and restore rehearsal |
| File Manager / Database Editor | Unrestricted equivalents intentionally absent | Do not build arbitrary file browsing or unrestricted SQL execution; use scoped maintenance operations |
| License Change | License workflow foundation exists | Verify safe refresh/transfer workflow and audit trail |

## 6. Design and responsive requirements for AAF

- Build a modern, professional SaaS-style admin UI; do not copy the reference product's legacy Bootstrap-era appearance.
- Desktop: clear top bar, collapsible sidebar, readable content width, consistent dashboard panel hierarchy.
- Mobile: sidebar becomes an accessible drawer; no fixed desktop-width content or horizontal page overflow.
- KPI cards stack or use a responsive grid with readable values and labels.
- Charts must have accessible text summaries or data tables; do not rely on color alone.
- Tables need responsive handling, readable headings, pagination and useful empty states.
- Keep the dashboard information hierarchy: KPIs → traffic chart → recent activity/login history → system health → latest users → update/news.
- Use consistent spacing, typography, iconography and status semantics across all admin modules.
- All interactive controls require keyboard support, visible focus, accessible names and meaningful feedback.
- Do not show fabricated sample analytics in a real installation. If data is unavailable, label it as unavailable.

## 7. Security, privacy and implementation acceptance criteria

A module is complete only when the relevant items below are implemented and tested:

1. Real route, controller/service and persistent data source where applicable.
2. Backend RBAC enforcement; hiding a sidebar link is not authorization.
3. CSRF protection and POST/appropriate HTTP methods for state changes.
4. Prepared SQL, typed validation, output escaping and safe error handling.
5. Audit logging for privileged changes and sensitive admin access.
6. Secret encryption at rest; never display or commit raw API credentials.
7. Privacy-conscious analytics: avoid exposing raw IP/full user-agent or precise location on ordinary dashboard screens.
8. Honest metric definitions, timezone handling, retention policy and unavailable states.
9. Responsive desktop/mobile QA and accessibility checks.
10. Automated tests for success, empty state, invalid input, unauthorized access, CSRF failure and recoverable errors.
11. Operational verification for migrations, backups/restores and update rollback where relevant.

**Do not copy unsafe legacy patterns:** no GET-based state changes, arbitrary shell execution, unrestricted file manager, unrestricted SQL editor, unverified add-on PHP execution, public phpinfo output, or destructive one-click cleanup.

## 8. Recommended milestone

**Milestone:** Admin Dashboard & Navigation Parity

Suggested implementation sequence:

1. Reconcile this screenshot baseline with the existing source-archive parity specification.
2. Complete dashboard widget definitions/data contracts and visual hierarchy.
3. Complete Recent Access History and Admin Login History as separate permission-controlled panels.
4. Complete safe Server Information and Latest New Users panels.
5. Complete Script Update status and Latest News/release announcements.
6. Complete responsive navigation and every module's route/permission mapping.
7. Implement remaining modules in dependency order, with real persistence and security tests.
8. Run full CI, desktop/mobile browser QA, permission matrix, backup restore drill and staging verification.

A menu label or static card is not evidence of completion. Mark each module complete only after its backend behavior, permissions, persistence, UI states and tests pass.

## 9. Related project constraints

- Continue on feature branches and pull requests; do not modify `main` directly.
- Do not merge PR #18 or any later PR without the user's explicit authorization.
- Keep this document synchronized with actual code and test evidence; record dates/commit SHAs when status changes.
- Existing broader specification: [the reference product Admin Panel Parity Specification](./reference-admin-panel-parity-spec.md).
