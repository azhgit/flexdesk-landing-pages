# Runbook: Lighthouse CI (Core Web Vitals + SEO)

Config: `lighthouserc.cjs`. Workflow: `.github/workflows/lighthouse.yml`.

## What it does

Runs Lighthouse 3 times per LP (mobile emulation, throttled) and checks the median run against budgets. Weekly in CI (Monday 14:00 UTC), and on demand locally.

| Assertion | Budget | Level |
| --- | --- | --- |
| LCP | ≤ 2500 ms | error |
| CLS | ≤ 0.1 | error |
| TBT (lab proxy for INP) | ≤ 200 ms | error |
| Performance score | ≥ 0.9 | error |
| SEO score | ≥ 0.9 | error |
| Accessibility score | ≥ 0.9 | warn |

## Commands

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
BASE_URL=https://flexdesk.local LP_PATHS='["/your-lp/"]' npm run qa:perf
open .lighthouseci/reports/*.html
```

CI uses the same repo variables as the conversion monitor: `MONITOR_BASE_URL`, `MONITOR_LP_PATHS`. Without them, the workflow skips.

## Design decisions

- **Median of 3 runs.** Lab results vary run to run. One slow run must not fail the budget.
- **GTM loads, hits are blocked.** The GTM container is a real CWV cost on Ads LPs, so it stays in the measurement. The GA4 / Ads hit endpoints are blocked, so audits do not send pageviews.
- **`is-crawlable` skipped.** Staging is `noindex`, and A/B variant LPs are often `noindex` on purpose.
- **Reports are not uploaded publicly.** `temporary-public-storage` would publish client pages. Reports go to CI artifacts.
- **Weekly, not every 3 hours.** Performance creeps slowly (a new plugin, a heavier GTM container). Weekly catches it without noise.

## Limits

- **Lab data, not field data.** Google ranks and scores with field data (CrUX, real Chrome users). Ads LPs often have too little traffic for CrUX. A field-data option: send `web-vitals` (LCP, CLS, INP) as dataLayer events to GA4.
- **INP needs real interaction.** Lighthouse measures TBT as a proxy.

## Findings

- 2026-11-27, local `/sample-page/`: Performance 1.0 (LCP 0.8 s, CLS 0, TBT 40 ms). SEO 0.88: the theme outputs no `<meta name="description">`. Real gap, budget kept at 0.9. Decision pending: theme output vs. an SEO plugin (Yoast / Rank Math). Do not do both, or the page gets duplicate tags.
- 2026-11-28, first run against the public demo (Railway, run 46113566843, `/toronto-king-west/` + `/calgary-beltline/`, mobile, 3 runs each): **failed** on SEO and TBT. Everything else passes.

  | Page | Perf | SEO | A11y | LCP | CLS | TBT (3 runs) |
  | --- | --- | --- | --- | --- | --- | --- |
  | Toronto King West | 0.84–0.94 | 0.89 | 1.00 | 0.87–0.94 s | 0–0.079 | 253 / 297 / 640 ms |
  | Calgary Beltline | 0.96–0.97 | 0.89 | 1.00 | 0.92–0.93 s | 0.038–0.080 | 184 / 206 / 235 ms |

  - **SEO 0.89**: the only failing audit is `meta-description`. Same gap as the local run. Fix = the pending meta description decision.
  - **TBT over the 200 ms budget**: main-thread script time on Toronto is `gtag/js` (GA4, loaded by GTM) 290 ms + `gtm.js` 163 ms. The theme's own code is 17 ms. The cost is the tags, not the theme. Toronto runs the A/B experiment, so it does a little more on load.
  - **Meta description fixed** (2026-11-28): the theme prints it (`inc/seo.php`) and steps aside when Yoast or Rank Math is active. Guard: `qa/tracking.spec.ts` "has exactly one meta description". Confirm SEO ≥ 0.9 on the next Lighthouse run after deploy.
  - Budget **not** changed yet. Open decision: loosen TBT for the full page, or measure the theme with GTM blocked (strict budget) plus the full page as a warning.
- 2026-11-28, second run against the public demo after PR #28 deployed (run 46121769194): **passed**.

  | Page | Perf | SEO | A11y | LCP | CLS | TBT (3 runs) |
  | --- | --- | --- | --- | --- | --- | --- |
  | Toronto King West | 0.96–0.99 | 1.00 | 1.00 | 0.89–0.91 s | 0 | 124 / 135 / 215 ms |
  | Calgary Beltline | 1.00 | 1.00 | 1.00 | 0.89–0.91 s | 0 | 72 / 81 / 83 ms |

  - **SEO 1.00**: the meta description fix works on both pages.
  - **TBT under budget, but not because anything was fixed.** No theme JS changed between the runs; the GTM container only gained one variable. Toronto's TBT went from a 297 ms median to 135 ms. That spread is runner and third-party script variance (one earlier run hit 640 ms). One green run does not close the TBT question: keep watching the weekly runs before deciding the split budget.
