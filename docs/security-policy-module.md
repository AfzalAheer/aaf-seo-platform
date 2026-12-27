# Security Policy Controls

- The module exposes a bounded set of authentication and account-recovery rate limits.
- Values are persisted in a dedicated table and read by the login, registration, password-reset and two-factor flows.
- Every setting has a hard-coded safe minimum and maximum; invalid values are rejected by both controller and service.
- Changes require CSRF and the dedicated security.policy.manage permission and create an audit event.
- CAPTCHA remains a separate per-tool Turnstile control in Tools Management; secrets are environment-only.
- This does not replace CDN/WAF or host-level DDoS mitigation.
