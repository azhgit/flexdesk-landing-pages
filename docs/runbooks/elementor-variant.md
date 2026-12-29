# Runbook: Elementor variant vs the hand-coded theme

Script: `scripts/elementor-variant.php`. Built and measured 2026-11-30 on the local site, then on the public demo (see "On the public demo"). The page content is in the database, not in Git, so each site needs the script run once.

## What was built

| | Hand-coded (Variant B) | Elementor variant |
| --- | --- | --- |
| URL | `/toronto-king-west-b/` | `/toronto-king-west-elementor/` (page ID 54) |
| Content from | ACF Flexible Content + PHP templates | Elementor 4.4.2 (free), same text, same plans, same FAQ, same photo |
| Template | `page-landing.php` | Elementor Canvas (no theme header) |
| Hero map | inline SVG from `transit-map.php` | the same SVG in an Elementor **HTML widget** |
| Tour form | theme markup, `tracking.js`, REST `flexdesk/v1/lead` | the same markup in an Elementor **HTML widget**; hidden `lp_variant` is `elementor` so a lead is traceable |
| Everything else | theme CSS | native widgets: heading, text editor, button, image, accordion |

Why HTML widgets: Elementor free has no form widget, and no widget for a custom SVG. A client on free Elementor ends up the same way.

### The red line and the form (found 2026-11-30)

The hand-coded hero docks the ticket against the map: the red line ends on a ring at the top of the ticket (a CSS grid plus a margin formula, `DESIGN.md`). The first Elementor build had a 32px gap and no formula, so the line ended in empty space and the ring was misplaced.

Two fixes were tried:

1. **Dock it** with a hand-written formula in an HTML widget (`calc((34cqw - 20px) * 0.4 - 25px)`, with a container query). It worked: line and ring within 1px at 1200, 1280, 1440 and 1920px. It was also fragile: it depends on the map's `viewBox`, on Elementor's default 10px container padding and on a measured 25px.
2. **Do not dock it** (kept). The ring is hidden, and the line stops outside the form. The line's path runs to x 460 of a 400-wide `viewBox` with `overflow: visible`, about 55px past the map; without help it ends 3px *inside* the form's border (measured). 27px of left padding on the ticket leaves 24px between the line's end and the form (32px at 1100px). Measured at 1100, 1280, 1440 and 1920px.

Why it is not an animation problem: the line's draw-on (`.draw`, `stroke-dashoffset` from 1 to 0 over about 1.1 s) is plain CSS in `main.css`. The SVG is copied into the page and the theme CSS loads on both pages, so it runs on the Elementor page unchanged (sampled: the offset goes 1, 0.47, 0.09, 0.01, 0 on the Elementor page and 1, 0.53, 0.11, 0.02, 0 on the hand-coded one). What a builder does not give you is geometry that depends on another element: that needs hand-written CSS either way.

Measured again after the first change: LCP 804 and 1856 ms, transfer 120 and 304 KB, requests 14 and 38, TBT 0 on both. The second change is CSS only (one `<style>` block, a few bytes), so the tables below stand.

