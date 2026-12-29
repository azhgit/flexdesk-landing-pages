# Website & Conversion Tracking Audit: Cedar & Pine Coworking

> **Sample document.** Cedar & Pine Coworking is a fictional client. Every finding is modeled on an issue reproduced and fixed in the FlexDesk demo theme; the "Evidence" lines point to where. Numbers (leads, spend) are illustrative.

**Prepared for:** owner and marketing lead, Cedar & Pine Coworking (3 locations)
**Scope:** 3 Google Ads landing pages, the tour form, the Nexudus member portal, GA4 / GTM / Google Ads setup, WordPress hosting (WP Engine)
**Audit date:** 2026-11-27

---

## Summary

Your Google Ads account is making bidding decisions on numbers that are partly wrong. Some real tour requests are not counted at all, and some fake ones are. The site also runs a PHP version with a known, actively exploited security hole.

| | What we found | What it means for you |
| --- | --- | --- |
| 1 | The tour form silently fails on pages that have been cached for more than 12–24 hours | Real prospects submit the form, see an error, and the request is lost. Neither you nor Google Ads sees it. |
| 2 | Spam bots can submit the tour form, and each one counts as a Google Ads conversion | Ads "learns" that bot traffic converts and spends more to find it. |
| 3 | Tour requests from the member portal are counted twice, once as a website lead | Reported lead numbers are inflated; cost per lead looks better than it is. |
| 4 | The ad click is lost when visitors move from the landing page to the member portal | Ads cannot connect portal bookings to the ad that produced them. |
| 5 | The site runs PHP 8.1, which no longer receives security fixes and is exposed to "PHP2Shell" | Attackers can take over the server without logging in. |

**Recommendation:** fix items 1, 2 and 5 this week (lost leads and security), then 3 and 4 (reporting accuracy), then add monitoring so we hear about the next break before you do.

**Estimate:** 27–43 hours in three phases (details below). Phase 1 alone is 11–21 hours.

---

## Findings

Severity: **Critical** = losing leads or exposed to attack now. **High** = Ads is optimizing on wrong data. **Medium** = risk or cost, not yet a loss.

### 1. Tour form fails on cached pages: Critical

**What happens.** The landing pages are cached so they load fast. The form carries a security token (a WordPress "nonce") that expires after 12–24 hours. When the cached page is older than the token, every submission is rejected. The visitor sees "Something went wrong"; no lead is created and no conversion is recorded.

**Business impact.** Leads are lost on exactly the pages you pay to send traffic to, and the loss is invisible in every report.

**Fix.** Remove the token from the public form (it gives no protection there) and rely on spam controls instead (see finding 2). Clear the page cache after deploying.

