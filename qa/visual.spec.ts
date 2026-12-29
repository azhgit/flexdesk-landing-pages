/**
 * Visual regression: compare each LP against committed baseline screenshots at 3 widths.
 * Catches unintended layout changes (the "two pixels off" kind) before a deploy.
 * Run in Docker so fonts render the same on every machine: npm run qa:visual
 * Runbook: docs/runbooks/visual-regression.md
 */
import { test, expect, type Page } from '@playwright/test';

const LP = process.env.LP_PATH ?? '/';
const slug = LP.replace(/^\/|\/$/g, '').replace(/[^a-z0-9-]+/gi, '-') || 'home';

// GTM can inject consent banners or chat widgets that change between runs. Block it so
// the screenshot shows only what the theme renders.
const VENDOR_TAGS = /(googletagmanager\.com|google-analytics\.com|analytics\.google\.com|googleadservices\.com|doubleclick\.net)/;

// Lazy images below the fold load only when scrolled into view. Scroll through the page
// first, so a full-page screenshot never catches a half-loaded image.
async function loadLazyContent(page: Page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += window.innerHeight) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 100));
    }
    window.scrollTo(0, 0);
  });
  await page.waitForLoadState('networkidle');
  await page.evaluate(() => document.fonts.ready);
}

for (const width of [375, 768, 1440]) {
  test(`${slug} matches baseline at ${width}px`, async ({ page }) => {
    await page.route(VENDOR_TAGS, (route) => route.abort());
    // Returning visitor who declined: the consent bar is not part of the baseline.
    await page.addInitScript(() => localStorage.setItem('flexdesk_consent', JSON.stringify({ v: 1, t: Date.now(), ok: false })));
    await page.setViewportSize({ width, height: 900 });
    await page.goto(LP);
    await loadLazyContent(page);

    await expect(page).toHaveScreenshot(`${slug}-${width}.png`, {
      fullPage: true,
      animations: 'disabled',
      caret: 'hide',
      // Third-party embeds (Calendly) render differently each time: mask them.
      mask: [page.locator('iframe')],
      // Tiny tolerance for anti-aliasing only. A real 2px shift changes far more pixels.
      maxDiffPixelRatio: 0.001,
    });
  });
}
