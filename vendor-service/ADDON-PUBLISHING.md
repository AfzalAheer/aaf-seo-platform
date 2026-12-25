# AddonsAF publisher package signing

This guide is for the trusted AAF publisher environment only. It is not a buyer-side setup guide.

## Trust boundary

- The Ed25519 private key is publisher-only. Keep it in a secret manager or protected signing host; never commit it, place it in a buyer package, or send it to customers.
- Buyer installations receive only the matching base64-encoded public key through `AAF_ADDON_PUBLIC_KEY`.
- A valid signature establishes publisher authenticity and file integrity. It does not sandbox PHP. Add-on providers and PHP migrations execute with the buyer application's privileges.
- The current implementation supports one configured publisher public key. Key IDs, overlapping key rotation, revocation lists, and compromise recovery are not yet implemented.

## Create a publisher keypair

Generate the keypair once on a trusted publisher machine with PHP Sodium:

```sh
php -r '$kp=sodium_crypto_sign_keypair(); echo "PUBLIC=".base64_encode(sodium_crypto_sign_publickey($kp)).PHP_EOL; echo "SECRET=".base64_encode(sodium_crypto_sign_secretkey($kp)).PHP_EOL;'
```

Store the secret output in the publisher secret manager as `AAF_ADDON_SIGNING_SECRET`. Configure the public output as `AAF_ADDON_PUBLIC_KEY` in the buyer build/runtime configuration. Do not paste either value into source control, issues, pull requests, chat, or logs. Back up the private key securely; losing it prevents signing future packages accepted by installations pinned to that public key.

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

Before an active provider is included, `AddonProviderLoader` verifies the installed `addon.json` against `AAF_ADDON_PUBLIC_KEY` and hashes the installed files. The signed file set must match the installed regular-file set exactly; runtime marker files `.active` and `.disabled` and `addon.json` itself are excluded. Missing trust keys, modified/missing/extra files, and symlinks fail closed. This is an integrity gate, not a sandbox, and a filesystem writer with sufficient privileges may still race verification and file inclusion (TOCTOU).

## Current limitations / release gates

1. Only one public key is configured. No seamless rotation or revocation is available yet.
2. No key ID is embedded in the signed manifest yet.
3. The signer is a CLI utility, not yet a controlled build pipeline with approval/signing attestations.
4. Buyer-side provider-load integrity revalidation is implemented in `AddonProviderLoader` through `SignatureVerifier::verifyInstalledDirectory()`. It checks the installed manifest signature, hashes, exact regular-file set, and rejects symlinks before provider PHP is included. Activation-time checks outside provider loading and publisher transparency/audit records remain separate work.
5. A signature does not make third-party PHP safe. Review source and permissions before signing.
