# Canonical Site URL Deployment

The Basic Site Settings page stores the HTTPS and www preferences in the `site` settings group. The public front controller registers `SiteUrlMiddleware`; the middleware reads those persisted values and redirects to the canonical host derived from `APP_URL`.

## Before enabling redirects

1. Set `APP_URL` to the exact public origin, for example `https://example.com`. Do not use a temporary preview hostname.
2. Confirm DNS resolves for the apex domain and, when using www, the www hostname.
3. Install a valid TLS certificate for every hostname that may receive traffic. A redirect cannot repair a missing or invalid certificate.
4. If TLS terminates at a reverse proxy or load balancer, configure `AAF_TRUSTED_PROXIES` as a comma-separated list of exact proxy IP addresses. The application trusts `X-Forwarded-Proto: https` only when `REMOTE_ADDR` exactly matches one of those addresses. Configure the proxy to preserve the public `Host` header; `X-Forwarded-Host` is not trusted. Wildcards and CIDR ranges are not supported; do not list public client IPs.
5. Keep the application environment set to `production` on the live deployment. Local, testing and development environments always bypass automatic canonical redirects, including when a development site is reached over a LAN.

## Deployment verification

After DNS, TLS and proxy configuration are complete, enable the desired preferences in Admin → Basic Settings and save. Then verify:

- An HTTP GET redirects to the HTTPS canonical origin when Prefer HTTPS is enabled.
- A request to the non-canonical hostname redirects to the selected www/apex hostname.
- Redirects preserve the request path and query string.
- POST requests use HTTP 308 so the method and body are preserved.
- A request already using the canonical scheme and hostname returns the page without another redirect.
- With both preferences disabled, the middleware does not redirect.
- Following redirects does not produce a loop.

Example read-only checks (replace the host and path with the deployment's real values):

```sh
curl -sS -o /dev/null -D - 'http://example.com/tools?q=canonical-check'
curl -sS -o /dev/null -D - 'https://example.com/tools?q=canonical-check'
curl -sS -o /dev/null -D - 'https://www.example.com/tools?q=canonical-check'
curl -sS -o /dev/null -D - -X POST --data 'probe=1' 'http://example.com/'
```

Check the `Location` and status headers against the selected canonical origin. Test the final HTTPS URL directly as well; the application middleware does not provision certificates, alter DNS, or configure the proxy.

## Automated coverage

The PHP regression suite exercises the actual middleware with a persisted settings table and request objects. It verifies GET 301, POST 308, canonical pass-through, query preservation, local bypass, trusted/untrusted forwarded-protocol handling and malformed Host rejection. MySQL and MariaDB migration jobs independently verify database compatibility. These tests do not replace the live DNS/TLS checks above.
