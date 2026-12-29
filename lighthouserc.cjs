/**
 * Lighthouse CI: Core Web Vitals + SEO budgets for landing pages.
 * Run: BASE_URL=https://flexdesk.local LP_PATHS='["/your-lp/"]' npm run qa:perf
 * Runbook: docs/runbooks/lighthouse-ci.md
 */
const base = process.env.BASE_URL ?? 'https://flexdesk.local';
const paths = JSON.parse(process.env.LP_PATHS ?? '["/"]');
const isCI = !!process.env.CI;

// Median of 3 runs: one slow run must not fail the budget.
const median = { aggregationMethod: 'median-run' };

module.exports = {
  ci: {
    collect: {
      url: paths.map((p) => new URL(p, base).href),
      numberOfRuns: 3,
      settings: {
        // Default = mobile emulation + throttling. Most Ads clicks are mobile.
        chromeFlags: isCI ? '--headless=new' : '--headless=new --ignore-certificate-errors', // LocalWP: self-signed cert
        // GTM itself loads, so its cost counts in the score (tags are a real CWV cost).
        // Hit endpoints are blocked, so audits do not send pageviews to GA4 / Ads.
        blockedUrlPatterns: ['*google-analytics.com*', '*analytics.google.com*', '*googleadservices.com*', '*doubleclick.net*'],
        // Staging is noindex, and A/B variant LPs are often noindex on purpose.
        skipAudits: ['is-crawlable'],
      },
    },
    assert: {
      assertions: {
        // Google's "good" thresholds. INP needs real users; TBT is its lab proxy.
        'largest-contentful-paint': ['error', { maxNumericValue: 2500, ...median }],
        'cumulative-layout-shift': ['error', { maxNumericValue: 0.1, ...median }],
        'total-blocking-time': ['error', { maxNumericValue: 200, ...median }],
        'categories:performance': ['error', { minScore: 0.9, ...median }],
        'categories:seo': ['error', { minScore: 0.9, ...median }],
        'categories:accessibility': ['warn', { minScore: 0.9, ...median }],
      },
    },
    // Reports stay local / in CI artifacts. temporary-public-storage would publish client pages.
    upload: { target: 'filesystem', outputDir: '.lighthouseci/reports' },
  },
};
