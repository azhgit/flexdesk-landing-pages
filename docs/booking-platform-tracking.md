# Booking platform tracking (Calendly, Nexudus, OfficeRnD, Optix)

How to track tour bookings as `book_tour` (GA4 key event, Google Ads conversion) when the booking happens inside a third-party platform. Researched 2026-11-27 from each vendor's own help pages (sources at the end). Anything a vendor page does not state is marked **unverified**: confirm it with the vendor before you promise it to a client.

## Rule: pick the method by where the booking happens

| Where the booking happens | Signal you can get | Method |
| --- | --- | --- |
| Embedded widget that sends `postMessage` | Browser message from the vendor's origin | **A. postMessage listener** in the theme (Calendly) |
| Vendor-hosted portal that accepts a GTM container ID | Vendor pushes dataLayer events | **B. Same GTM container on the portal**, map vendor events in GTM (Nexudus, OfficeRnD) |
| Widget or page with no tracking hooks | Nothing in the browser | **C. Intent event + server-side reconciliation** (Optix) |

In every case the theme and GTM end up with the same semantic event: `book_tour` with `booking_platform` and an `event_id` for deduplication. GA4 and Ads tags read `book_tour`, never a vendor's raw event name.

## A. postMessage listener (Calendly)

Implemented in `assets/js/tracking.js` (section 6). Checklist for any vendor that sends `postMessage`:

1. **Exact origin match** (`e.origin === 'https://calendly.com'`). Never `includes()` or `endsWith()`: `https://calendly.com.attacker.example` would pass.
2. **Allowlist the event name** (`calendly.event_scheduled`). Ignore everything else.
3. **Dedup key** from a stable booking ID (Calendly event URI) as `event_id`. A widget can re-send the message.
4. **No PII from the payload into the dataLayer.** Use IDs only.
5. Test: GTM Preview on the LP → book a test slot → `book_tour` appears once, with `event_id`.

## B. Vendor portal with your GTM container (Nexudus, OfficeRnD)

### Setup

| | Nexudus | OfficeRnD Flex |
| --- | --- | --- |
| Where | Settings → Integrations (GA4 **or** GTM, "not both at the same time") | Flex Admin Portal → Settings → Member Apps → Custom Code → GTM ID |
| GTM environments | **Unverified** | Yes: "Auth Token" and "Preview Env" fields (`gtm_auth`, `gtm_preview`) |
| Tour / booking request event | `generate_lead` with `lead_source` = `tour` | `generate_lead` = "a user submits a booking request for approval" |
| Other booking events | `booking_created`, `booking_purchase_completed`, `instant_booking_confirmed`, … | `purchase` (paid checkout) |
| Event payload documented | Yes, per event (e.g. `booking_created`: `resource_id`, `resource_type`, `date`) | No |

Use the **same GTM container** as the client's website (one container, one set of GA4 / Ads tags), and on OfficeRnD point staging tests at the staging GTM environment, as on the website (`docs/runbooks/go-live.md`).

### The name collision trap

Both vendors push **`generate_lead`**, the same name our lead form uses. With one container on both sites, the website's "generate_lead → GA4 / Ads" tag also fires on portal tour requests:

- tour requests are counted as website form leads, and
- a booking can be counted twice if a portal tag is added as well.

Fix it in GTM, not in code: scope every trigger by hostname and payload.

| GTM trigger | Conditions | Tags |
| --- | --- | --- |
| `CE - generate_lead (website)` | Event = `generate_lead` AND Page Hostname = client domain AND `form_id` is set | GA4 `generate_lead`, Ads "Lead form" |
| `CE - tour (Nexudus)` | Event = `generate_lead` AND Page Hostname = portal host AND `lead_source` = `tour` | GA4 `book_tour` (`booking_platform` = `nexudus`), Ads "Tour booked" |
| `CE - booking request (OfficeRnD)` | Event = `generate_lead` AND Page Hostname = portal host | GA4 `book_tour` (`booking_platform` = `officernd`), Ads "Tour booked" |

### Cross-domain: keep the click ID

The portal usually runs on another domain or subdomain. Without cross-domain measurement, the visitor arrives at the portal as a new session, and the Ads conversion loses the original `gclid`.

1. GA4 → Admin → Data streams → Configure tag settings → Configure your domains: add the client domain **and** the portal host.
2. Confirm the `_gl` parameter is appended when a visitor clicks from the LP to the portal (GTM Preview, or inspect the link).
3. Add a **Conversion Linker** tag on all pages in the container, so Ads reads the click ID on the portal too.
4. **Embedded portals:** Nexudus states that when embedded on a different domain the portal "switches to a cookieless tracking mode" and requests cookie access through the Storage Access API after interaction. Prefer a link-out with `_gl` over an iframe embed when attribution matters.

### Consent

The portal page needs Consent Mode defaults before tags run, like the website (`inc/tracking.php`). How each vendor handles consent is **unverified** here (OfficeRnD links a separate consent article). Check it per client.

## C. No tracking hooks (Optix)

Optix's tour form article states three embed options (Embed, Pop-up, Link to `yoursubdomain.optixapp.com/book/tour`) and that a successful booking "create[s] a new Unconfirmed User … with the source Tour" and a Schedule event. It states **no** GA4 / GTM support, JavaScript events, `postMessage`, redirect URL or webhook. So the browser has no reliable "booked" signal.

What to do:

1. **Track intent, not the booking**: push `tour_widget_open` when the visitor opens the widget or clicks the Link. Mark it as a **secondary** conversion in Ads (observation only), never primary: an open is not a booking.
2. **Ask Optix** whether the widget emits a `postMessage`, supports a redirect/thank-you URL after booking, or offers webhooks / API access to new Tour users. Any of these upgrades this to method A, a thank-you-page event, or server-side import.
3. **Alternative the agency controls**: use our own tour form (`flexdesk/v1/lead`, which already returns `event_id`) and create the Optix user from the server through the `flexdesk/lead_created` hook in a client plugin, if Optix offers an API (**unverified**). Then the conversion is ours and fully tracked.
4. **Reconcile monthly**: compare Optix "Unconfirmed User, source Tour" counts with `tour_widget_open` and with Ads conversions, and report the gap to the client.

Tell the client in plain language: "Optix does not report bookings back to the website, so Ads can see interest in tours but not completed tours. Here are the options and their cost."

## Verification checklist (per client, before launch)

1. GTM Preview on the **portal** domain: confirm the vendor's event name and payload (do not trust the docs alone; vendors rename events).
2. Make one real test booking. In GTM Preview: exactly one `book_tour` tag fires, with `booking_platform` and `event_id`.
3. In GTM Preview on the **website**: a website form submit fires only the website lead tag, and a portal tour fires only the tour tag (no name collision).
4. Click LP → portal: the URL carries `_gl`. GA4 DebugView shows one session across both hosts.
5. Google Ads → Conversions: "Tour booked" receives the test within 24 h. Then exclude or remove the test conversion.
6. Write the platform, method and any **unverified** item into the client's tracking spec.

## Sources

- Nexudus, Google Analytics integration (event reference, GTM vs GA4, embedded cookieless mode): https://learn.nexudus.com/integrations/google-analytics
- OfficeRnD Flex, Growth Hub – Google Analytics (GTM ID path, environments, events): https://help-flex.officernd.com/en/articles/262412
- Optix, How do I enable leads to book tours from my website: https://support.optixapp.com/en/articles/4088442-how-do-i-enable-leads-to-book-tours-from-my-website
- Not read (redirected elsewhere): Nexudus "Integrating Google Tag Manager" (help.nexudus.com), Optix "Quick guide to web widgets".
