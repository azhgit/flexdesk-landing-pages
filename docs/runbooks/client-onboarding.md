# Runbook: new client onboarding

Use this for every new client site. It links the other runbooks in the order you need them. Copy the checklist into the client's ticket and tick items as you go.

Target: from signed brief to a measured, monitored first landing page in **2 weeks**.

## 1. Access (day 1)

Ask the account manager to request these. Everyone gets **their own login**; never share one password. Record every grant in the client's access register (who, what, role, date) so offboarding can remove all of it.

| System | Role we need | Notes |
| --- | --- | --- |
| WordPress | Administrator (named user, not `admin`) | Create an Application Password for `qa/site-health.sh` |
| WP Engine | User portal access + SSH key | Staging and production environments |
| DNS | Registrar / Cloudflare access, or a named contact who makes changes | Needed only for launch or domain changes |
| Google Tag Manager | Publish | One container per client brand |
| GA4 | Editor | |
| Google Ads | Standard, via the agency manager account (MCC) link | Not a personal invite to the client account |
| Search Console | Full user | |
| Booking platform (Nexudus / OfficeRnD / Optix / Calendly) | Admin, or a contact who can paste a GTM ID | |
| CRM / Zapier | Read access to confirm leads arrive | Client-specific logic goes in a plugin |

## 2. Inventory (day 1–2)

Write the answers into the client's tracking spec (template below).

1. Hosting, PHP version **of the web runtime**, WordPress version, page builder (Elementor?), active plugins.
2. Every GTM container on the site. Two containers on one page is a common source of double counting.
3. GA4 property and data stream; key events marked.
4. Google Ads conversion actions: which are **primary** (used for bidding) and which are secondary.
5. Forms: which plugin or endpoint, where leads go.
6. Booking platform and which tracking method applies (A postMessage, B vendor GTM, C no hooks): `docs/booking-platform-tracking.md`.
7. Consent banner / Consent Mode setup.
8. **Québec locations:** the Charter of the French Language (strengthened by Bill 96) requires commercial content for Québec customers to be available in French. Confirm the client's French pages and copy before building; get legal confirmation of the details.

## 3. Baseline audit (day 2–4)

Measure before changing anything, so improvements are provable.

1. `qa/site-health.sh` against production (with Application Password): `docs/runbooks/site-health.md`.
2. `qa/golive-check.sh <domain>`: DNS, redirects, SSL, noindex, GTM environment: `docs/runbooks/go-live.md`.
3. `npm run qa:perf` on the top landing pages: `docs/runbooks/lighthouse-ci.md`.
4. One real test submission per form and per booking path, with GTM Preview and GA4 DebugView open.
5. Write the audit with `docs/audits/sample-tracking-audit.md` as the template: summary, findings by severity, phased estimate. The account manager reviews it before the client sees it.

**Fix Critical findings first** (lost leads, active security issues), even before new landing page work.

## 4. Setup (week 1)

1. **Staging**: WP Engine staging environment, `noindex`, its own GTM environment (`FLEXDESK_GTM_AUTH` / `FLEXDESK_GTM_PREVIEW`): `docs/runbooks/go-live.md`, section "GTM environments".
2. **Theme**: install the FlexDesk theme; do not fork it (see "Shared vs per client" below).
3. **Config** in `wp-config.php`: `FLEXDESK_GTM_ID`, `DISALLOW_FILE_EDIT`, `WP_DEBUG_LOG` outside the web root.
4. **Client plugin** (`clientname-site`): CRM / Zapier hook on `flexdesk/lead_created`, and any filter overrides.
5. **Content**: one `location` post per space (address, phone, booking URL), then landing pages that reference a location.
6. **GTM**: semantic events → GA4 / Ads tags. Scope `generate_lead` triggers by hostname if a booking portal shares the container. Conversion Linker on all pages. Cross-domain for the portal.
7. **Google Ads**: one primary conversion per real business outcome (`generate_lead`, `book_tour`), `event_id` as transaction ID for dedup, enhanced conversions from `user_data`.

## 5. QA and launch (week 2)

Definition of done for every page:

1. Checked on mobile and desktop: `npm run qa` (375 / 768 / 1440 px, no horizontal scroll) and `npm run qa:visual`.
2. Form submitted for real on staging; conversion fires once, only after server success.
3. Booking path tested end to end per the platform method.
4. Deploy, **clear the page cache**, run `qa/golive-check.sh`.
5. Conversion visible in GA4 and Google Ads within 24 h.

## 6. Monitoring (launch day)

| What | How | Cadence | Runbook |
| --- | --- | --- | --- |
| Conversions still fire | Conversion monitor: add the client's URL and LP paths | Every 3 h | `docs/runbooks/conversion-monitor.md` |
| Core Web Vitals | Lighthouse CI | Weekly | `docs/runbooks/lighthouse-ci.md` |
| Updates, PHP patch level, security | `qa/site-health.sh` | Monthly + after advisories | `docs/runbooks/site-health.md` |
| Ads conversion status | Google Ads → Conversions: "No recent conversions" | Weekly | — |

**Current limit:** the monitor workflow reads one `MONITOR_BASE_URL`. For more than one client, copy the workflow per client or turn the variable into a list of `{base_url, lp_paths}` objects (not built yet).

## 7. Handover

1. Client tracking spec complete and saved in the client folder.
2. Short Loom for the account manager: what is tracked, where to see it, what "No recent conversions" means.
3. Ticket closed with links to the audit, the spec and the monitor run.

## Offboarding

Remove every grant in the access register, delete our Application Passwords and SSH keys, remove the client from the monitor variables, and hand over the tracking spec.

---

## Shared vs per client

One theme serves every client. Client differences live in config and a client plugin, so a fix in the theme (like the nonce fix in PR #12) reaches every site with one update.

| Shared (theme repo) | Per client |
| --- | --- |
| Templates, sections, ACF field groups | Content: locations, landing pages |
| Tracking order (consent → dataLayer → GTM), event names | `wp-config.php`: GTM ID / environment, debug log path |
| Lead endpoint, rate limit, honeypot | Client plugin: CRM hook, `flexdesk/lead_rate_limit`, `flexdesk/lead_client_ip` (behind Cloudflare), `flexdesk/location_schema` |
| QA scripts and runbooks | GTM container, GA4 property, Ads conversion actions |

Rule: if you are about to edit the theme for one client, add a filter or action to the theme instead, and put the client's logic in their plugin.

## Template: client tracking spec

```markdown
# Tracking spec: <client>

Updated: <date> by <name>

## Properties
- Domain(s): / Staging:
- GTM container: GTM-XXXXXXX (staging env: env-N)
- GA4 property / stream:
- Google Ads account: (primary conversions listed below)
- Booking platform: <name> (method A / B / C)

## Events
| Event | Fires when | Key params | GA4 | Ads conversion | Primary? |
| --- | --- | --- | --- | --- | --- |
| generate_lead | tour form, server success | event_id, form_id, location_id, lp_variant | key event | Lead form | yes |
| book_tour | booking confirmed (<platform>) | event_id, booking_platform | key event | Tour booked | yes |
| click_to_call | tel: click | location_id | event | Call click | no |

## Known limits / unverified
- e.g. Optix: no booking signal, intent event only.

## Monitoring
- Conversion monitor paths:
- Last site-health run: <date>, result:
```
