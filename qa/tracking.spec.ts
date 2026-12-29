/**
 * Pre-launch QA: every LP must render at 3 widths and fire its conversions.
 * Run: BASE_URL=https://staging.example.com LP_PATH=/toronto-king-st/ npx playwright test --trace off
 */
import { test, expect, type Page } from '@playwright/test';

const LP = process.env.LP_PATH ?? '/';
type DLEvent = { event?: string; [k: string]: unknown };

const events = (page: Page) => page.evaluate(() => (window as unknown as { dataLayer: DLEvent[] }).dataLayer);

// Scheduled monitoring runs against production. Block GTM / GA4 / Ads requests so the
// bot's fake leads never reach analytics or Ads bidding. The dataLayer still fills,
// because the theme pushes to it before (and without) gtm.js loading.
const VENDOR_TAGS = /(googletagmanager\.com|google-analytics\.com|analytics\.google\.com|googleadservices\.com|doubleclick\.net)/;
if (process.env.BLOCK_VENDOR_TAGS === '1') {
  test.beforeEach(async ({ page }) => {
    await page.route(VENDOR_TAGS, (route) => route.abort());
  });
}

// Behave like a returning visitor who already declined cookies: the consent bar stays hidden
// (it would otherwise sit over the form on small screens) and no tag gets analytics consent.
// The banner itself is tested in qa/consent.spec.ts.
test.beforeEach(async ({ page }) => {
  await page.addInitScript(() => {
    localStorage.setItem('flexdesk_consent', JSON.stringify({ v: 1, t: Date.now(), ok: false }));
  });
});

for (const width of [375, 768, 1440]) {
  test(`renders at ${width}px without horizontal scroll`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    await page.goto(LP);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);
    await page.screenshot({ path: `qa/screens/${width}.png`, fullPage: true });
  });
}

// Chrome autofill fills a rendered honeypot (even off-screen) with the visitor's name, and the
// server then drops a real lead as a bot. Keep it not rendered. docs/runbooks/gtm-ga4-setup.md
test('honeypot is not rendered, so autofill cannot fill it', async ({ page }) => {
  await page.goto(LP);
  const hp = page.locator('form.tour-form [name=fd_hp]');
  await expect(hp).toHaveCount(1);
  expect(await hp.evaluate((el) => el.getClientRects().length)).toBe(0);
});

// Lighthouse SEO fails without it. Exactly one: an SEO plugin plus the theme would print two.
test('has exactly one meta description, 160 characters or less', async ({ page }) => {
  await page.goto(LP);
  const meta = page.locator('head meta[name="description"]');
  await expect(meta).toHaveCount(1);
  const content = (await meta.getAttribute('content')) ?? '';
  expect(content.length).toBeGreaterThan(0);
  expect(content.length).toBeLessThanOrEqual(160);
});

test('page context is pushed before GTM', async ({ page }) => {
  await page.goto(`${LP}?gclid=TEST123&utm_source=google&utm_medium=cpc`);
  const dl = await events(page);
  const ctxIdx = dl.findIndex((e) => 'page_type' in e);
  const gtmIdx = dl.findIndex((e) => e.event === 'gtm.js');
  expect(ctxIdx).toBeGreaterThanOrEqual(0);
  if (gtmIdx >= 0) expect(ctxIdx).toBeLessThan(gtmIdx);
});

test('generate_lead fires once, only after server success, with gclid in payload', async ({ page }) => {
  let posted: Record<string, unknown> = {};
  await page.route('**/wp-json/flexdesk/v1/lead', async (route) => {
    posted = route.request().postDataJSON();
    await route.fulfill({ json: { ok: true, event_id: 'qa-evt-1', em_hash: 'x' } });
  });
  await page.goto(`${LP}?gclid=TEST123`);
  await page.fill('form.tour-form [name=name]', 'QA Bot');
  await page.fill('form.tour-form [name=email]', 'qa@example.com');
  const submit = page.locator('form.tour-form button[type=submit]');
  await submit.dblclick(); // double-submit must not double-count

  await expect.poll(async () => (await events(page)).filter((e) => e.event === 'generate_lead').length).toBe(1);
  expect(posted.gclid).toBe('TEST123');
  const lead = (await events(page)).find((e) => e.event === 'generate_lead');
  expect(lead).toMatchObject({ event_id: 'qa-evt-1', form_id: 'tour_request' });
});

