# Administrative Email

- The module sends one plain-text message to one validated recipient using the configured SMTP transport.
- Every send requires CSRF and the dedicated mail.send permission.
- A file-backed limiter caps each administrator at five send attempts per hour.
- Subject and body lengths are bounded; subjects reject CR/LF header injection.
- There is no recipient list, CSV import, broadcast, or bulk-send endpoint.
- Audit events record the action category without storing the recipient address or message body.
