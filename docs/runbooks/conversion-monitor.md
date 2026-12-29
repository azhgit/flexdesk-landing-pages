# Runbook: conversion monitor

Workflow: `.github/workflows/conversion-monitor.yml`. Test: `qa/tracking.spec.ts`.

## What it does

Every 6 hours, GitHub Actions runs the Playwright tracking test against each landing page of each monitored site. If a check fails twice (one retry), the workflow opens one GitHub issue **per failing site**, labelled `conversion-monitor` and `site:<name>`. If that site's issue is already open, the workflow adds a comment instead. One open issue per site and incident, no alert spam.

```
config: MONITOR_SITES → validate → one row per site × LP
   └─ monitor (matrix, one job per row, fail-fast off)
         └─ on failure: Playwright report + a small failure record (site, base_url, lp)
               └─ alert: read all records → group by site → one issue (or comment) per site
```

## Setup

1. Open GitHub → repo → Settings → Secrets and variables → Actions → Variables.
2. Add `MONITOR_SITES`, a JSON array with one object per site:

   ```json
   [
     { "name": "flexdesk-demo",
       "base_url": "https://wordpress-production-622fbbd9.up.railway.app",
       "lp_paths": ["/toronto-king-west/", "/calgary-beltline/"] },
     { "name": "acme-coworking",
       "base_url": "https://acme.example",
       "lp_paths": ["/downtown/"] }
   ]
   ```

   Rules (the config job fails with an error if one is broken):

   | Field | Rule | Why |
   | --- | --- | --- |
   | `name` | `a-z`, `0-9`, `-`; 1–40 characters; unique | Used in the `site:<name>` label (GitHub limit: 50 characters) and in artifact names |
   | `base_url` | Starts with `http://` or `https://` | A trailing `/` is removed |
   | `lp_paths` | Non-empty; each path starts with `/` | |

3. Run it once: Actions → Conversion monitor → Run workflow.

