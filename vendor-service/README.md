# AAF Vendor Service (separate deployment)

This is the central vendor-side service. Deploy it on a separate HTTPS host and database. It must never be installed inside a buyer's AAF application.

## Endpoints

- `GET /health`: minimal health status.
- `POST /v1/licenses/verify`: calls Envato's official author sale lookup, validates the returned item ID, prevents one purchase from being activated on multiple installation/domain pairs, and returns a 30-day Ed25519-signed entitlement.
- `POST /v1/licenses/heartbeat`: renews an entitlement for an already registered installation, unless revoked.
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