**Effort:** 2–3 h. **Evidence:** reproduced with a token computed for 36 hours ago: HTTP 403 (FlexDesk PR #12, `docs/runbooks/lead-rate-limit.md`).

### 2. Bot submissions count as Ads conversions: High

**What happens.** The form's only spam filter is a hidden field. Simple bots fill it and are ignored, but bots that run a real browser skip it. Their submission succeeds, and the page then reports a conversion to Google Ads.

**Business impact.** Smart Bidding treats those conversions as real and shifts budget toward the traffic that produced them.

**Fix.**
1. Limit submissions per visitor (5 per hour per IP address).
2. Add Cloudflare Turnstile, a free, invisible bot check, for bots that rotate IP addresses.
3. Retract known bot conversions in Google Ads (Conversion adjustments) so bidding stops learning from them.

**Effort:** 5–8 h. **Evidence:** limit verified with real requests: 5 accepted, then HTTP 429, no conversion fired (FlexDesk PR #11).

### 3. Portal tour requests double-counted: High

**What happens.** Your Nexudus member portal and your website share one Google Tag Manager container. Nexudus reports a tour request with the event name `generate_lead`, which is the same name your website form uses. The website's "lead" tags fire on portal tour requests too.

**Business impact.** Tour requests appear as website form leads, and as tours if a portal tag is added. Lead counts and cost per lead in Ads and GA4 are wrong.

**Fix.** Scope each GTM trigger by site address and event details, and send portal tours as a separate `book_tour` conversion.

**Effort:** 3–4 h. **Evidence:** Nexudus and OfficeRnD both document `generate_lead` (FlexDesk `docs/booking-platform-tracking.md`).

### 4. Ad click lost between landing page and portal: High

**What happens.** The portal is on a different domain (`members.example-portal.com`). Without cross-domain setup, a visitor who clicks "Book a tour" starts a new, anonymous session there.

**Business impact.** Bookings made in the portal cannot be credited to the ad, keyword or landing-page variant that drove them. A/B test results for tours are unreliable.

**Fix.** Configure GA4 cross-domain measurement for both domains, add a Conversion Linker tag, and confirm the click ID travels in the link (`_gl` parameter).

**Effort:** 2–3 h. **Evidence:** `docs/booking-platform-tracking.md`, section "Cross-domain".

### 5. PHP 8.1, exposed to PHP2Shell: Critical

**What happens.** PHP is the language WordPress runs on. Version 8.1 stopped receiving security fixes on 2025-12-31. In October 2026, "PHP2Shell" (CVE-2026-109618/109619) was disclosed: an attacker can run code on the server without logging in, and it is being exploited. No official fix exists for 8.1.

**Business impact.** Site takeover: defacement, malware on your pages, theft of form submissions, and Google flagging the site in search and Ads.

**Fix.**
1. Test the site on PHP 8.3 (latest patch) on staging.
2. Fix any plugin issues.
3. Switch production.
4. Check for signs of a past compromise: file checksums, unexpected files, admin accounts.

**Effort:** 4–10 h (depends on plugin compatibility). **Evidence:** `qa/site-health.sh` checks the web PHP version and patch level; runbook section "PHP2Shell / phpAfterShell response".

### 6. Staging test leads reach production reports: Medium

**What happens.** Staging uses the live GTM environment, so test submissions during QA land in production GA4 and Ads.

**Fix.** Give staging its own GTM environment.

**Effort:** 1–2 h. **Evidence:** FlexDesk PR #9.

### 7. Slow hero image on mobile: Medium

**What happens.** The main landing page image loads late on phones (Largest Contentful Paint 3.8 s; Google's "good" is under 2.5 s).

**Fix.** Serve a correctly sized image and load it first.

**Effort:** 2–4 h. **Evidence:** measured with Lighthouse CI (`lighthouserc.cjs`).

### 8. Security housekeeping: Medium

The debug log is publicly downloadable, the admin username is `admin` and is publicly listed, and file editing from wp-admin is enabled.

**Fix:** move the log, rename the admin user, hide user listings, disable file editing.

**Effort:** 2–3 h. **Evidence:** `qa/site-health.sh`.

---

## Plan and estimate

| Phase | Items | Hours | Why this order |
| --- | --- | --- | --- |
| 1. This week | 1 (form), 2 (bots), 5 (PHP) | 11–21 | Stops losing leads, stops feeding Ads fake data, closes the security hole |
| 2. Next week | 3 (double count), 4 (cross-domain), 6 (staging) | 6–9 | Makes lead and tour numbers trustworthy |
| 3. Following week | 7 (speed), 8 (housekeeping), monitoring setup (4 h) | 8–11 | Lowers cost per click; we get alerted when tracking breaks |
| **Total** | | **25–41**, plus 2 h QA and handover = **27–43** | |

### Assumptions

- Hosting is WP Engine with SSH access; we have admin access to WordPress, GTM, GA4, Google Ads and Nexudus.
- Plugin updates needed for PHP 8.3 exist. If a plugin is abandoned, replacing it is quoted separately.
- Estimates include testing on staging and one round of client review.

### Not included

- Redesign or new landing pages.
- Restating past Google Ads data. Bidding cannot be "un-trained"; retracting bot conversions (finding 2) limits further damage.
- Legal review of consent and privacy requirements.

### Risks

- Lead counts will **drop** after fixes 2 and 3. That is the numbers becoming accurate, not performance getting worse. We will annotate the date in GA4 and brief your Ads manager.
- The PHP upgrade can expose an outdated plugin. We test on staging first, so production is not affected while we fix it.

---

## Appendix A: How we tested (for the team)

| Area | Method |
| --- | --- |
| Form / conversions | Playwright test: form renders at 375 / 768 / 1440 px, `generate_lead` fires once and only after server success (`qa/tracking.spec.ts`) |
| Token expiry | Nonce computed for an old tick with WordPress's formula, sent to the REST endpoint |
| Bot resistance | Repeated real HTTP submissions; checked 429 and that no `event_id` returned |
| Portal events | GTM Preview on the portal domain; compare pushed event names with the website's |
| Cross-domain | Click LP → portal, check `_gl` in the URL, one session in GA4 DebugView |
| PHP / security | `qa/site-health.sh` with an Application Password (web runtime, not CLI), checksums, exposed files, headers |
| Speed | Lighthouse CI, median of 3 mobile runs |

## Appendix B: Definition of done (each fix)

1. Checked on mobile and desktop.
2. Form submitted for real on staging, with GTM Preview open.
3. Conversion visible once in GA4 DebugView and in Google Ads within 24 h.
4. Production verified after deploy (`qa/golive-check.sh`, page cache cleared).
5. Client tracking spec updated.
