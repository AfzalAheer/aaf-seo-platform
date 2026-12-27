# Safe Log Viewer

- The log viewer lists only regular .log files inside the configured storage/logs directory and rejects symlinked roots or files.
- It reads at most the final 1 MiB and displays at most 500 lines.
- Severity and text filters are applied server-side.
- Common credentials, bearer tokens, cookie values, API keys, OTPs and IPv4 addresses are redacted before display.
- Log contents remain HTML-escaped by the admin view; no log line is executed or interpreted.
