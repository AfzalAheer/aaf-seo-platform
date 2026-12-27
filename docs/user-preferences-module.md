# User Preferences

- The admin module manages a bounded preference allowlist: theme mode, active locale, timezone, email notification preference and compact layout.
- Values are stored per user with a unique user/key constraint and cascade deletion with the account.
- Locale values must reference an active locale; timezones must be from PHP's IANA timezone list.
- The module does not expose or modify passwords, authentication factors, recovery codes, sessions, or other account secrets.
- User preference consumption by each front-end component can be rolled out incrementally through the shared repository.
