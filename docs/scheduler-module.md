# Scheduler Health Module

- The admin page reports the last scheduler heartbeat, recent run history, pending queue count and failed queue count.
- A CLI-only script records the heartbeat; it cannot be invoked as an HTTP endpoint.
- The script reads queue counts, stores a run record in the database, and writes a restrictive, atomic heartbeat file.
- Configure the hosting cron service to execute "php bin/scheduler-heartbeat.php" every five minutes from the application root.
- This module does not expose arbitrary command execution or claim to process queued jobs. A separate queue worker is required for job execution.
