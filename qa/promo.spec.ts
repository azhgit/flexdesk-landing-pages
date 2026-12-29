import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Promo banner expiry in the browser (assets/js/promo.js). Self-contained: the banner markup is set
 * on a blank page and the real script runs against a fake clock, so no WordPress data is needed.
 * The PHP side (dates, time zone) is checked by `php qa/promo-logic.php`.
 */
const script = readFileSync(join(__dirname, '../assets/js/promo.js'), 'utf8');

// 2026-12-01 00:00:00 UTC, as printed by flexdesk_promo_until() for an end date of 2026-11-30 in a UTC site.
const UNTIL = Date.UTC(2026, 11, 1) / 1000;

async function open(page: import('@playwright/test').Page, now: string, attrs: string) {
  await page.clock.install({ time: new Date(now) });
  await page.setContent(`<main class="lp-main"><aside class="promo-banner" ${attrs}>Offer</aside><section>hero</section></main>`);
  await page.addScriptTag({ content: script });
}

test.describe('promo banner expiry (cached page)', () => {
  test('before the end moment the banner stays', async ({ page }) => {
    await open(page, '2026-11-30T23:59:59Z', `data-promo-until="${UNTIL}"`);
    await expect(page.locator('.promo-banner')).toHaveCount(1);
  });

  test('at the end moment the banner is removed', async ({ page }) => {
    await open(page, '2026-12-01T00:00:00Z', `data-promo-until="${UNTIL}"`);
    await expect(page.locator('.promo-banner')).toHaveCount(0);
  });

  test('long after the end the banner is removed', async ({ page }) => {
    await open(page, '2027-03-01T12:00:00Z', `data-promo-until="${UNTIL}"`);
    await expect(page.locator('.promo-banner')).toHaveCount(0);
  });

  test('no end date: no attribute, the banner always stays', async ({ page }) => {
    await open(page, '2030-01-01T00:00:00Z', '');
    await expect(page.locator('.promo-banner')).toHaveCount(1);
  });

  test('a bad attribute never removes the banner', async ({ page }) => {
    await open(page, '2030-01-01T00:00:00Z', 'data-promo-until="abc"');
    await expect(page.locator('.promo-banner')).toHaveCount(1);
  });
});
