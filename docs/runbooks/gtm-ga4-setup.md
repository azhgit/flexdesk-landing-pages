# Runbook: GTM + GA4 setup

Container: `gtm/flexdesk-web-container.json` is the export of live version 5 (2026-11-30). Import it into a new container; do not build tags by hand. Replace `G-WKPBTF0Y28` in `GA4 Measurement ID` for another property.
Principle: the theme pushes semantic events to the dataLayer; GTM maps them to GA4 and Google Ads.

## What the container holds

| Kind | Items |
| --- | --- |
| Tags | `Google Tag - GA4` (Initialization - All Pages; its shared params never reach GA4, see "Fourth miss"), `Conversion Linker` (All Pages), and one `GA4 Event - <name>` per event, each with Event Settings Variable `{{Event Settings - page context}}` |
| Triggers | Custom Event per event. `CE - generate_lead (website form)` also requires `form_id = tour_request`, so a booking portal's own `generate_lead` (Nexudus, OfficeRnD) never counts as a website lead |
| Variables | Data Layer Variables for `event_id`, `form_id`, `lead_type`, `team_size`, `location_id`, `lp_variant`, `experiment_id`, `page_type`, `booking_platform`, `error_message`, `plan_count`; Constant `GA4 Measurement ID`; Google Tag: Event Settings `Event Settings - page context` (`page_type`, `location_id`, `experiment_id`, `lp_variant`); Custom JavaScript `CJS - experiment_id (none default)` (feeds `experiment_id` there) |

| Event | Fires when (assets/js/tracking.js) | GA4 params |
| --- | --- | --- |
| `generate_lead` | server accepted the tour form | `event_id`, `form_id`, `lead_type`, `team_size` |
| `book_tour` | Calendly `event_scheduled` | `event_id`, `booking_platform` |
| `click_to_call` | `tel:` click | — |
| `form_start` | first input in the form (typing, or changing the select). Was first focus until 2026-11-28: "Book a tour" links now focus Name, and a focus alone is not a started form | `form_id` |
| `form_error` | failed submit | `form_id`, `error_message` |
| `view_pricing` | pricing 50% in view | `plan_count` |
| `experiment_view` | LP with an experiment loads | — |

## Steps (in a browser)

1. **GTM**: open https://tagmanager.google.com → Create account. Account "FlexDesk demo", country Canada, container "flexdesk", target **Web**. Note the ID `GTM-XXXXXXX`.
2. **GA4**: open https://analytics.google.com → Admin → Create → Property. Name "FlexDesk demo", time zone Toronto, currency CAD. Add a **Web** data stream for `https://flexdesk.local` (add the staging URL later). Copy the Measurement ID `G-XXXXXXXXXX`.
3. **Turn off duplicate form events**: in the data stream → Enhanced measurement → gear → turn **off "Form interactions"**. Otherwise GA4 sends its own `form_start` and double-counts ours. Leave page views and scrolls on. Check what Google actually serves: `https://www.googletagmanager.com/gtag/js?id=G-…`. Enhanced measurement is the `__ccd_em_*` entries; Form interactions is on only if a `__ccd_em_form` entry exists. On 2026-11-29: `__ccd_em_page_view`, `scroll`, `outbound_click`, `site_search`, `video`, `download`, **no form**, so it is off.

