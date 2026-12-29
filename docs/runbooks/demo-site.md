# Runbook: demo site (seed content + demo mode)

The public portfolio demo of the theme: 3 fictional locations, 4 landing pages and a demo guide as the front page. Content comes from `seed/seed.php`; the public site runs in demo mode.

## Content

Every LP has the sections hero (headline + transit map, no photo), tour_form, pricing, faq, getting_here (photo + departures board), closing. The map draws each location's own transit: Toronto rail + streetcar + parking, Vancouver rail + bike (no street route), Calgary bus + parking (no rail).

| Page | Location | Variant | Shows |
| --- | --- | --- | --- |
| `/` | — | — | Demo guide for reviewers: what each LP demonstrates, how to check the dataLayer in the console |
| `/toronto-king-west/` | FlexDesk King West, Toronto | A (location-led headline) | Lead form → `generate_lead` |
| `/toronto-king-west-b/` | same | B (price-led headline) | A/B test: `experiment_id` `kw-hero-headline-2026-12`, `lp_variant` |
| `/vancouver-gastown/` | FlexDesk Gastown, Vancouver | A | Calendly → `book_tour` (form if `CALENDLY_URL` is unset) |
| `/calgary-beltline/` | FlexDesk Beltline, Calgary | A | One `location` post shared by every page for that space |
| `/toronto-king-west-elementor/` | same | `elementor` (form field only) | Variant B rebuilt in Elementor (not seeded: `scripts/elementor-variant.php`). The guide on `/` links it once it exists. Its dataLayer context is `page_type: page`, `lp_variant: null`, so GA4 events do not carry `elementor` (see `elementor-variant.md`) |

Decisions (2026-11-27): Calgary instead of Montréal (a Québec page would need French; see `client-onboarding.md`); no fabricated reviews (facts, amenities and the offer only); the B variant changes one variable (headline); phone numbers use the 555-01xx range reserved for fiction.

## Seed

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
CALENDLY_URL=https://calendly.com/<you>/<event> LOOM_URL=https://www.loom.com/share/<id> \
  wp eval-file seed/seed.php           # create or update
wp eval-file seed/seed.php reset       # delete only seeded items
wp eval-file seed/seed.php force       # required on a "production" environment
```

- **Idempotent:** every item has post meta `_flexdesk_seed = <key>`. Reruns update in place. Images are reimported only when the file changes.
- **Safe:** refuses `production` without `force`; `reset` deletes only `_flexdesk_seed` items (verified: a non-seeded page survived); `defined('WP_CLI') || exit` stops it over HTTP (verified: empty response).
- **Images:** `seed/images/{toronto,vancouver,calgary}.webp`. Missing files get a generated 1600×900 placeholder. To replace: add the photo, run the seed again, fill in `seed/CREDITS.md`.
- **Also:** trashes WordPress's "Hello world!" post and "Sample Page", and sets the demo guide as the front page.
- **No `declare(strict_types=1)`** in the seed: `wp eval-file` runs it through `eval()`, where the declare must be the very first statement and fails.

Photo brief: landscape, at least 1600×900, bright natural light, people working; no visible logos or text; no close-up recognizable faces (Unsplash does not guarantee model releases).

## Demo mode

`define('FLEXDESK_DEMO_MODE', true);` in `wp-config.php` (`inc/demo.php`). One switch, three effects that must never disagree:

1. Notice bar on every page. Two versions, chosen by `has_action('flexdesk/demo_lead_created')`:
   - No demo webhook: "Portfolio demo: FlexDesk is a fictional brand. Forms do not store your details. On the Vancouver page, your name and email then prefill a real Calendly booking with the developer."
   - Demo webhook attached (2026-11-30): "… Do not enter real details: the form writes them to a demo spreadsheet that the developer can read. …" The notice must match what the form does.
2. `noindex, nofollow` on every page (`wp_robots`).
3. Lead endpoint: no email, no `flexdesk/lead_created` (CRM), no `em_hash` (a hashed email is still personal data). `event_id` is returned, so `generate_lead` still fires. The one exception is the action `flexdesk/demo_lead_created`: the `flexdesk-zapier-sync` mu-plugin hooks it when `FLEXDESK_ZAPIER_WEBHOOK` is set, so a public demo can fill a demo-only Google Sheet through Zapier. The visitor sees the server's demo message.

Verified 2026-11-27 with a real (unmocked) browser submission:

| | Demo on | Demo off |
| --- | --- | --- |
| Notice | shown | none |
| robots meta | `noindex, nofollow` | indexable |
| Server response | `event_id`, `demo: true`, no `em_hash` | `event_id`, `em_hash` |
| `generate_lead` | fires, `user_data: {}` | fires, `user_data.sha256_email_address` set |
| Status text | "Thanks! We'll confirm your tour…" (same as off; the notice says nothing is sent) | "Thanks! We'll confirm your tour…" |

**Gotcha:** after editing `wp-config.php`, PHP OPcache can serve the old config for a few seconds (the first "off" check still showed the notice; 3 s later it was gone). Wait or restart PHP, and on WP Engine also clear the page cache.

## Calendly on the Vancouver page: form first, then schedule (2026-11-28)

Seeded with `CALENDLY_URL=https://calendly.com/<you>/<event>` (local and public demo).

**First version (replaced the same day):** the Calendly widget was embedded straight into the page. It looked wrong on an Ads landing page: "30 Minute Meeting" and "web conferencing" on an in-person tour, the developer's name, a 700px white box in the dark design, and a visitor had to pick a time before giving any details, so no lead was captured.

