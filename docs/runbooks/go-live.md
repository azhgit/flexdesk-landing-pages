# Runbook: domain go-live (staging → production on WP Engine)

Script: `qa/golive-check.sh`. Use this runbook for every client launch and every DNS change.

## T-7 days: prepare

1. Export the current DNS zone (screenshot or zone file) and save it in the client folder. It is the rollback plan.
2. List every record that is **not** the website: `MX`, `TXT` (SPF, DKIM, DMARC, Google / Microsoft verification), `CNAME` for email or other tools. These must survive the move.
3. Lower the TTL of the records that will change (`A` on the apex, `CNAME` on `www`) to 300 seconds. TTL is how long resolvers cache a record. A low TTL makes the switch fast and the rollback fast.
4. Confirm who controls DNS (registrar, Cloudflare, client's IT) and that you have access, or a named person who will make the change at launch time.
5. Decide the primary host: `example.com` or `www.example.com`. Every other variant 301-redirects to it.

## T-1 day: staging sign-off

1. Run the QA suite on staging:
   - `npm run qa` (tracking + layout)
   - `npm run qa:visual` (screenshots)
   - `npm run qa:perf` (Core Web Vitals)
2. Submit the real form once on staging with GTM Preview open. Confirm `generate_lead` reaches the **staging** GTM environment, not live.
3. Get client approval in writing.

## Launch day

1. Copy staging → production in the WP Engine portal. WP Engine runs the URL search-replace. When you move a site by hand, use `wp search-replace 'https://staging.example.com' 'https://example.com' --skip-columns=guid`. A plain SQL `REPLACE()` breaks PHP serialized data, because serialized strings store their length.
2. Add both domains (`example.com`, `www.example.com`) in WP Engine and set the primary.
3. Change DNS to the values the WP Engine portal shows for this install (apex `A` record, `www` `CNAME`). Copy them from the portal, not from an old client.
4. Wait for DNS to resolve to WP Engine, then issue the SSL certificate in WP Engine. Let's Encrypt validates over HTTP, so it fails until DNS points at the host.
5. Turn on "Force HTTPS" / the redirect to the primary host.
6. In WordPress: Settings → Reading → **uncheck** "Discourage search engines". Staging has it on; production must not.
7. Set `FLEXDESK_GTM_ID` (and the live GTM environment) in production `wp-config.php`.
8. Run the check:

   ```bash
   cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
   EXPECT_GTM=GTM-XXXXXXX qa/golive-check.sh example.com
   ```

   Exit code 0 = all checks passed. Fix every `FAIL` before you tell the client the site is live.
9. Point the monitors at production: set the repo variables `MONITOR_BASE_URL` and `MONITOR_LP_PATHS`, then run the Conversion monitor workflow once.

## T+1 day

1. GA4 Realtime / DebugView: pageviews and `generate_lead` arrive with `location_id` and `lp_variant`.
2. Google Ads → Goals → Conversions: status is "Recording conversions", not "No recent conversions".
3. Google Search Console: add the property, submit the sitemap.
4. Raise the DNS TTL back to its normal value (3600 or more).
5. Send email to the client's domain and confirm it arrives (proves `MX` survived).

## Rollback

Restore the DNS records from the T-7 export. Because the TTL is 300, most visitors return to the old host within minutes. Keep the old host running until T+7.

## What `golive-check.sh` checks

| Section | Check | Catches |
| --- | --- | --- |
| DNS | apex and `www` resolve; `MX` present (Null MX accepted) | Missing `www` record; email broken by the DNS move |
| Redirects | every `http`/`https` × apex/`www` variant 301s to the primary URL | Duplicate content; 302 instead of 301; extra hops (WARN) |
| SSL | cert valid > 14 days; SAN covers apex and `www` (wildcards handled) | Cert issued for one host only |
| Indexing | no `noindex` meta or `X-Robots-Tag`; `robots.txt` not `Disallow: /` | "Discourage search engines" left on from staging |
| Tracking | GTM present; matches `EXPECT_GTM`; no `gtm_auth` / `gtm_preview` | Staging container or staging environment on production |

Verified 2026-11-27 against `example.com` (exit 1: no HTTPS redirect, no GTM) and `wordpress.org` (exit 0, one WARN for a 2-hop `www` redirect). Those runs found and fixed 3 script bugs: wildcard SAN not matched, Null MX (`0 .`) reported as email, 2-hop redirects reported as FAIL.

## GTM environments (staging vs. production)

One GTM container, two environments. Staging loads the staging environment, so you can publish and test a GTM change there before it reaches real traffic.

`wp-config.php` on **staging** (values from GTM → Admin → Environments → staging → Get snippet):

```php
define('FLEXDESK_GTM_ID', 'GTM-XXXXXXX');
define('FLEXDESK_GTM_AUTH', 'aBc123_xyz');
define('FLEXDESK_GTM_PREVIEW', 'env-5');
```

`wp-config.php` on **production**: `FLEXDESK_GTM_ID` only. No `AUTH` / `PREVIEW` = the Live environment. `qa/golive-check.sh` fails if production HTML contains `gtm_auth` or `gtm_preview`.

`flexdesk_gtm_config()` in `inc/tracking.php` **fails closed**: if `AUTH` / `PREVIEW` are half set or invalid, GTM does not load at all and an error is logged. Falling back to Live would send staging test leads to production GA4 and Google Ads.

Verified 2026-11-27 (6 scenarios, snippet executed in Node with a stub DOM):

| Config | `gtm.js` URL |
| --- | --- |
| none | not loaded |
| ID only | `…gtm.js?id=GTM-ABC1234` |
| ID + AUTH + PREVIEW | `…gtm.js?id=GTM-ABC1234&gtm_auth=aBc123_xyz&gtm_preview=env-5&gtm_cookies_win=x` (noscript has the same, `&` as `&#038;`) |
| AUTH without PREVIEW | not loaded, error logged |
| `env-5"><script>…` in PREVIEW | not loaded, error logged |
| invalid ID (`GTM-abc');alert(1);//`) | not loaded |
