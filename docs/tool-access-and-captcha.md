# Tool access providers

## Premium entitlement

AAF checks premium tool access against the `user_entitlements` table through `AppServicesEntitlementService`.

- Premium tools require an authenticated account.
- The required entitlement key is `tools.premium`.
- Only records with `status = active`, a start time in the past, and no expiry (or a future expiry) grant access.
- Grant and revoke methods are server-side service methods. Never expose them through an unauthenticated route.
- A payment integration must verify its signed webhook/event first, then call `grant()` or `revoke()` with a stable provider name and transaction/subscription reference.
- Do not treat the AAF installation license token as a customer's premium subscription; they are separate entitlements.

Example after a payment provider webhook has been authenticated:

\`\`\`php
$entitlements->grant(
    $userId,
    'tools.premium',
    'your-payment-provider',
    $verifiedSubscriptionReference,
    $periodEndUtc // nullable UTC Y-m-d H:i:s
);
\`\`\`

No checkout page or payment-provider webhook is included in this milestone. Until one is connected, premium access can be granted only by trusted server-side code.

## Cloudflare Turnstile

1. Create a Turnstile widget in the Cloudflare dashboard for the exact site hostname.
2. Set `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in the server environment. Never expose the secret key to the browser or commit real keys.
3. Restart/reload the PHP application so the environment is available.
4. In Admin → Tools Management, enable “Require Cloudflare Turnstile” for the desired tool and save.
5. The public tool form renders the widget. The API verifies `cf-turnstile-response` server-side over HTTPS, checks the expected hostname from `APP_URL`, and fails closed if configuration or verification is unavailable.

The site's Content Security Policy explicitly permits only the Cloudflare Turnstile script, frame, and verification endpoint required by the widget.

## Operational checks

- Use Cloudflare's test keys only in non-production test environments.
- Confirm the site key and secret belong to the same widget and hostname.
- Keep server clock synchronization enabled; provider tokens are short-lived.
- Do not bypass verification for premium or CAPTCHA-protected tools when the provider is unavailable.
- Live provider verification and browser interaction must be tested on the deployed hostname before enabling CAPTCHA in production.
