# AddonsAF publisher package signing

This guide is for the trusted AAF publisher environment only. It is not a buyer-side setup guide.

## Trust boundary

- The Ed25519 private key is publisher-only. Keep it in a secret manager or protected signing host; never commit it, place it in a buyer package, or send it to customers.
- Buyer installations receive only base64-encoded public keys through `AAF_ADDON_TRUSTED_KEYS`, a JSON object keyed by stable key ID. The old `AAF_ADDON_PUBLIC_KEY` setting remains supported as the `legacy` key for existing packages.
- A valid signature establishes publisher authenticity and file integrity. It does not sandbox PHP. Add-on providers and PHP migrations execute with the buyer application's privileges.
- New manifests include a signed `signature_key_id`. The buyer keyring supports overlapping trusted keys and a separate revocation list. Revoked keys fail closed for both package installation and runtime provider loading.

## Create a publisher keypair

Generate the keypair once on a trusted publisher machine with PHP Sodium:

```sh
php -r '$kp=sodium_crypto_sign_keypair(); echo "PUBLIC=".base64_encode(sodium_crypto_sign_publickey($kp)).PHP_EOL; echo "SECRET=".base64_encode(sodium_crypto_sign_secretkey($kp)).PHP_EOL;'
```

Store the secret output in the publisher secret manager as `AAF_ADDON_SIGNING_SECRET`. Configure the public output in the buyer runtime keyring, for example:

```sh
AAF_ADDON_TRUSTED_KEYS='{"publisher-2026-q4":"<base64-public-key>"}'
AAF_ADDON_REVOKED_KEY_IDS=''
```

For existing installations, `AAF_ADDON_PUBLIC_KEY` is still accepted as key ID `legacy`. Do not paste either private or public key material into source control, issues, pull requests, chat, or logs. Back up private keys securely; losing a private key prevents signing future packages for that key ID.

## Prepare the source directory

The add-on source directory must contain a root `addon.json` and the files referenced by its `entry`. Example unsigned manifest:

```json
{
  "slug": "example-addon",
  "name": "Example Add-on",
  "version": "1.0.0",
  "entry": "AddonServiceProvider.php",
  "permissions": ["hooks"]
}
```

The publisher tool generates the complete `files` SHA-256 map and detached Ed25519 `signature`. Do not hand-edit the generated signature or file map. Symlinks and unsafe paths are rejected. Runtime marker files `.active` and `.disabled` are not packaged.

## Build a signed ZIP

Run from the repository root on the publisher host. The output directory must already exist and must be outside the add-on source directory.

```sh
AAF_ADDON_SIGNING_SECRET="$AAF_ADDON_SIGNING_SECRET" \
AAF_ADDON_KEY_ID="publisher-2026-q4" \
  php vendor-service/bin/sign-addon.php \
  /path/to/addon-source \
  /secure/output/example-addon-1.0.0.zip
```

The command prints the slug, number of files, final ZIP SHA-256, and output path. Treat the resulting ZIP as a release artifact. Keep the generated SHA-256 in the release record and transfer the ZIP over a controlled channel.

## Verify before distribution

- Install the exact ZIP in a disposable AAF test installation configured with the corresponding public key.
- Confirm the package is accepted and the expected manifest/entry are present.
- Modify one byte in a copy of the ZIP and confirm the buyer rejects it before extraction.
- Test unsigned package rejection and rollback on an existing add-on.
- Record the source revision, signer key identifier (until key IDs exist, record the public-key fingerprint in the private release record), package SHA-256, CI run, and test result.

## Buyer-side runtime verification

Before an active provider is included, `AddonProviderLoader` verifies the installed `addon.json` against the key selected by its signed `signature_key_id` in `AAF_ADDON_TRUSTED_KEYS` (or the backward-compatible `legacy` key) and hashes the installed files. The signed file set must match the installed regular-file set exactly; runtime marker files `.active` and `.disabled` and `addon.json` itself are excluded. Missing trust keys, modified/missing/extra files, and symlinks fail closed. This is an integrity gate, not a sandbox, and a filesystem writer with sufficient privileges may still race verification and file inclusion (TOCTOU).

## Key rotation and revocation

1. Generate a new Ed25519 keypair on the trusted publisher host and assign a new lowercase key ID (for example `publisher-2027-q1`).
2. Add the new public key to `AAF_ADDON_TRUSTED_KEYS` while retaining the previous key ID. This overlap lets existing packages continue to verify while new packages are signed with the new key.
3. Set `AAF_ADDON_KEY_ID` to the new ID when running the publisher CLI. The ID is included in the canonical signed manifest payload and cannot be changed without invalidating the signature.
4. Install and runtime-test packages signed by the new ID before retiring the old key.
5. To retire a key, add its ID to `AAF_ADDON_REVOKED_KEY_IDS`. To respond to compromise, revoke the affected ID immediately, then re-sign and reinstall trusted packages using a new key. Add-ons signed by a revoked ID will fail closed until replaced.
6. Keep a private release record of key IDs, public-key fingerprints, package hashes, CI runs, and rotation dates. Never store private keys in the buyer repository.

## Current limitations / release gates

1. The signer is a CLI utility, not yet a controlled build pipeline with approval/signing attestations or a transparency log.
2. Revocation is configuration-driven; buyer deployments must receive updated environment configuration to enforce a revocation.
3. Legacy manifests without `signature_key_id` are treated as signed by the `legacy` key. Remove the legacy key only after all required legacy packages have been replaced.
4. Buyer-side activation and provider-load integrity revalidation are implemented in `AddonManager::activate()` and `AddonProviderLoader` through `SignatureVerifier::verifyInstalledDirectory()`. They check the installed manifest signature, hashes, exact regular-file set, and reject symlinks before activation or provider PHP inclusion. Filesystem TOCTOU and code sandboxing remain separate concerns.
5. A signature does not make third-party PHP safe. Review source and permissions before signing.