**Now (common practice for paid-traffic pages):**

1. The Vancouver page shows the same lead form as every LP (note: "Step 1 of 2: tell us who is coming. Step 2: pick a time.").
2. On server success `generate_lead` fires (the primary Ads conversion), then `tracking.js` hides the form, shows `.tour-schedule`, moves the section to its own full-width row (`lp-tour--calendly`; the docked ticket is ~300px, Calendly needs 320px) and scrolls to it.
3. Calendly's script loads only now, and the inline widget opens with name and email prefilled. A booking fires `book_tour` (secondary conversion).
4. Calendly blocked (ad blocker): the "Calendar not loading? Pick a time on Calendly" link opens the same prefilled URL.

Why two steps: the lead counts even if no time is booked (sales can follow up), two conversions show the funnel, and no third-party script runs before the visitor acts (LCP, consent).

**Why the two steps still feel like entering the same details twice (2026-11-30):** Calendly always shows name and email, prefilled. A direct embed would remove that, but it brings back the first version's problems and adds one: Calendly accepts `utm_*` parameters but not a `gclid`, so a booking made without our form carries no click ID and cannot go into the offline-conversion CSV (`docs/runbooks/offline-conversion-export.md`). Decision: keep two steps and say so on the page ("Step 1 of 2" above the form, "Step 2 of 2: pick a time. Your details are already filled in." above the calendar). No controlled test of the two layouts was found; an A/B test on real traffic would settle it.

Found while building it:

- **Calendly's `prefill` option did not reach the iframe**: the iframe `src` had no `name` / `email`. Prefill now goes through URL parameters, Calendly's documented method.
- **`URLSearchParams` broke the name**: it encodes a space as `+`, and Calendly showed `Demo+Visitor`. `encodeURIComponent` (`%20`) fixed it. Checked on the real iframe, not only on the stub.
- **The scroll after step 1 hid the title (found 2026-11-30):** `openSchedule` scrolled to the calendar block, so the status line sat at the top edge of the screen and the ticket title ("See the space in person") was above it, out of view (title at -80 px at 1440x900; same at 1280x720, 768 and 375 wide). It now scrolls to the whole `.ticket` with `scroll-margin-top: 16px` (title at 39 to 65 px, calendar starting at 127 to 235 px, at all four widths). Step 1's note is hidden once the calendar is open (`.lp-tour--calendly .ticket__lede`), because "Step 1 of 2" would contradict step 2.
- `hide_event_type_details=1` hides the account name and event title block: the page already says what the tour is.

Also:

- **Real bookings:** anyone can book time with the developer from the public demo. Accepted on purpose; the demo notice says the name and email prefill a real Calendly booking.
- **Calendly's own cookie banner** appears inside its iframe. It is Calendly's consent for its own domain; the theme cannot and should not control it.
- **Tests:** "after a lead, Calendly opens prefilled" (Calendly script stubbed: checks no Calendly request before the submit, form hidden, schedule shown, `name` / `email` / `hide_event_type_details` in the URL, one `generate_lead`) and "book_tour fires on a Calendly booking, and only from calendly.com" (simulated `MessageEvent`). Both skip on pages without Calendly.
- Calendly settings worth changing before sharing: event location "In-person meeting" at the space's address.

## QA on the seeded pages (2026-11-27)

- `npm run qa` on `/toronto-king-west/` and `/calgary-beltline/`: 6/6 each. First run of the tracking suite on real landing pages.
- Every LP: hero `loading="eager"` + `fetchpriority="high"`, 3 plans, 4 FAQ items, form, `LocalBusiness` JSON-LD with image; B variant pushes `lp_variant: "b"`.
- **Real photos** (Unsplash, credits in `seed/CREDITS.md`): originals 2.7–8.2 MB, converted to 1600×900 WebP at 132–196 KB (center crop to 16:9; the portrait Vancouver photo keeps the clock tower in frame). The rerun replaced the placeholders automatically (`imported … (photo)`).
- **Caught in review:** the downloaded Toronto and Calgary files were labeled the wrong way round (the "toronto" file showed the Calgary skyline). Swapped after looking at previews. Lesson: look at images, never trust file names.
- **Lighthouse with real photos** (median of 3, mobile): performance 1.0 on all 4 LPs; LCP 1.1 s (Toronto A/B, Calgary), 1.4 s (Vancouver); CLS 0; TBT 0–40 ms. SEO 0.89 on all: missing meta description (open decision: theme vs SEO plugin). Budget kept at 0.9.

## Not done yet

- Visual regression baselines: wait until the design pass is done, or they all need regenerating.
- Meta description: decide theme output vs SEO plugin (SEO score 0.89 until then).
- Design pass, `header` / `footer` split, `amenities` section.
- ~~Public staging deploy with `FLEXDESK_DEMO_MODE` on~~ Done: Railway (`railway-demo.md`). A real client production image would exclude `seed/`.

## Site icon (favicon)

`inc/icon.php` gives the theme's own icon (`assets/img/site-icon.svg` and four PNG sizes: the ring-and-line mark from the header on the midnight colour) through core's `get_site_icon_url` filter. Core then prints the icon tags in `<head>` and redirects `/favicon.ico` to it; without the filter that redirect lands on the WordPress logo. A Site Icon chosen in wp-admin (Appearance > Customize) still wins. To change the artwork, edit the SVG and export the PNGs again (32, 180, 192, 512 px). Browsers cache favicons for a long time: a hard reload or a private window shows the new one.

