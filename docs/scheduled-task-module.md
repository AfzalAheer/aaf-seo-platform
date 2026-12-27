# Scheduled Task Module

- The admin page edits only a fixed allowlist of task keys and validated five-field UTC cron expressions.
- `php bin/scheduler-run.php` is CLI-only and protected by a non-blocking filesystem lock; repeated runs in the same minute are skipped.
- Built-in tasks rebuild the sitemap, remove expired/used account tokens and old revoked records after a 30-day retention period, and remove only old `.cache`/`.tmp` files under `storage/cache`.
- Each execution records status, duration and bounded details in `scheduler_runs`; the task row records its last run and status.
- No shell command, PHP callback or arbitrary task payload can be submitted through the admin UI.
- Configure the host's cron service to run the CLI script once per minute. The separate scheduler heartbeat remains available for monitoring.