At most 256 landing pages in total (GitHub's matrix limit).

### Single-site variables (before 2026-11-29)

When `MONITOR_SITES` is not set, the workflow reads the old `MONITOR_BASE_URL` + `MONITOR_LP_PATHS` as one site. The site name is the host (`https://www.acme.com/` → `www-acme-com`, cut to 40 characters). When neither is set, the workflow skips and passes. LocalWP (`flexdesk.local`) is not reachable from GitHub.

### Manual run with other sites

Actions → Conversion monitor → Run workflow → `sites`: paste JSON in the `MONITOR_SITES` format. It replaces `MONITOR_SITES` for that run only. Use it to test a new client site before adding it to the variable.

### Live setup (2026-11-28)

| Variable | Value |
| --- | --- |
| `MONITOR_BASE_URL` | `https://wordpress-production-622fbbd9.up.railway.app` (public demo, `railway-demo.md`) |
| `MONITOR_LP_PATHS` | `["/toronto-king-west/","/calgary-beltline/"]` (Vancouver left on 2026-11-28 while it was a Calendly-only page; it has the lead form again, so it can come back if minutes allow) |

These still work. To get the label `site:flexdesk-demo` instead of the host name, add `MONITOR_SITES` with the first object from the example above; the two old variables are then ignored and can be deleted.

## Actions minutes (private repo)

The repo is private, so Actions minutes count against the free 2,000 per month. Measured on the first run (2026-11-28, run 46087546185): config 3 s, each LP job about 45 s (npm cache + Chromium install), alert skipped. GitHub bills each job rounded up to a whole minute.

```
minutes per month ≈ runs per day × 30 × (1 config + total LPs across all sites)
every 6 hours:      4 × 30 × (1 + LPs) = 120 + 120 per LP
```

| Setup | Minutes per month |
| --- | --- |
| 1 site, 2 LPs (live) | 360 |
| 5 sites, 1 LP each | 720 |
| 10 sites, 1 LP each | 1,320 |
| 15 sites, 1 LP each | 1,920: no room left for CI, Lighthouse and visual runs |

So in a private repo, monitor **one LP per client**: the page with the most ad spend. A public repo, a paid plan, or one job that loops over several LPs (one Chromium install for all) removes the limit. Measure before deciding: the first estimate (2 minutes per job) was too high.

## Design decisions

- **Vendor tags are blocked** (`BLOCK_VENDOR_TAGS=1`). The test submits a mocked lead, so `generate_lead` fires. Without the block, GTM would send a fake conversion to Google Ads and GA4 in production and pollute bidding.
- **The lead endpoint is mocked** (`page.route`). No fake leads reach WordPress or the CRM.
- **Trade-off**: the monitor proves the site side (page renders, form works, dataLayer events fire once). It does not prove the GTM → GA4 / Ads side, and because the lead endpoint is mocked it does not prove the server accepts real leads either: the honeypot autofill bug (`gtm-ga4-setup.md`) returned 200 without `event_id` and would have passed this monitor. That case is guarded by the "honeypot is not rendered" test instead. Cover that side with GA4 custom insights (alert when `generate_lead` drops to 0 per day) and Google Ads conversion status ("No recent conversions").
- **`retries: 1` in CI**: a single network blip does not open an issue.
- **`fail-fast: false`**: one broken LP does not hide the status of the others.
- **One alert job, not an alert step in each LP job.** If two LPs of the same site fail in the same run, two parallel steps would each search for an open issue, both find none, and open two (a race condition). So each LP job only writes a failure record (an artifact); the alert job runs once after all of them and groups the records by site.
- **A failure with no record** (a job timed out or the runner died before the record step) opens an issue for site `unknown` that links to the run.
- **Issues are closed by a person**, not by the workflow. Closing means someone confirmed the fix with a manual run.

## When the issue opens

1. Read the site and the failing landing pages in the issue. Open the run link.
2. Download the `playwright-report-<site>-*` artifact and open the trace.
3. Find the failing test:
   - `renders at …px` → layout broke (horizontal scroll). Check the last deploy and CSS.
   - `page context is pushed before GTM` → `inc/tracking.php` head order changed, or a plugin injects GTM earlier.
   - `generate_lead fires once…` → form markup changed (selectors), `tracking.js` failed to load, or the double-submit guard broke.
   - `failed submission does NOT count…` → `generate_lead` fires before server success.
4. Reproduce on staging with GTM Preview + GA4 DebugView.
5. Fix, deploy, then run the workflow manually (`sites` = only that site). Close the issue when it passes.

## Verified (2026-11-29)

Locally, with each `run:` script extracted from the workflow:

| Check | Result |
| --- | --- |
| Config: nothing set | skips, `enabled=false` |
| Config: old variables (live setup) | 2 rows, site `wordpress-production-622fbbd9-up-railway` |
| Config: `MONITOR_SITES` with 2 sites, 3 LPs | 3 rows; trailing `/` removed from `base_url` |
| Config: `sites` input and variable both set | input wins |
| Config: bad name, duplicate name, `ftp://`, path without `/`, empty `lp_paths`, invalid JSON | exit 1 with the rules in the error |
| Alert (fake `gh`): site A fails on 2 LPs, site B on 1 with issue #42 open | A: one new issue listing both LPs; B: comment on #42 |
| Alert: no failure records | one issue for site `unknown` |

The whole workflow, with [`act`](https://github.com/nektos/act) on the Mac (host mode, `-P ubuntu-latest=-self-hosted`), `workflow_dispatch` with two sites: `flexdesk-demo` → `/toronto-king-west/` and `broken-test` → `/no-such-page/` (a 404). A test-only step put a fake `gh` first on `PATH`, so no real label or issue was created.

| Job | Result |
| --- | --- |
| config | Succeeded: "Landing pages: 2. Sites: 2." |
| `flexdesk-demo /toronto-king-west/` | Succeeded: all checks passed against the live demo |
| `broken-test /no-such-page/` | Failed as intended (form, meta description, consent checks fail on a 404; each retried once); uploaded `playwright-report-broken-test-*` and the failure record |
| alert | Downloaded 1 record, called `gh` only for `site:broken-test`, issue body lists `/no-such-page/`; nothing for `flexdesk-demo` |

The alert took the "comment" path, not "create": the fake `gh` printed text for `issue list` too, which the script read as an issue number. A fake-`gh` artifact; the create path is covered by the local test above.

Gotchas from running it locally:

- **`strategy.job-index` is empty in `act`**, so artifacts were named `failure-` and `playwright-report-broken-test-`. On GitHub it is `0`, `1`, …. With two failing jobs, `act` would fail on duplicate artifact names; GitHub does not.
- **Docker mode hung**: Docker Desktop did not finish any `docker pull` (not even `hello-world`) while the registry answered. Host mode needs no image: `act workflow_dispatch -e event.json -P ubuntu-latest=-self-hosted`. It runs steps on the Mac itself, so a test-only step must never write outside `$RUNNER_TEMP` (the fake `gh` goes in `$RUNNER_TEMP/fakebin` via `$GITHUB_PATH`, not `/usr/local/bin`).
- A real GitHub run still covers what `act` cannot: the real `gh` token permissions (`issues: write`) and GitHub's artifact storage.

## Run locally

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
npx playwright install chromium
BASE_URL=https://flexdesk.local LP_PATH=/your-lp/ npm run qa:monitor
```
