# Platform Feature Controls

- Feature flags are stored in the existing feature_flags table and are consumed by the server-side authentication and tool execution paths.
- The allowlist currently includes public registration, guest tool access, and premium tool availability.
- Unknown flags are not exposed or editable; values are restricted to enabled/disabled.
- Changes require CSRF, dedicated RBAC permissions and an audit event.
- Flags that are not wired to runtime enforcement are deliberately not presented as working controls.
