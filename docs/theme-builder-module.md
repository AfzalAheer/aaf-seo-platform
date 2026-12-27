# Safe Theme Builder

- The builder stores a bounded JSON array of content sections in the existing theme settings file.
- Supported section types are notice, feature_grid, bullet_list, and call_to_action.
- The schema caps section count, text length, and list items; CTA URLs are limited to same-site paths or HTTPS URLs.
- Values are plain text, escaped on output, and never evaluated as HTML, CSS, JavaScript, or PHP.
- Both first-party themes render the validated sections on the public homepage.
- The builder preserves existing theme settings when saving and uses CSRF, RBAC, atomic file writes, and an audit event.