The script uses Elementor's own Document API, so the page opens in the editor. **Not verified:** open `wp-admin/post.php?post=54&action=elementor` and check that the editor loads and a heading can be changed.

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
wp eval-file scripts/elementor-variant.php          # create or update
wp eval-file scripts/elementor-variant.php delete   # remove
```

## How it was measured

`lhci collect --numberOfRuns=5` per page with `lighthouserc.cjs` settings: mobile emulation, throttling, hit endpoints blocked (no data to GA4 / Ads). The same machine, one after the other. Medians below; min-max in brackets. Measured again after the first ticket CSS change (see the section above): numbers unchanged, so the tables below stand.

Two setups, because GTM (loaded on both pages) hides the difference:

### A. GTM blocked: theme against Elementor only

| Metric | Hand-coded | Elementor |
| --- | --- | --- |
| Performance score | 100 (94-100) | 98 (98-99) |
| LCP | **810 ms** (803-831) | **1853 ms** (1626-1855) |
| FCP | 810 ms | 1853 ms |
| CLS | 0 | 0 |
| TBT | 0 ms | 0 ms |
| Transfer | **120 KB** | **304 KB** |
| Requests | 14 | 38 |
| JavaScript | 6 KB, 4 files | 117 KB, 14 files |
| CSS | 7 KB, 1 file | 26 KB, 13 files |

### B. GTM loaded (as on a real LP)

| Metric | Hand-coded | Elementor |
| --- | --- | --- |
| Performance score | 87 (67-93) | 97 (93-98) |
| LCP | 858 ms | 1855 ms |
| TBT | 513 ms (330-5491) | 154 ms (94-288) |
| Transfer | 460 KB | 643 KB |
| Requests | 18 | 42 |

## How to read it

1. **The hypothesis held on weight and first paint.** Elementor sends 2.5 times the bytes, about 2.7 times the requests, 19 times the JavaScript and 13 CSS files instead of 1. First paint and LCP are about 2.3 times slower (still inside Google's 2.5 s "good" limit for LCP).
2. **CLS is 0 on both** and TBT is 0 on both without GTM. Elementor did not hurt layout stability or main-thread time on this page.
3. **The score in setup B points the other way, and it is a measurement effect, not a faster page.** TBT counts long tasks only *after* first paint. The hand-coded page paints at about 0.85 s, so GTM's script work lands after the paint and counts (TBT 330-943 ms). The Elementor page paints at about 1.8 s, so most of GTM's work happens before the paint and is not counted (TBT 94-288 ms). The TBT score weight (30%) then outweighs the LCP gap. This reading comes from the FCP and TBT numbers and the definition of TBT; no trace was recorded to confirm it.
4. **A side finding:** with GTM, the hand-coded page is **above the repo's own TBT budget** (200 ms, `lighthouserc.cjs`) on this local machine, GTM being the cause (it drops to 0 ms when GTM is blocked). This is the open "TBT budget decision". The weekly CI run measures the public demo, not this machine; its TBT numbers were not looked at here, so do not assume the local number is the demo's number.
5. One run in setup B had TBT 5491 ms (a local outlier, not repeated). Medians are used for this reason.

## Limits of this comparison

- **Local machine, 5 runs per setup,** not field data. Use the numbers as a relative comparison; do not quote them as the speed of a production site.
- **Elementor free,** Canvas template, no Elementor Pro features, no caching or optimisation plugin. A tuned Elementor site (asset optimisation, a cache, fewer widgets) would close part of the gap.
- **Not an equal build.** The map and the form are copied HTML, not native widgets. The ticket is not docked to the line (see above); the form is a little wider than on the hand-coded page and its ring is hidden. The result is close, not pixel-identical.
- The theme CSS (`main.css`) loads on both pages, so the Elementor numbers are "Elementor on top of this theme", not "Elementor alone".
- `is-crawlable` is skipped as in `lighthouserc.cjs`. No SEO or accessibility comparison was made.

## When Elementor is still the right answer

1. The client's marketer edits pages every week and has no developer on call: editing speed beats 1 second of LCP.
2. The page already passes the Core Web Vitals "good" limits (it does here: LCP 1.9 s, CLS 0).
3. For a paid-traffic LP where every 100 ms counts, or when the client already has Elementor but the Ads LP is a single fixed page: hand-code that page and leave the rest in Elementor.
4. Whichever builder, the conversion tracking must be tested the same way (form, `generate_lead`, `event_id`): the form here is shared markup, so `tracking.js` works unchanged.

## On the public demo

The Elementor plugin and `scripts/elementor-variant.php` ship in the image (`deploy/Dockerfile`: `ELEMENTOR_VERSION`; `.dockerignore` lets only that one script through). The page itself lives in the database, so it exists only after these steps (once, after a deploy):

```bash
railway ssh --service wordpress -- wp --allow-root plugin activate elementor
railway ssh --service wordpress -- wp --allow-root eval-file wp-content/themes/flexdesk/scripts/elementor-variant.php
railway ssh --service wordpress -- chown -R www-data:www-data /var/www/html/wp-content/uploads
```

Then open `/toronto-king-west-elementor/`. The form sends `lp_variant=elementor` to the server, so the demo Sheet row says `elementor`. GA4 does **not** get a third variant: the page context in the dataLayer comes from the theme's landing page template (`inc/tracking.php`), and an Elementor page is a plain page (`page_type: page`, `lp_variant: null`; checked on the public demo 2026-11-30). To split it in GA4, the theme would have to push the context for this page. The script reads the map and the form from the rendered `/toronto-king-west-b/` page; if it cannot, it stops without creating a page. Rerun is safe (it updates the same page). Remove the page with the script's `delete` argument.

### Bug found on the demo: the form said "Something went wrong" (2026-11-30)

The script sets the hidden field `lp_variant=elementor`, but the REST route `flexdesk/v1/lead` accepted only `a` and `b` (`enum` in `inc/lead-form.php`). The server answered 400 `rest_not_in_enum`, and `tracking.js` shows its generic error for any failure. The page had been checked for markup, tracking context and layout, but **the form was never submitted** (a submit on the live demo writes a Sheet row), so nothing caught it. Fix: `elementor` is now in the allowlist; any other value is still rejected. Verified locally: POST with `elementor` returns 200 with `event_id`; `zzz` returns 400; a browser submit on the Elementor page shows "Thanks!" and pushes `generate_lead`.

Lesson: "the form renders" is not "the form works". Submit once after building a page, then delete the test row.

## Public demo numbers (2026-11-30)

Lighthouse CI, mobile profile, 5 runs each, median (min to max), GTM blocked, on `https://wordpress-production-622fbbd9.up.railway.app` (`/toronto-king-west-b/` against `/toronto-king-west-elementor/`). Run from this Mac, so network time is not a user's.

| Metric | Hand-coded theme | Elementor |
| --- | --- | --- |
| Performance score | 100 (100 to 100) | 98 (98 to 99) |
| LCP | 818 ms (805 to 1032) | 1715 ms (1561 to 1982) |
| CLS | 0.000 (0 to 0.022) | 0.000 |
| TBT | 0 ms | 0 ms |
| Transfer | 113 KB | 310 KB |
| Requests | 13 | 38 |
| JavaScript | 6 KB in 4 files | 116 KB in 14 files |
| CSS | 6 KB in 1 file | 24 KB in 13 files |

Same picture as the local run (LCP 810 against 1853 ms; 120 against 304 KB; 6 against 117 KB of JavaScript), so the comparison holds on the public demo. The Elementor page stays inside Google's "good" LCP limit (2500 ms) at the median, but its slowest run (1982 ms) is closer to it than the theme's. Not measured: GTM loaded (the earlier local finding about TBT timing applies), Safari and Firefox timings, real-user data.

