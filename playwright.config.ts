import { defineConfig, devices } from '@playwright/test';

const isCI = !!process.env.CI;

export default defineConfig({
  testDir: 'qa',
  // One retry in CI: a single network blip should not page anyone.
  // A real break fails twice and still alerts.
  retries: isCI ? 1 : 0,
  reporter: isCI ? [['list'], ['html', { open: 'never' }]] : 'list',
  // No platform suffix: baselines are always made in the Playwright Docker image
  // (npm run qa:visual), so one set of files is valid on every machine.
  snapshotPathTemplate: '{testDir}/__screenshots__/{testFileName}/{arg}{ext}',
  use: {
    baseURL: process.env.BASE_URL ?? 'https://flexdesk.local',
    ignoreHTTPSErrors: !isCI, // LocalWP uses a self-signed cert
    trace: isCI ? 'retain-on-failure' : 'off',
    screenshot: 'only-on-failure',
  },
  projects: [
    // Tracking + layout checks. Safe for the scheduled monitor.
    { name: 'chromium', testIgnore: /(visual|promo)\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
    // Self-contained browser logic (fake clock, no site, no network). Kept out of the monitor: it checks code, not a live page.
    { name: 'logic', testMatch: /promo\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
    // Screenshot comparison. Pre-deploy only: content edits would cause false alerts in the monitor.
    { name: 'visual', testMatch: /visual\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
  ],
});