Correction: on 2026-11-28 this runbook said Form interactions was "found still on". That was a misread. The `"vtp_enableForm": true` seen there belongs to `__ogt_auto_events` (the Google tag's automatic event detection), not to Enhanced measurement. Read the `"function"` name of the entry before trusting a `vtp_*` key.
4. **Import**: GTM → Admin → Import Container → file `gtm/flexdesk-web-container.json` → existing workspace → **Merge**, overwrite conflicts.
5. **Measurement ID**: GTM → Variables → `GA4 Measurement ID` → set your `G-…` value → Save.
6. **Connect the site**: set the `GTM-…` ID as `FLEXDESK_GTM_ID` in the local `wp-config.php` (staging uses `FLEXDESK_GTM_AUTH` / `FLEXDESK_GTM_PREVIEW` for its GTM environment; see `docs/runbooks/go-live.md`).
7. **Preview**: GTM → Preview → `https://flexdesk.local/toronto-king-west/`. Submit the form once. Expect in Tag Assistant: `GA4 Event - generate_lead` fired **once**, with `event_id`; `form_start` once; nothing on a double click.
8. **DebugView**: GA4 → Admin → DebugView. The same events appear with their parameters.
9. **Key events + dimensions** (GA4 Admin): follow the checklist in "GA4 key events and custom dimensions" below.
10. **Publish**: GTM → Submit → version name "v1: semantic events to GA4".
11. **Export the real container**: GTM → Admin → Export Container → latest version → save over `gtm/flexdesk-web-container.json` and commit it. The repo then holds what is live, not the template.

## GA4 key events and custom dimensions

Do this as early as possible. A custom dimension collects data only from the day it is registered. GA4 does not backfill. Without `lp_variant`, the A/B test cannot be split in reports.

GA4 receives a parameter, but reports show it only after it is registered. `form_id`, `lead_type`, `team_size` reach GA4 (set on each GA4 Event tag). `page_type`, `location_id`, `experiment_id`, `lp_variant` reach GA4 on every GA4 Event tag since container version 3 (2026-11-28), not on `page_view`: see "Fourth miss" below.

### Key events

GA4 → Admin → Data display → **Events** → **Recent events** tab → click the **star** next to the event. (The UI seen on 2026-11-28 has no "New key event" button. Do **not** use "Create event": it builds a new event from a URL rule, which would count page views as leads.)

- [x] `generate_lead` (2026-11-28, confirmed in the tag settings Google serves for G-WKPBTF0Y28)
- [x] `book_tour` (same)

### Custom dimensions (required)

GA4 → Admin → Data display → **Custom definitions** → **Create custom dimension**. For each row: Scope = **Event**, Event parameter = the exact name (lower case, underscores).

| Done | Dimension name (label in reports) | Event parameter | Why |
| --- | --- | --- | --- |
| [x] | Page type | `page_type` | Separates landing pages from the rest |
| [x] | Location ID | `location_id` | Leads per location |
| [x] | Experiment ID | `experiment_id` | Which A/B test |
| [x] | LP variant | `lp_variant` | A vs B conversions |
| [x] | Form ID | `form_id` | Website form vs a booking portal's own form |

### Custom dimensions (optional, useful)

| Done | Dimension name | Event parameter | Why |
| --- | --- | --- | --- |
| [x] | Lead type | `lead_type` | Lead quality |
| [x] | Team size | `team_size` | Lead quality (bigger teams are worth more) |
| [x] | Booking platform | `booking_platform` | Calendly now, others later |

All 8 registered 2026-11-27 (GA4 shows the property's time zone), Scope = Event, names checked against the Custom definitions list.

Do **not** register `event_id` or `error_message`. Each value is unique or almost unique (high cardinality), so reports would fill with "(other)" rows. `event_id` is for dedup in Google Ads, not for reports.

### Check

1. Wait 24–48 hours. New dimensions are empty in standard reports until then.
2. Open GA4 → Explore → Free form. Add dimension "LP variant", metric "Key events". Expect rows `a` and `b`.
3. Faster check the same day: Admin → DebugView with Tag Assistant open. The parameters are visible on each event there, before registration too.

## Consent: verified cause of an empty DebugView (2026-11-27)

`inc/tracking.php` sets Consent Mode v2 defaults to **denied** and the site has no consent banner, so consent is never granted.

Verified with container GTM-PR8BZNKV and GA4 G-WKPBTF0Y28 on `flexdesk.local`:

| Step | Result |
| --- | --- |
| Tag Assistant: submit the form | `generate_lead` once (event 10, after `form_start`); `GA4 Event - generate_lead` **Succeeded**; the other 8 tags did not fire |
| GA4 DebugView, consent default (denied) | **Debug Device 0**, no events |
| Console: `gtag('consent', 'update', { analytics_storage: 'granted' })`, then DebugView | **Debug Device 1**, `user_engagement`; user property `non_personalized_ads = 1` (ad consent still denied: correct) |

So GTM and the tags work; GA4 only identifies the device once `analytics_storage` is granted. The fix is a consent banner that calls `gtag('consent', 'update', …)` on accept. Never switch the defaults to granted: that would collect before consent.

### Fix shipped: consent banner

1. First visit: the bar shows at the bottom (left on ≥680px, so it never sits on the docked ticket). Consent stays at the `default` (denied).
2. Accept or Reject: `assets/js/consent.js` calls `gtag('consent', 'update', …)` for all four signals and stores `{ v: 1, t, ok }` in localStorage key `flexdesk_consent`.
3. Next page: the inline script in `inc/tracking.php` reads that key and sends the same `update` **before** the page context push and before `gtm.js`. So `page_view` and `experiment_view` already carry the choice.
4. After 180 days, or when storage is blocked, the bar asks again.

Why localStorage and not a cookie: the server never needs the choice (pages are cached), and a consent cookie would itself need explaining.

Why the stored choice is applied in `<head>`: if only the deferred `consent.js` applied it, GTM would fire its first tags with denied consent on every page view of a returning visitor.

Check with Tag Assistant: on a returning visit the Consent tab of the first event shows `analytics_storage: granted` as "Update" before Container Loaded. Automated: `qa/consent.spec.ts` (5 tests: first visit, accept, reject, reopen, 180-day expiry).

Running `npm run qa` against a site whose container is **published**: the specs seed a *declined* choice, so the fake test leads reach GA4 only as cookieless pings. Use `npm run qa:monitor` (blocks vendor tags) to send nothing.

### Second empty DebugView: live container had no tags (2026-11-27)

After the banner shipped, DebugView showed `view_pricing` but no `form_start` or `generate_lead`. Findings:

| Check | Result |
| --- | --- |
| Server rate limit | 2 of 5 attempts used: not blocked |
| Playwright, GTM loaded, Accept, submit | dataLayer: `experiment_view, form_start, generate_lead`; **zero** requests to `google-analytics.com/g/collect`, not even cookieless pings |
| Live `gtm.js?id=GTM-PR8BZNKV` | `"version":"1"`, `"tags":[]`, no `G-` ID: the published version is empty |

Cause: the imported tags exist only in the workspace. Preview uses the workspace; real visitors get the published version. And DebugView only shows hits from the Tag Assistant tab (debug mode), so the form must be submitted in that tab.

Fix: GTM → Submit → Publish. Then check without sending anything: intercept `/g/collect` in Playwright and look for `en=generate_lead`.

### Third miss: the honeypot ate a real lead (2026-11-27)

After publishing (live container version 2) and clearing the rate limit, a manual submit in the Tag Assistant tab still had no `generate_lead`.

| Check | Result |
| --- | --- |
| DevTools Network, Keep log on | `POST /wp-json/flexdesk/v1/lead` → **200 OK**; page shows "Thanks! …"; form cleared |
| Mailpit | no email for that submit (the Playwright submit 4 minutes earlier did send one) |
| Playwright, same name and email | 200 with `event_id`, `generate_lead` fired |

The only branch that returns 200 without an email and without the demo message is the honeypot: the hidden `website` field had a value, so the server answered `{ "ok": true }` with no `event_id`, and `tracking.js` showed success without pushing `generate_lead`. Browser autofill or a password-manager extension fills fields named `website`; `autocomplete="off"` does not stop it.

Impact: a real visitor with the same browser setup sees "Thanks", but the lead is dropped and no conversion is recorded. Nothing errors, so no monitor catches it.

First fix (rename `website` → `fd_hp`) was **not enough**. The next manual submit showed "Thanks", no `generate_lead`, no email, and DevTools → Network → `lead` → Payload had `fd_hp: "<the visitor's name>"`. Chrome autofill does not need a meaningful name: it filled the unlabeled field next to Name/Email because the field was **rendered** (`left: -9999px` only moves it off-screen).

Fix (shipped): `.hp { display: none; }`. Autofill skips fields that are not rendered. The name stays meaningless as a second guard. Trade-off: smarter bots also skip `display: none` fields, so the honeypot catches fewer bots; rate limit and email validation still apply, and a dropped real lead costs far more than a few extra bot submissions. Guard: `qa/tracking.spec.ts` "honeypot is not rendered".

Verified after the fix (same Chrome, autofill on, Tag Assistant tab, consent accepted): `generate_lead` is in the dataLayer.

Rule: a honeypot is never rendered and never has a meaningful name (`website`, `url`, `company`, `email2`). Debug tip: `form.reset()` runs after a submit, so read the honeypot value from the request Payload, not from the page.

Also learned: the container JSON written by hand imported cleanly (28 items: 9 tags, 7 triggers, 12 variables), and Tag Assistant confirmed the `<head>` order: Consent Default → Message (page context) → Consent Initialization → Initialization → Container Loaded.

### Fourth miss: page context never reached GA4 (2026-11-28)

While registering custom dimensions, DebugView showed no `lp_variant`, `location_id` or `page_type` on any event. The container looked right, so the check went to the actual hits.

| Check | Result |
| --- | --- |
| dataLayer on `/toronto-king-west/` (local and Railway) | context push present, before `gtm.js`: `page_type: landing_page`, `location_id: flexdesk-king-west`, `lp_variant: a` |
| GTM data model (`google_tag_manager['GTM-PR8BZNKV'].dataLayer.get(...)`) | same values |
| Live `gtm.js` (version 2) | `Google Tag - GA4` has the 4 params in `eventSettingsTable` (shared event settings), DLV macros map to the right keys, fires on `gtm.init` |
| GA4 hits (`/g/collect`, Playwright, consent granted, hits answered locally so nothing reached GA4) | `page_view` `{}`; `experiment_view` `{}`; `form_start` `ep.form_id`; `generate_lead` `ep.form_id`, `ep.lead_type`, `ep.team_size` |
| Plain gtag.js test page (no GTM) | params from `gtag('config', …)` and `gtag('set', …)` are **not** on `page_view` or later events; params passed in `gtag('event', …)` are |

Conclusion: parameters set on the GA4 Event tag itself arrive. Parameters shared from the Google tag do not, on this gtag.js version. So the A/B split (`lp_variant`) and per-location reports were never possible, though every check that looked at the container or the dataLayer passed.

Also seen: `event_id` is configured on the `generate_lead` tag but is not in the hit. Cause not confirmed (gtag may treat `event_id` as an internal key). Low impact: GA4 reports do not need it; the Google Ads tag uses it as Transaction ID.

Fix (in GTM, not the theme):

1. Variables → New → **Google Tag: Event Settings**, name `Event Settings - page context`, 4 rows: `page_type`, `location_id`, `experiment_id`, `lp_variant` → `{{DLV - …}}`.
2. In every `GA4 Event - …` tag: Event Parameters → **Event Settings Variable** = `{{Event Settings - page context}}`. Keep the tag's own rows.
3. GTM Preview on `flexdesk.local` (the workspace, not live): DebugView must show `lp_variant` on `experiment_view` and `generate_lead`. If it does not, add the 4 rows directly in each tag's own Event Parameters table (proven to arrive).
4. Publish, then export the container to `gtm/flexdesk-web-container.json`.

Verified 2026-11-28 in GTM Preview (workspace), Tag Assistant → `experiment_view` → Hits sent: `ep.page_type = landing_page`, `ep.location_id = flexdesk-king-west`, `ep.experiment_id = kw-hero-headline-2026-12`, `ep.lp_variant = a`. The variable path works, so the per-tag fallback was not needed.

Verified live after publishing version 3 (2026-11-28, Playwright, hits answered locally): on `flexdesk.local` and Railway `/toronto-king-west/`, `experiment_view`, `form_start` and `generate_lead` carry all 4 params; Railway `/calgary-beltline/` carries `location_id = flexdesk-beltline`, `lp_variant = a`, and `experiment_id = ""` (no experiment on that page; the dataLayer has `null`, the hit sends an empty string). `page_view` has none (expected). `event_id` is still not in the `generate_lead` hit.

Two UI traps hit on the way, both silent (no error, just wrong data):

| Trap | Symptom | Fix |
| --- | --- | --- |
| The variable picked in the **Measurement ID** field instead of Event Parameters → Event Settings Variable (both have a brick icon) | "Cannot detect if this destination is connected to your container"; published, the tag would fail and send nothing | Measurement ID = `{{GA4 Measurement ID}}` (green check), variable under Event Parameters |
| Value typed as text `DLV - page_type` instead of picked as `{{DLV - page_type}}` | Hit carried the literal string: `ep.page_type = DLV - page_type` | Pick values with the brick icon; only `{{…}}` is resolved |

Also: Preview is a snapshot taken when Preview starts. After saving tags, close the old Tag Assistant tab and press Preview again.

`page_view` still has no context after this fix (the Google tag sends it). Not needed for the A/B split: `experiment_view` marks exposure, and the page path already names the location.

Lesson: "configured" is not "sent". Check the `/g/collect` hit (`ep.*` keys) before trusting a parameter.

## Google Ads conversion: verified with a placeholder tag (2026-11-29)

No Ads account: creating one asks for payment details before anything else, and a demo should not need a card. So the Ads tag was built with placeholder IDs, tested in GTM Preview only, and removed. Google records nothing for a fake Conversion ID, but every part a developer owns can be checked: when the tag fires, how often, and what it sends.

### What was tested

Tag in the Default Workspace (never submitted):

| Field | Value |
| --- | --- |
| Name | `Google Ads - Conversion - generate_lead (PLACEHOLDER - DELETE)` |
| Type | Google Ads Conversion Tracking |
| Conversion ID / Label | `000000000` / `PLACEHOLDER_LABEL` |
| Transaction ID | `{{DLV - event_id}}` (dedup: Ads counts one conversion per ID, also across an offline upload) |
| Value / Currency | empty (a lead has no fixed value) |
| Trigger | `CE - generate_lead (website form)` |

Preview on `flexdesk.local/toronto-king-west/`, banner accepted, one form submit. Tag Assistant:

| Check | Result |
| --- | --- |
| Fires on `generate_lead`, once, after server success | Yes: event 12 `generate_lead`, Fired, Succeeded |
| Request | `https://www.googleadservices.com/pagead/conversion/000000000/` |
| Transaction ID sent | `oid = 41ca297d-c033-4b26-ad23-d0a47036c1f6`, a UUID from `wp_generate_uuid4()` in `inc/lead-form.php`. Only `event_id` has that format |
| Label | `label = PLACEHOLDER_LABEL` |
| Consent | `gcs = G111` (granted) |
| Value | `value = 0` |
| Click ID | `gcl_ctr = 1~0~0~0`: no `?gclid=` in this test URL, so nothing to match. A real ad click adds it through the Conversion Linker cookie |

`event_id` is missing from the GA4 hit (see "Fourth miss"), but the Ads tag reads `{{DLV - event_id}}` itself and sends it as `oid`. Dedup for Ads works.

Where to look: Tag Details shows only "Unknown Tag Type" and no fields. The request is under the destination: Tag Assistant → destination picker at the top left → `AW-000000000` → event → **Hits sent**. Ads calls `event_id` "Transaction ID" (`oid`), so searching for `event_id` finds nothing.

### Trap: an Ads destination adds three items, two of them settings

Saving the conversion tag showed "This destination will be added to this container". Deleting the conversion tag afterwards still left **Workspace Changes: 3**, all added by GTM, none by hand:

| Item | Type | What it does | Why it must not ship |
| --- | --- | --- | --- |
| `Google Ads AW-000000000` | Tag (Google tag), `Initialization - All Pages` | Loads the Ads Google tag on every page | One more third-party script on every page (TBT) |
| `Manage automatic event detection` | Setting | The Google tag guesses form submits and clicks by itself | Same problem as GA4 "Form interactions": counts a submit whether or not the server accepted it, and doubles `generate_lead` |
| `Allow user-provided data capabilities` | Setting | Lets the Google tag read email / phone from page forms | Privacy. The theme sends a server-hashed `em_hash` in `user_data` on purpose; the tag must not scrape the form |

Cleanup: Overview → Pending Changes → ⋮ on each row → **Abandon Change** (the new UI's name for Revert). Settings first, then the tag. End state: Workspace Changes 0, Destinations show only `flexdesk.local`. Done 2026-11-29; live container is still version 3.

### With a real Ads account (client setup)

1. In Ads, create one conversion action for the website lead (Primary). If GA4 key events are also imported into Ads, set those to Secondary, or Ads counts each lead twice.
2. In GTM, create the conversion tag as above with the real Conversion ID and Label. Add a second one on `CE - book_tour` if the client wants tour bookings as a separate conversion.
3. Open Pending Changes. For the two settings GTM adds, turn **off** automatic event detection; turn on user-provided data only if the client wants enhanced conversions, and then feed it from the `user_data` dataLayer key, not from automatic form detection.
4. Preview with `?gclid=TEST123` in the URL: Hits sent must show `oid` = the lead's `event_id`, and a click ID cookie (`gcl_ctr` not all zeros).
5. Publish, export the container to `gtm/`, and check Ads → Conversions → Diagnostics after 24 h.

## Google tag automatic detection: turned off (2026-11-29)

The same served settings for `G-WKPBTF0Y28` contain:

```
__ogt_1p_data_v2: isEnabled: true, isAutoEnabled: true, isManualEnabled: false,
                  autoEmailEnabled: true, autoPhoneEnabled: true, autoAddressEnabled: true
__ogt_auto_events: enableForm: true   (Google tag automatic event detection)
```

So the GA4 Google tag is set to find email, phone and address in page forms by itself. Assumption, not confirmed in Google's docs: `enableForm` on `__ogt_auto_events` is the form listener this feature needs.

Why it conflicts with the theme: the server returns a hashed `em_hash` and `tracking.js` sends it as `user_data` on `generate_lead`. Automatic detection is a second, uncontrolled source of the same data, read from the form in the browser. Recommendation: turn automatic detection off. If enhanced conversions are wanted later, use the manual (code) method fed by `user_data`.

Where the settings live: GA4 → Admin → Data streams → the stream → **Configure tag settings**. The Google tag (`GTM-WS64N2DD`) now opens as its own Tag Manager container ("Your Google tag has been upgraded to a Tag Manager container"), separate from the site container `GTM-PR8BZNKV`. Its **Settings** page has:

| Setting | Found 2026-11-29 | Served as |
| --- | --- | --- |
| Allow user-provided data capabilities | On; **Automatically detect** checked (Email, Phone, Name and address); CSS selectors off | `__ogt_1p_data_v2` |
| Manage automatic event detection | All 6 on, **Form interactions on** | `__ogt_auto_events` (`enableForm: true`) |

So Form interactions is off in GA4 Enhanced measurement but on in the Google tag's automatic event detection. Which one wins was settled by the hits (local, consent granted, one form submit, Playwright, hits answered locally): `page_view`, `experiment_view`, `form_start` **once** with `form_id = tour_request` (ours), `generate_lead`. No GA4 `form_start` / `form_submit` of its own, and no `em` (user data) parameter. Enhanced measurement decides what GA4 sends; detection alone sends nothing. User data is not sent yet either, probably because the user-provided data terms are not accepted (the settings page says nothing is sent until then).

Decision: turn off both anyway, in one Submit of `GTM-WS64N2DD`. Neither harms today, but both start acting as soon as something changes (terms accepted, an Ads destination added to this Google tag). A site with a developer sends conversions and user data from code; automatic detection is for sites without one.

Check after the change: the served `__ogt_1p_data_v2` has `isAutoEnabled: false` (or the entry is gone), and `__ogt_auto_events` has `enableForm: false`.

Done 2026-11-29: `GTM-WS64N2DD` published with exactly 2 modified settings ("Turn off automatic form detection and automatic user-provided data"): Form interactions off in automatic event detection (the other 5 stay on, matching Enhanced measurement); "Automatically detect user-provided data" unchecked, main toggle kept on so the manual `user_data` path still works. The warning shown when turning detection off ("no products … will receive data from this feature; consider disabling in your destination instead") is the intent: GA4 already had it off, and this also covers any destination added later.

Verified right after publishing:

| Check | Result |
| --- | --- |
| Served `__ogt_auto_events` | `enableForm: false`, other 5 `true` |
| Served `__ogt_1p_data_v2` | `isAutoEnabled: false`, `isEnabled: true`; the `autoEmail/Phone/Address` keys are gone |
| Served Enhanced measurement | unchanged: `__ccd_em_page_view`, `scroll`, `outbound_click`, `site_search`, `video`, `download` |
| GA4 hits, local, same test as above | unchanged: `page_view`, `experiment_view`, `form_start` once (ours), `generate_lead`, all with page context |

Rule: a Google tag can be its own container. Check its Settings (automatic event detection, user-provided data) as well as the GA4 stream and the site container.

## experiment_id is `none` on pages without a test (2026-11-30)

Pages without an experiment sent `experiment_id=""`, a blank row in GA4 reports.

| Try | Result |
| --- | --- |
| v4: Default Value `none` on `DLV - experiment_id` | **No effect.** Live container served `"vtp_defaultValue":"none"`, but the Calgary hit still had `ep.experiment_id=` (empty) |
| Why | `inc/tracking.php` pushes `experiment_id: null` on pages without a test. A Data Layer Variable default applies only when the key is `undefined`, not `null` |
| v5: Custom JavaScript variable `CJS - experiment_id (none default)` = `{{DLV - experiment_id}} \|\| 'none'`, used in `Event Settings - page context` | Calgary `form_start` hit: `ep.experiment_id=none`. `/toronto-king-west/` and `-b`: `experiment_view` still `kw-hero-headline-2026-12`, `lp_variant` `a` / `b` |

Why not push `'none'` from PHP: `assets/js/tracking.js` sends `experiment_view` only when `ctx.experiment_id` is truthy, and `'none'` is truthy, so every page would send it and pollute the A/B data.

The default value left on `DLV - experiment_id` (v4) is harmless and unused for the GA4 event tags. The `Google Tag - GA4` shared parameters still read `{{DLV - experiment_id}}`, but they never reach GA4 (see "Fourth miss").

Not covered: events already stored (no backfill); `page_view` (carries no page context).

Lesson: "set a default" is not "sends a default". Check the `/g/collect` hit for a page where the value is `null`.
