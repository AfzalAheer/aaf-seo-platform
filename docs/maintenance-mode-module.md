# Maintenance Mode

The administrator page is available at `/admin/maintenance-mode`.

## Controls

- The checkbox switches the public website between online and maintenance states.
- The maintenance message is saved with the protected state file at `storage/maintenance.lock`.
- Disabling maintenance removes the lock file and returns public traffic to the application.
- Administrator routes remain accessible while maintenance mode is enabled.

## Public response

When enabled, non-admin requests receive HTTP 503, a `Retry-After` header, and a no-cache response containing the saved, HTML-escaped maintenance message. The page is marked `noindex,nofollow`.

## Security

The save endpoint requires the existing system maintenance permission and a valid CSRF token. State writes use a temporary file, restrictive permissions, and an atomic rename. Changes are written to the admin audit log.

## Routes

- `GET /admin/maintenance-mode`
- `POST /admin/maintenance-mode/save`
