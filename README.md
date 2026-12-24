# aaf-seo-platform
Afzal aheer frame work 


## Buyer installation scheduled tasks

Configure the hosting control panel cron to run these scripts using the same PHP CLI version as the site:

- Daily: `php /absolute/path/to/aaf/scripts/refresh-license.php` — renews the signed 30-day entitlement over HTTPS and stores it atomically in `storage/license-entitlement.json` with restrictive permissions. The purchase code is not resent.
- Daily: `php /absolute/path/to/aaf/scripts/prune-analytics.php` — removes analytics events older than 30 days.

A signed entitlement remains locally verifiable during a temporary vendor outage until its expiry. Revocation takes effect on the next successful heartbeat; the 30-day expiry is the maximum offline window. The buyer dashboard also offers a manual refresh action.
