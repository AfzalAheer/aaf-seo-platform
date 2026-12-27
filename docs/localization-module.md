# Localization Catalog

- Locale packs and message strings are stored in normalized database tables with unique locale and message-key constraints.
- The admin controller supports locale creation/update and translation upsert/removal with CSRF, least-privilege permissions, validation and audit events.
- Locale codes use a constrained BCP-47-style format; translation keys are bounded identifiers.
- The LocalizationCatalog service resolves active locale messages, falls back to the default locale catalog, and supports named substitutions.
- Translation values are plain text and must be escaped by the output template; the service does not render HTML or evaluate code.
- Existing hard-coded public and admin copy is not automatically rewritten by this module. Templates must call the catalog service to localize each string.
