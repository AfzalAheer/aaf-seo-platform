# AAF Vendor Service (separate deployment)

This is the central vendor-side service. Deploy it on a separate HTTPS host and database. It must never be installed inside a buyer's AAF application.

## Endpoints

- `GET /health`: minimal health status.
- `POST /v1/licenses/verify`: accepts a CodeCanyon purchase code or a direct `SXT-...` key. CodeCanyon codes are checked against Envato's official author sale lookup and configured item ID; direct keys are checked by HMAC against the vendor database. Both issue 30-day Ed25519-signed, domain-bound customer entitlements.
- `POST /v1/licenses/heartbeat`: renews an active customer entitlement after checking its signature, channel, installation/domain binding and revocation/activation state.
- `POST /v1/admin/licenses/deactivate` and `/v1/admin/licenses/transfer`: vendor-admin-only deactivation of a SeoXTools domain binding; the customer can then activate the replacement domain.
- `POST /v1/admin/licenses/revoke`: vendor-admin-only license revocation.
- `POST /v1/admin/releases/publish`: vendor-admin-only signed release manifest publication.
- `GET /v1/releases/latest?channel=stable`: latest signed manifest.

## Deployment

1. Configure a dedicated MySQL database and import `schema.sql`.
2. Serve `public/index.php` through a PHP 8.2+ HTTPS virtual host; set document root to `public`.
3. Configure environment variables in the host secret manager, not in the repository:
   - `VENDOR_DB_DSN`, `VENDOR_DB_USER`, `VENDOR_DB_PASSWORD`
   - `ENVATO_ITEM_ID` (the real AAF CodeCanyon item ID)
   - `ENVATO_PERSONAL_TOKEN` (private author personal token with sale lookup permission)
   - `AAF_LICENSE_SIGNING_SECRET` (base64 Ed25519 secret key, 64 bytes)
   - `AAF_VENDOR_ADMIN_TOKEN` (random 32+ byte secret for API administration)
   - `AAF_VENDOR_ADMIN_PASSWORD_HASH` (PHP `password_hash()` output for the separate web dashboard)
   - `AAF_LICENSE_HASH_KEY` (independent random 32+ byte HMAC key)
4. Derive the matching public key with PHP Sodium and configure that base64 public key as `AAF_LICENSE_PUBLIC_KEY` in buyer build configuration.
5. Restrict admin endpoints at the network layer where possible; rotate admin and Envato credentials; enable HTTPS and server-side request logging with purchase codes redacted.
6. Set up scheduled cleanup for old rate-limit buckets and routine database backups.

Generate keys on a trusted vendor machine:

```php
<?php
$keypair = sodium_crypto_sign_keypair();
echo "PUBLIC=" . base64_encode(sodium_crypto_sign_publickey($keypair)) . PHP_EOL;
echo "SECRET=" . base64_encode(sodium_crypto_sign_secretkey($keypair)) . PHP_EOL;
```

The Envato token, private signing key, admin token and HMAC key must not be committed or placed in buyer packages. The vendor service stores only an HMAC of the purchase code and its last four characters, not the complete purchase code.

## Release signing

The publish endpoint signs canonical JSON containing product, version, channel, HTTPS package URL, SHA-256, PHP minimum, publication time and release notes. A buyer updater must verify the detached signature and package SHA-256 before extracting anything. The manifest endpoint alone does not install updates; a hardened buyer-side updater with backup, path traversal/symlink rejection, compatibility checks, maintenance mode, migration handling and rollback is required before enabling one-click updates.

## Limitations

The separate `/admin` vendor control center provides password-authenticated license listing, revocation, binding transfer, and signed release publishing. Protect it with HTTPS, a strong password hash, network restrictions where possible, and routine security updates. It shows only the last four purchase-code characters; full purchase codes are never stored. A transfer should be an audited vendor-admin operation that revokes the old binding before activating the new one; do not allow buyer-side domain changes to silently bypass binding.


Buyer cron schedule (in addition to daily license refresh and analytics cleanup):

- Daily: `php /absolute/path/to/aaf/scripts/check-updates.php` — verifies the vendor's signed stable release manifest and writes a small private status cache. The buyer dashboard displays an update notice when a newer release is available. The license page can stage and hash-verify the package; applying it remains intentionally disabled until rollback-safe deployment is complete.


## Unified owner and dual-channel entitlements

The buyer application verifies signed entitlements locally with the public Ed25519 key. The private signing key remains in the vendor secret manager. Envato purchase verification remains server-side through the official author sale endpoint, with the returned `item.id` compared to `ENVATO_ITEM_ID`. Handle HTTP 429 and temporary upstream failures as retryable; do not interpret them as invalid purchases.

### Publisher-only owner token

The owner-token issuer is a CLI-only script and must remain on a publisher-controlled machine:

```sh
AAF_LICENSE_SIGNING_SECRET='<base64 Ed25519 secret key>' \
  php vendor-service/bin/issue-owner-token.php --domain=demo.seoxtools.com --ttl-days=30
```

It prints a JSON object containing `token`, `signature`, and `claims`. The token is domain-specific and expires after the requested number of days (1–365). It does not create or modify a customer license row. Do not pass the private key as a command-line argument because process listings and shell history may expose arguments; supply it through a protected environment/secret manager instead.

### Dual-channel database migration

For a fresh vendor database, import the updated `schema.sql`. Existing deployments must apply `migrations/001-dual-channel-licenses.sql` during a maintenance window and back up the database first. The `vendor_license_activations` table is intended to hold per-domain activations for SeoXTools plans; the legacy CodeCanyon activation remains one installation/domain per purchase unless a separately audited transfer is performed.

### Authorization modes and release readiness

The buyer application supports three authorization paths: strict loopback-only local development, publisher-signed offline owner entitlements, and signed customer entitlements issued through either CodeCanyon or direct SeoXTools keys. The installer accepts the complete owner-token JSON locally; it never sends owner tokens to the customer activation API or creates customer license rows. The admin license page identifies the active authorization channel. Owner entitlements are offline and are not refreshed through the customer heartbeat endpoint.

CI covers PHP syntax, the main and Phase 2 regression suites, database migration integration on MariaDB/MySQL, and browser-level installation/navigation checks. Keep this branch unreleased until the complete workflow is green and the vendor service has been deployed with real secrets, the correct Envato item ID, and a verified backup/migration plan.


### Issuing direct SeoXTools customer licenses

Run the following only on the protected vendor host after applying the dual-channel schema migration. The generated plaintext key is displayed once; only its HMAC is stored:

```sh
php vendor-service/bin/issue-seoxtools-license.php --max-domains=3 --buyer="Customer reference"
```

The buyer enters the resulting `SXT-...` key in the AAF installer. The API checks the key hash, active/revoked status, and `plan_max_domains`. Vendor administrators can deactivate a domain binding with `POST /v1/admin/licenses/deactivate` (Bearer vendor admin token; JSON fields `license_id` and `domain`). The transfer route uses the same audited deactivation operation; the customer then activates the new domain.
