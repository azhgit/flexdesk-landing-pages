/**
 * Consent Mode v2: the banner is the only way consent becomes "granted", and a stored choice
 * is applied in <head> before GTM loads (so even the first event of a page carries it).
 * Run: BASE_URL=https://flexdesk.local LP_PATH=/toronto-king-west/ npx playwright test qa/consent.spec.ts
 */
import { test, expect, type Page } from '@playwright/test';

const LP = process.env.LP_PATH ?? '/';

// Never send hits from tests: block Google endpoints. gtag() and the dataLayer still work.
const VENDOR_TAGS = /(googletagmanager\.com|google-analytics\.com|analytics\.google\.com|googleadservices\.com|doubleclick\.net)/;
test.beforeEach(async ({ page }) => {
  await page.route(VENDOR_TAGS, (route) => route.abort());
});

/** Consent commands in dataLayer order: gtag() pushes an Arguments object, so read it as an array. */
const consentLog = (page: Page) =>
  page.evaluate(() =>
    (window as unknown as { dataLayer: unknown[] }).dataLayer.map((e, i) => {
      const a = Array.from(e as ArrayLike<unknown>);
      if (a[0] === 'consent') return { i, cmd: a[1] as string, analytics: (a[2] as Record<string, string>).analytics_storage };
      if ((e as { event?: string }).event === 'gtm.js') return { i, cmd: 'gtm.js' };
      return null;
    }).filter(Boolean) as { i: number; cmd: string; analytics?: string }[],
  );

test('first visit: banner shows and consent stays denied until a choice', async ({ page }) => {
  await page.goto(LP);
  await expect(page.locator('#consent')).toBeVisible();
  const log = await consentLog(page);
  expect(log[0]).toMatchObject({ cmd: 'default', analytics: 'denied' });
  expect(log.some((c) => c.cmd === 'update')).toBe(false);
});

for (const [choice, state] of [['accept', 'granted'], ['reject', 'denied']] as const) {
  test(`${choice}: updates consent now, and before GTM on the next page`, async ({ page }) => {
    await page.goto(LP);
    await page.click(`#consent [data-consent=${choice}]`);
    await expect(page.locator('#consent')).toBeHidden();
    expect((await consentLog(page)).filter((c) => c.cmd === 'update').at(-1)).toMatchObject({ analytics: state });

    await page.reload();
    await expect(page.locator('#consent')).toBeHidden();       // choice remembered
    const log = await consentLog(page);
    const update = log.find((c) => c.cmd === 'update');
    const gtm = log.find((c) => c.cmd === 'gtm.js');
    expect(update).toMatchObject({ analytics: state });
    if (gtm) expect(update!.i).toBeLessThan(gtm.i);              // applied before GTM loads
  });
}

test('footer "Cookie settings" reopens the banner', async ({ page }) => {
  await page.addInitScript(() => localStorage.setItem('flexdesk_consent', JSON.stringify({ v: 1, t: Date.now(), ok: true })));
  await page.goto(LP);
  await expect(page.locator('#consent')).toBeHidden();
  await page.click('.consent-reopen');
  await expect(page.locator('#consent')).toBeVisible();
});

test('a choice older than 180 days asks again', async ({ page }) => {
  await page.addInitScript(() => localStorage.setItem('flexdesk_consent', JSON.stringify({ v: 1, t: Date.now() - 181 * 864e5, ok: true })));
  await page.goto(LP);
  await expect(page.locator('#consent')).toBeVisible();
  expect((await consentLog(page)).some((c) => c.cmd === 'update')).toBe(false);
});
