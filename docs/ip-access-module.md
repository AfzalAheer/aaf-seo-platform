# IP Access Rules

- Administrators can add and remove exact IPv4 or IPv6 addresses.
- The submitted address is converted to a packed binary representation and stored only as an HMAC-SHA-256 fingerprint keyed by the installation APP_KEY.
- Raw addresses are not persisted, logged by this module, or displayed in the admin list.
- Optional expiry is stored in UTC and automatically stops matching after expiration.
- Public requests are checked using the web server's REMOTE_ADDR. Admin routes are exempt so an administrator can remove an accidental rule.
- The module does not trust arbitrary forwarded-IP headers and does not support CIDR ranges.
- Changes require CSRF, explicit RBAC permission, database persistence, and an audit event.
