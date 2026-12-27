# Mail Template Module

## Workflow
- The administrator opens the permission-gated template list.
- Each seeded system template can be edited and enabled/disabled independently.
- Saves require a valid CSRF token, a known template key, a single-line subject, bounded plain-text body length, and an allowlisted placeholder set.
- Account verification and password-reset mail use the stored template when enabled and fall back to safe built-in text if a template is absent or disabled.
- Template content is plain text. It is never evaluated as PHP, HTML, or JavaScript.

## Security and operations
- Only the two dedicated mail-template permissions can view or modify the catalog.
- The controller uses parameterized SQL and writes an audit event for changes.
- No bulk broadcast endpoint is provided by this module.
- SMTP transport remains responsible for TLS verification and delivery.
