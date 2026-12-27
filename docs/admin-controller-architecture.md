# Admin Controller Architecture Map

## Reference inventory

The controller inventory contains 50 PHP files: 46 top-level controller files and four builder subfiles. The inventory is mapped into AAF's independent architecture rather than reproduced as one-file-per-feature shells.

## Domain groups

- **Identity and access:** login, user administration, roles, permissions, account preferences and authentication history.
- **Security and operations:** IP denylist, CAPTCHA enforcement, rate-limit policies, maintenance/recovery locks, diagnostics, log review and scheduler health.
- **Content and SEO:** tools, categories, pages, redirects, metadata, sitemap generation and analytics reporting.
- **Communications:** SMTP configuration, mail templates and controlled single-recipient administrative mail.
- **Presentation and extensions:** theme management, schema-driven homepage sections and local add-on management.
- **Observability:** dashboard analytics, visitor aggregates, audit history, server health and error logs.

## AAF request and persistence flow

1. An explicit route in `routes/admin.php` maps the HTTP method and path to a controller action.
2. `AdminPermissionMap` assigns the route a specific permission; the admin middleware checks the authenticated role.
3. Mutating controller actions verify CSRF and validate bounded input before invoking a service or repository.
4. Services own domain rules, query logic, safe filesystem operations, or integration boundaries.
5. Database changes are delivered as ordered migrations; UI pages are rendered from `resources/views/admin/`.
6. Mutations write an audit event where appropriate. Regression and database integration tests cover the behavior.

## Security and reliability boundaries

- No catch-all AJAX endpoint: actions remain explicit, permission-mapped routes.
- No arbitrary PHP, HTML or JavaScript execution in the theme builder; content is schema-validated and escaped.
- No raw phpinfo output, secrets, cookies, full user agents, or visitor hashes in admin diagnostics.
- Log review is bounded and redacts common credentials and IPv4 addresses.
- Scheduler heartbeat is CLI-only; it does not claim to execute queued jobs.
- Marketplace purchasing and third-party search APIs require a confirmed provider and credentials; no simulated integrations are presented as working.
- Ad-block detection is not implemented through browser fingerprinting.

## Current completion snapshot

The implementation register currently classifies 44 modules as implemented, three as partial, two as planned, and one as shared routing/bootstrap infrastructure. “Implemented” means the corresponding AAF workflow exists; it does not claim byte-for-byte or undocumented behavioral parity with the reference package.