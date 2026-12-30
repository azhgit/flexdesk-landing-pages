# FlexDesk: landing pages with tested conversion tracking

A WordPress theme for paid-search landing pages, built for a fictional coworking brand with three locations. This is a portfolio project: there is no real client and no real ad spend.

**The problem:** when a conversion event stops firing, the page still looks fine. Nobody notices until the ad reports are wrong. This project treats tracking as behaviour that has to be tested and monitored, like any other feature.

## What it does

- **One theme, many landing pages.** A `location` custom post type holds address, phone, booking URL and transit data. Pages reference a location, so one edit updates every page for that space. Page sections are reorderable field layouts, mapped to templates through an allowlist.
- **Conversions only after server success.** `generate_lead` is pushed to the `dataLayer` after the REST endpoint confirms the lead, once per submission, with an `event_id` for deduplication.
- **Consent first.** Google Consent Mode v2 defaults to denied before any tag loads.
- **No vendor tags in theme code.** The theme pushes semantic events. Google Tag Manager maps them to GA4 and Google Ads.
- **A/B variants** with `experiment_id` and `lp_variant` on every event.

## How a lead flows

```
Ad click (gclid, UTM)
  → first-party cookie (90 days)
  → tour form
  → POST /wp-json/flexdesk/v1/lead   (rate limit → honeypot → validation)
  → event_id returned
  → dataLayer: generate_lead
  → GTM → GA4 / Google Ads
```

On the Vancouver page, a Calendly scheduler opens after the form. Its script loads only at that point, and a booking pushes `book_tour`.

## Design decisions

| Decision | Reason | Trade-off |
| --- | --- | --- |
| No nonce on the public lead endpoint | Landing pages are page-cached. An anonymous nonce expires in 12 to 24 hours, so cached pages would lose leads with a 403. | Abuse is handled by a per-IP rate limit, a honeypot and validation instead. |
| Rate limit keyed on an HMAC of the IP | The raw IP address is never stored. | The counter is not atomic. It controls spam; it is not an exact quota. |
| Staging uses its own GTM environment, and fails closed | A half-configured staging site loads no GTM, so test leads cannot reach production ad data. | One more setting to maintain per environment. |
| Hand-coded page instead of a page builder | The same page rebuilt in Elementor sent 2.5 times the bytes and 19 times the JavaScript ([comparison and its limits](docs/runbooks/elementor-variant.md)). | Editors get less layout freedom. |

## Quality checks

| Check | Tool | When |
| --- | --- | --- |
| Conversion events, double submit, failed submit, layout at 375 / 768 / 1440 px | Playwright ([qa/tracking.spec.ts](qa/tracking.spec.ts)) | Before release; on a schedule when a live site is configured |
| Screenshot regression | Playwright in Docker | Before release |
| Core Web Vitals and SEO budgets | Lighthouse CI | Weekly when a live site is configured |
| Security, i18n and PHP 8.3 compatibility | PHPCS | On PHP changes |
| PHP version, integrity and exposure | [qa/site-health.sh](qa/site-health.sh) | Monthly, run by hand |

The scheduled monitor opens one GitHub issue per failing site ([runbook](docs/runbooks/conversion-monitor.md)). The workflows that test a live site need the `MONITOR_BASE_URL` or `MONITOR_SITES` repository variable, and skip without it.

**What the tests do not cover:** the tracking tests stub the lead endpoint, so no fake leads are created. They verify that the browser pushes the right events, not that the server stores a lead or that GA4 or Google Ads receives it. The Google Ads conversion was checked with a placeholder tag, not a real Ads account.

## Stack

PHP 8.3, WordPress (classic theme), Secure Custom Fields, vanilla JavaScript, Google Tag Manager, GA4, Playwright, Lighthouse CI, GitHub Actions, Docker, Railway.

## Run it locally

You need a WordPress site on PHP 8.3+ (for example [LocalWP](https://localwp.com/)), the Secure Custom Fields plugin, and WP-CLI.

1. Copy this repository to `wp-content/themes/flexdesk`.
2. Install and activate the plugin and the theme.

   ```bash
   wp plugin install secure-custom-fields --activate
   wp theme activate flexdesk
   wp rewrite structure '/%postname%/'
   ```

3. Seed the demo locations and landing pages. The seed also trashes the default "Hello world!" post and "Sample Page", so use a new site.

   ```bash
   wp eval-file wp-content/themes/flexdesk/seed/seed.php
   ```

4. Optional: set `FLEXDESK_GTM_ID` and `FLEXDESK_DEMO_MODE` in `wp-config.php` ([demo mode](docs/runbooks/demo-site.md)).
5. Run the tests from the theme folder.

   ```bash
   npm ci
   npx playwright install chromium
   BASE_URL=https://flexdesk.local LP_PATH=/toronto-king-west/ npm run qa
   ```

## Where to look

| Path | Contents |
| --- | --- |
| [inc/tracking.php](inc/tracking.php) | Consent defaults, page context, GTM loading |
| [assets/js/tracking.js](assets/js/tracking.js) | Attribution capture and events |
| [inc/lead-form.php](inc/lead-form.php) | Lead endpoint and rate limit |
| [docs/runbooks/](docs/runbooks/) | Deploy, go-live, monitoring and client onboarding |
| [docs/audits/sample-tracking-audit.md](docs/audits/sample-tracking-audit.md) | A sample tracking audit for a fictional client |

![A landing page on a desktop screen](qa/__screenshots__/visual.spec.ts/vancouver-gastown-1440.png)