test('failed submission does NOT count as a conversion', async ({ page }) => {
  await page.route('**/wp-json/flexdesk/v1/lead', (route) => route.fulfill({ status: 500, json: { message: 'boom' } }));
  await page.goto(LP);
  await page.fill('form.tour-form [name=name]', 'QA Bot');
  await page.fill('form.tour-form [name=email]', 'qa@example.com');
  await page.click('form.tour-form button[type=submit]');
  await expect.poll(async () => (await events(page)).some((e) => e.event === 'form_error')).toBe(true);
  expect((await events(page)).some((e) => e.event === 'generate_lead')).toBe(false);
});

// Calendly: the booking happens in Calendly's cross-domain iframe, so tracking.js listens
// for its postMessage. Simulate the message instead of booking a real meeting.
test('book_tour fires on a Calendly booking, and only from calendly.com', async ({ page }) => {
  await page.goto(LP);
  test.skip(await page.locator('.tour-schedule').count() === 0, 'No Calendly on this page');
  const send = (origin: string, uri: string) =>
    page.evaluate(([o, u]) => window.dispatchEvent(new MessageEvent('message', {
      origin: o,
      data: { event: 'calendly.event_scheduled', payload: { event: { uri: u } } },
    })), [origin, uri]);

  await send('https://evil.example', 'https://api.calendly.com/scheduled_events/FAKE');
  await send('https://calendly.com', 'https://api.calendly.com/scheduled_events/QA123');

  const tours = (await events(page)).filter((e) => e.event === 'book_tour');
  expect(tours).toHaveLength(1);
  expect(tours[0]).toMatchObject({ booking_platform: 'calendly', event_id: 'QA123' });
});

// Form first, then schedule: after server success the form gives way to Calendly, prefilled.
// Calendly's script is stubbed, so the test does not depend on (or book on) the real service.
test('after a lead, Calendly opens prefilled (form first, then schedule)', async ({ page }) => {
  await page.route('**/assets.calendly.com/assets/external/widget.js', (route) => route.fulfill({
    contentType: 'text/javascript',
    body: 'window.Calendly = { initInlineWidget: (o) => { window.__calendly = { url: o.url }; } };',
  }));
  await page.route('**/wp-json/flexdesk/v1/lead', (route) => route.fulfill({ json: { ok: true, event_id: 'qa-evt-2' } }));
  let calendlyRequested = false;
  page.on('request', (r) => { if (r.url().includes('assets.calendly.com')) calendlyRequested = true; });

  await page.goto(LP);
  test.skip(await page.locator('.tour-schedule').count() === 0, 'No Calendly on this page');
  expect(calendlyRequested).toBe(false); // nothing third-party before the visitor acts

  await page.fill('form.tour-form [name=name]', 'QA Bot');
  await page.fill('form.tour-form [name=email]', 'qa@example.com');
  await page.click('form.tour-form button[type=submit]');

  await expect(page.locator('.tour-schedule')).toBeVisible();
  await expect(page.locator('form.tour-form')).toBeHidden();
  await expect.poll(() => page.evaluate(() => (window as unknown as { __calendly?: unknown }).__calendly)).toBeTruthy();
  const cal = new URL(await page.evaluate(() => (window as unknown as { __calendly: { url: string } }).__calendly.url));
  expect(cal.searchParams.get('name')).toBe('QA Bot');
  expect(cal.searchParams.get('email')).toBe('qa@example.com');
  expect(cal.searchParams.get('hide_event_type_details')).toBe('1');
  expect((await events(page)).filter((e) => e.event === 'generate_lead')).toHaveLength(1);
});

// "Book a tour" links (#tour): land where the whole form is visible, cursor in Name.
// Desktop: the form is docked in the hero, so the page goes to the top (headline + map + form).
test('Book a tour link on desktop: back to the top, Name focused, no form_start yet', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(LP);
  await page.locator('a[href="#tour"]').last().scrollIntoViewIfNeeded(); // closing CTA, far down
  await page.locator('a[href="#tour"]').last().click();

  await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
  await expect(page.locator('form.tour-form [name=name]')).toBeFocused();
  expect((await events(page)).some((e) => e.event === 'form_start')).toBe(false); // focus is not a start

  await page.keyboard.type('Q');
  await expect.poll(async () => (await events(page)).filter((e) => e.event === 'form_start').length).toBe(1);
});

// Phone: the form is below the hero, so the page scrolls to the form itself.
test('Book a tour link on a phone: form at the top of the window, Name focused', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 });
  await page.goto(LP);
  await page.locator('a[href="#tour"]').first().click(); // hero offer

  await expect.poll(() => page.evaluate(() => Math.round(document.getElementById('tour')!.getBoundingClientRect().top)))
    .toBeLessThanOrEqual(20);
  await expect(page.locator('form.tour-form [name=name]')).toBeFocused();
});
