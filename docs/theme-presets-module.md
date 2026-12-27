# Safe Theme Presets

- The theme builder exposes three named content presets: Default Studio, Default Extended and Simplex Minimal.
- Each preset is stored as structured section data and passed through the same `ThemeContentBuilder` sanitizer used by manual edits.
- Applying a preset requires the theme-builder permission and CSRF token, preserves unrelated theme settings, writes atomically, and creates an audit event.
- Presets contain plain text, allowlisted section types and safe internal links; no PHP, raw HTML, JavaScript, CSS or executable templates are accepted.
- Applying a preset replaces the current homepage section list, which is stated in the UI before submission.