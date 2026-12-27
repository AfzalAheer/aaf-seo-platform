# Google Custom Search Configuration

- API keys are encrypted with AES-256-GCM using a key derived from APP_KEY.
- Only the masked final four characters are displayed; the secret is never returned to the browser.
- The connection test uses HTTPS with certificate and hostname verification, a short timeout, and a per-admin rate limit.
- API credentials are entered directly in the admin panel; they must not be pasted into chat or committed to source control.
- A public-facing search experience still requires a product-level route/UI and an approved Google API quota/billing configuration.


## Public search route

- The public `/search` route accepts a bounded phrase, applies a per-IP rate limit and caches sanitized results for five minutes.
- Result URLs must be HTTP or HTTPS without embedded credentials; title and snippet text are stripped and escaped before display.
- The API key remains encrypted at rest and is never returned to the public route or rendered in HTML.
