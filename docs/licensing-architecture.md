# AAF commercial licensing and release architecture

## Security boundary

Buyer installations do not contain an Envato personal token, vendor API secret, or signing private key. The vendor operates a separate HTTPS licensing service. It verifies the submitted CodeCanyon purchase code with Envato's official buyer-purchase verification API, applies the product's license policy, and signs a short-lived entitlement using an Ed25519 private key held only by the vendor.

The buyer package contains only the Ed25519 public key. It verifies the signed entitlement locally before allowing tool execution. A copied purchase code is not sufficient: the signed claims are bound to the product, installation UUID, and normalized domain.

## Buyer installer request

POST JSON to the configured `AAF_LICENSE_API_URL`:

```json
{
  "product_id": "aaf-seo-platform",
  "purchase_code": "<buyer-entered purchase code>",
  "installation_id": "<32 lowercase hex characters>",
  "domain": "buyer.example"
}
```

The endpoint must validate the code server-side with Envato's author sale lookup (`GET https://api.envato.com/v3/market/author/sale?code=...`) using the author's private personal token, then compare the returned item ID with the configured AAF CodeCanyon item ID. It must enforce replay, duplicate-activation, transfer, revocation, rate-limit, and audit policies. Never trust a client-provided purchase status. Envato's official API documentation describes the author sale lookup and personal-token authentication.

## Signed response contract

HTTP 200:

```json
{
  "status": "valid",
  "license_token": "<base64url encoded UTF-8 JSON claims>",
  "signature": "<base64url Ed25519 detached signature over the exact license_token string>"
}
```

Decoded claims:

```json
{
  "status": "valid",
  "product_id": "aaf-seo-platform",
  "license_id": "vendor-generated-id",
  "installation_id": "<same installation UUID>",
  "domain": "buyer.example",
  "iat": 1800000000,
  "exp": 1800600000
}
```

The signature is over the exact token string, not re-serialized JSON. Invalid codes should return a generic 4xx response. Rate limiting should return 429. Temporary outages should return 5xx; the installer must not silently treat an outage as a valid purchase.

## Operational requirements before commercial release

1. Deploy the vendor licensing API over HTTPS and configure `AAF_LICENSE_API_URL`.
2. Generate an Ed25519 key pair offline/on the vendor server. Keep the secret key outside the buyer repository and deployment artifact. Configure the matching base64 public key as `AAF_LICENSE_PUBLIC_KEY` in the build environment.
3. Implement Envato verification and author-side license administration on the vendor server. The private Envato token and signing key must never be returned to buyer installations.
4. Add vendor-side database tables for purchases, license activations, installations, transfers, revocations, release channels, signed update manifests, and audit events.
5. Publish update manifests signed with a separate release-signing key. Buyer updater must verify signatures and archive hashes before extraction, snapshot user data, reject path traversal/symlinks, run migrations transactionally where possible, and provide rollback.
6. Keep buyer analytics private to the buyer. Vendor telemetry should be opt-in and limited to installation ID, product version, PHP/platform compatibility, and update/license status.

## Failure policy

- Invalid, revoked, expired, or domain-mismatched entitlement: block tool execution and show a clear license recovery screen.
- License API timeout/5xx during install: do not activate; preserve entered installer progress and let the buyer retry.
- After activation: the signed token is validated locally, so temporary vendor outages do not immediately disable a legitimate installation. Revalidation and revocation take effect at the next successful refresh/token expiry; define a documented grace policy on the vendor service.
- Never corrupt files, hide errors, or damage a buyer's data as an anti-piracy measure.


## Envato author verification

The vendor service should call the official author endpoint `/v3/market/author/sale` with the purchase code and the vendor's private Bearer token. Accept only a sale whose returned `item.id` equals the configured CodeCanyon item ID for AAF. Keep the token server-side; never put it in buyer `.env`, HTML, JavaScript, or logs. The API call should be rate-limited and its error classes should be mapped separately (invalid purchase, token/permission error, throttling, temporary outage).

## Buyer-side signed update staging

`App\\Services\\SignedUpdateClient` checks the vendor's latest release manifest, verifies its Ed25519 detached signature against the buyer package's public key, checks product/version/PHP compatibility, downloads over verified HTTPS, validates SHA-256, and inspects ZIP entries for traversal, absolute paths, symlinks, excessive file counts and expansion size. It only stages a verified archive in private storage; it does not extract or replace production files.

Do not expose one-click installation until a separate apply phase implements maintenance mode, a complete code+database backup, safe extraction to a new release directory, atomic switch where hosting supports it, migration compatibility, health checks, and automatic rollback. On shared hosting without atomic directory switching, retain a manual-confirmation fallback and never overwrite the active tree before a verified backup.
