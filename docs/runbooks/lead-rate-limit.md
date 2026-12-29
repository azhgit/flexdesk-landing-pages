# Runbook: lead form rate limit

Code: `inc/lead-form.php` (`flexdesk_lead_rate_limit()`, `flexdesk_lead_client_ip()`).

## Why

The honeypot field stops bots that do not run JavaScript. A headless browser leaves the hidden field empty, so the server returns 200, and `tracking.js` fires `generate_lead`. Each bot submission then becomes:

- an email to the client and a `flexdesk/lead_created` call (CRM / Zapier),
- a **fake Google Ads conversion**, which pushes Smart Bidding toward the traffic that produced it.

## How it works

1. Every request that passes the nonce check counts as one attempt for its client IP, including honeypot hits and invalid emails.
2. Fixed window: default **5 attempts per IP per hour**.
3. Over the limit: HTTP **429** with `Retry-After` (seconds) and `code: rate_limited`. `tracking.js` treats any non-2xx as `form_error`, so no `generate_lead` and no conversion.
4. The counter is a transient named by `HMAC-SHA256(ip, wp_salt('nonce'))`. The raw IP is never stored (an IP is personal data under PIPEDA / GDPR).

## Configuration (site-specific plugin, not the theme)

```php
// Different limit for one client:
add_filter('flexdesk/lead_rate_limit', fn () => ['max' => 10, 'window' => HOUR_IN_SECONDS]);

// Site behind Cloudflare: use the header Cloudflare sets and the visitor cannot forge.
add_filter('flexdesk/lead_client_ip', fn ($ip) => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip);
```

`X-Forwarded-For` is **not** trusted by default: any client can send it and change it on every request to get a fresh bucket. Only trust a header that your own proxy sets and overwrites. Confirm which header the host (WP Engine) or CDN uses before adding the filter.

## Verification (2026-11-27, local, real HTTP requests)

| # | Request | Result |
| --- | --- | --- |
| 1 | valid | 200, `event_id` |
| 2 | honeypot filled | 200, no `event_id` (not tracked), **counted** |
| 3–5 | valid | 200, `event_id` |
| 6–7 | valid | **429**, `Retry-After: 3600`, `rate_limited` |

Unit checks (WP-CLI): `X-Forwarded-For: 1.2.3.4` ignored (`REMOTE_ADDR` used); a filter returning an invalid IP falls back to the shared `unknown` bucket; IP A blocked on attempt 6 while IP B still passes; filter `max = 2` blocks attempt 3. The stored transient holds only `count` and `reset`; no row contains the IP. PHPCS exit 0.

## Limits and follow-ups

- **Shared IPs.** An office or a mobile carrier (CGNAT) can put many people behind one IP. 5 per hour is low enough to stop floods and high enough for real prospects. If a client reports blocked visitors, raise the limit with the filter.
- **Not atomic.** Parallel requests can read the same count. Fine for spam control. An exact limit needs an atomic counter (`wp_cache_incr` with a persistent object cache).
- **Distributed bots** (many IPs) stay under any per-IP limit. Next layer: Cloudflare Turnstile on the form, verified server-side before `generate_lead` can fire.
- **QA on staging.** More than 5 real test submissions per hour from one office IP get 429. Raise the limit on staging with the filter, or delete the `flexdesk_rl_` transients:
  `wp transient list --search='flexdesk_rl_*' --format=ids | xargs -r wp transient delete`

## No nonce on the lead endpoint (fixed 2026-11-27)

**Problem.** LPs are served from the page cache. The anonymous `wp_rest` nonce printed into the HTML expires after 12–24 h (two 12-hour ticks). A page cached longer than that sent a dead nonce, and every submission failed: lost leads, and nothing in GA4 because the conversion never fired. The conversion monitor mocks the endpoint, so it could not catch this.

**Reproduced** with a nonce computed for 3 ticks (36 h) ago: **403 `rest_cookie_invalid_nonce`**. The 403 comes from WordPress core (`rest_cookie_check_errors`), not from our code: core verifies `X-WP-Nonce` whenever the header is present, even for logged-out visitors. So removing our own check was not enough; the browser must stop sending the header.

**Fix.**

1. `inc/lead-form.php`: `permission_callback` is `__return_true`.
2. `inc/setup.php`: no `nonce` in the localized `FLEXDESK` object.
3. `assets/js/tracking.js`: no `X-WP-Nonce` header.

**Why removing it is safe.** A nonce protects a logged-in user's session from CSRF (a forged request that acts with the victim's privileges). This endpoint uses no session and grants no privilege: a forged cross-site submission equals the attacker submitting directly. A bot can read the nonce from the page anyway. Abuse is handled by the rate limit, the honeypot and validation.

**Verified after the fix:**

| Request | Result |
| --- | --- |
| No nonce (new JS, any cache age) | 200, `event_id` |
| Logged-in admin cookie, no nonce | 200 (core treats it as anonymous) |
| 36 h-old nonce (old cached HTML + old JS) | 403 (expected, see deploy step) |
| 6 counted requests | 5 × 200, then 429 (rate limit still on; core-rejected requests are not counted) |
| Page source | `FLEXDESK = {"leadEndpoint": …}`, no nonce |

**Deploy step: purge the page cache** (WP Engine: Caching → Clear all caches) right after deploying this change. Until then, cached HTML still carries the old JS and a nonce that will expire.
