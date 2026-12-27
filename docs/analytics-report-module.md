# Analytics Reports

- Reports use first-party aggregate analytics stored in analytics_events.
- Date filters are interpreted in UTC and limited to a maximum 90-day inclusive range.
- The report includes pageviews, unique visitors, top pages/tools, countries, devices, and referrer hosts.
- CSV export is read-only, permission-gated, capped at 10,000 rows, and excludes visitor hashes and other sensitive identifiers.
- The export endpoint does not expose raw IP addresses, full user agents, query strings, or cookies.
