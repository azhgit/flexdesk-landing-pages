# Runbook: promo banner

Layout `promo_banner` (Flexible Content). Code: `inc/acf.php` (fields), `inc/promo.php` (date rule), `template-parts/sections/promo-banner.php`, `.promo-banner` in `assets/css/main.css`. Tests: `php qa/promo-logic.php` (PHP) and `qa/promo.spec.ts` (browser, fake clock; Playwright project `logic`, part of `npm run qa`, not run by the conversion monitor).

## Add one

1. wp-admin → Pages → edit a landing page → Sections → Add section → **Promo banner**.
2. Move it to the **top**, above Hero. Never between Hero and Tour form (the ticket docks beside the hero).
3. Fill: offer text (max 90 characters), link label, link (a full `https://…` address, a path like `/book/`, or `#tour` to scroll to the form; empty = no link), start date, end date.
4. Update. Open the page.

## Dates

| Start | End | Result |
| --- | --- | --- |
| empty | empty | always shown |
| set | empty | shown from the start date, never ends |
| empty | set | shown until the end date |
| set | set | shown between them |

- Both days are **inclusive**: the banner is still shown on its end date.
- "Today" is the **site time zone** (Settings → General), through `wp_date()`. `date()` is not used: WordPress forces PHP to UTC, so a promo ending 12/31 would vanish on the evening of 12/30 in Toronto.
- A malformed date hides the banner (cheaper than showing an expired promo). The date picker always writes `Y-m-d`.
- Outside the dates the section prints nothing: no empty box, no `<aside>`.

## Cache: the banner is removed in the browser after its end date

The date check runs **when WordPress builds the page**. A full-page cache (host cache, WP Rocket, Cloudflare APO) keeps that HTML, so the banner would stay after the end date until the cache expires.

Fix (built 2026-11-30): a banner with an end date prints `data-promo-until="<Unix time>"` and loads `assets/js/promo.js`. The Unix time is the start of the day **after** the end date in the **site time zone** (`flexdesk_promo_until()`, `DateTimeImmutable` + `wp_timezone()`). When the visitor's clock reaches it, the script removes the banner. A Unix time has no time zone, so the visitor's own time zone does not matter, and a day with a clock change is handled (the 23-hour day is a test case).

| Case | Result |
| --- | --- |
| Cached page, end date passed | banner removed by `promo.js` (the hero moves back up) |
| No cache | the server does not print the banner at all |
| No end date | no attribute, no script, never removed |
| Visitor's clock is wrong | the banner follows that clock (acceptable for a promo; it is not a security check) |
| JavaScript off | the cached banner stays until the cache expires |

**Still not covered: a banner that has not started yet.** A cached page built before the start date has no banner, so the banner appears only when the cache refreshes. For a launch on a fixed date, purge the cache that morning. The same limit applies to a banner **added** to a page after the page was cached.

**Layout shift:** removing the banner moves the hero up by about 42 px. It happens only on cached pages after the end date, once.

## Layout rules

- Wide screens (≥ 1024 px): `.lp-main` is a grid. The banner takes row 1 (`grid-row: 1`), and the hero and the ticket move to row 2 together (`:has(> .promo-banner)`), so the ticket's `margin-top` formula still holds. Without that rule the `<aside>` landed in column 1 below the hero (found in the first browser check).
- The hero has `min-height: calc(100svh - 120px)`: with a banner, the form is about 42 px lower. On a short laptop screen the button can fall below the fold.
- Colour: scarlet (the action ink in `DESIGN.md`), white text.

## Tests and evidence (2026-11-30)

- `php qa/promo-logic.php`: 17 cases. 10 for the date rule (first day, last day, day before, day after, empty start, empty end, end before start, two malformed). 7 for `flexdesk_promo_until()` (UTC, Toronto, the day before and the day of the spring clock change, empty, malformed, impossible date). The impossible-date case **found a bug**: `createFromFormat()` rolled `2026-02-31` over to March 3. Fixed with a round-trip check.
- `qa/promo.spec.ts`: 5 browser tests with a fake clock (`page.clock`): one second before the end moment the banner stays, at the end moment it is removed, long after it is removed, no end date it stays, a bad attribute never removes it.
- **Time zone, real site, 2026-11-30 01:50 UTC = 2026-11-29 20:50 in Toronto.** Site time zone set to `America/Toronto` (local only, restored afterwards): end date 2026-11-29 → shown; start date 2026-11-30 → hidden; end date 2026-11-28 → hidden. After restoring UTC, end date 2026-11-29 → hidden. With `date()` (UTC) the first two would have been the other way round.
- **Stale cache, simulated:** the HTML of a page with an active banner (end 2026-12-01) was saved, the page restored (no banner on the server), and the saved HTML served again with a fake clock. At 2026-12-01 12:00 UTC: banner in the DOM, hero top 113 px. At 2026-12-02 00:00:01 UTC: banner removed, hero top 71 px.
- Local browser check on `/calgary-beltline/` with real ACF data (active, expired, future, no dates, end = today, start = today), screenshots at 375 and 1440 px, `npm run qa`: see the earlier run; the pages were restored each time.
- Not tested: a real caching plugin or CDN (the simulation replays saved HTML), a visitor with JavaScript off, visual baselines with a banner (no seeded page has one).

## Bug found by the editor (2026-11-30), and why the tests missed it

The Link field was first an ACF `url` field. ACF's `url` type accepts only full addresses (`https://…`), so `#tour` and `/book/` failed with "Value must be a valid URL" and the editor could not save the page. My browser checks wrote the data with `update_field()` from a script, which **skips the editor's validation**, so they passed.

Fix: the field is a `text` field. The template runs `esc_url()` once: it keeps `#tour` and `/paths/`, and returns an empty string for `javascript:` and similar, in which case no link is printed. Checked with `acf_validate_value()` (the same call the editor uses) and with the rendered HTML:

| Value | Editor validation | Rendered link |
| --- | --- | --- |
| `#tour` | ok | `href="#tour"` |
| `/book/` | ok | `href="/book/"` |
| `https://example.com/promo` | ok | `href="https://example.com/promo"` |
| `javascript:alert(1)` | ok | no link printed |

Lesson: when a field has rules, test it through the editor path (`acf_validate_value()`, or a real save in wp-admin), not only by writing data around it.

## Not built (decide with the client)

- Start-date refresh for cached pages (see above).
- Tracking: GA4 has recommended events `view_promotion` and `select_promotion`. They would go in `assets/js/tracking.js`.
- A banner on every LP at once (one place to edit): today it is per page.
