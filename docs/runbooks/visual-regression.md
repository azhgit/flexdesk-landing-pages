# Runbook: visual regression

Test: `qa/visual.spec.ts`. Runner: `qa/visual.sh` (Docker). Playwright project: `visual`.

## What it does

Takes a full-page screenshot of one LP at 375, 768 and 1440px and compares it to a committed baseline in `qa/__screenshots__/visual.spec.ts/`. Any change above 0.1% of pixels fails the test and writes a diff image.

Verified 2026-11-27: adding `body{padding-top:2px}` changed 6% of pixels at 375px, so the test failed as expected. Two runs with no change passed.

## Baselines

12 files in `qa/__screenshots__/visual.spec.ts/`, made 2026-11-29 in Docker (Playwright 1.65.1, `-noble` image) from the local site:

| LP | Why it is covered |
| --- | --- |
| `toronto-king-west` | Variant A, experiment running, rail + streetcar + parking on the map |
| `toronto-king-west-b` | Variant B of the same test |
| `vancouver-gastown` | Form first, then Calendly (the iframe appears only after a lead, so not in the shot) |
| `calgary-beltline` | No experiment, no rail line on the map (bus + parking only) |

Each at 375, 768 and 1440px. Reviewed by eye before committing (fonts, photos and map loaded; no consent bar). A second compare run right after: 12 of 12 passed, so the shots are stable. Then `body{padding-top:2px}` added to `main.css` for one run: `toronto-king-west` failed at all 3 widths (375px: 5% of pixels, 768px: 3%, page 2px taller); CSS restored, passed again.

## When to run it

Before every deploy that touches CSS, templates or `template-parts/`. Not in the scheduled monitor: editors change promo copy on production, and every copy change would become a false alert.

## Commands

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
LP_PATH=/toronto-king-west/ npm run qa:visual          # compare one LP
LP_PATH=/toronto-king-west/ npm run qa:visual:update   # accept the current look as the new baseline
npx playwright show-report                             # open the diff (expected / actual / diff)

# All 4 LPs (the spec takes one LP_PATH per run)
for lp in toronto-king-west toronto-king-west-b vancouver-gastown calgary-beltline; do
  LP_PATH=/$lp/ npm run -s qa:visual || break
done
```

Docker Desktop must be running.

## Small visual changes pass the tolerance (found 2026-11-30)

The ghost-grid edge fade (`DESIGN.md`, Known gaps) changed a few thousand pixels per page. That is below `maxDiffPixelRatio: 0.001` of a full-page screenshot, so:

- `npm run qa:visual` **passed** against the old baselines, and
- `npm run qa:visual:update` (`--update-snapshots`, which means "changed") **rewrote nothing**.

To make the baselines match a small deliberate change, force it: `LP_PATH=/<lp>/ qa/visual.sh --update-snapshots=all` for each of the 4 LPs, then run the compare loop twice (both must pass). Do this after any deliberate visual change that is smaller than the tolerance, or the next real diff is measured against a stale picture. The tolerance is also the limit of this test: a 2 px shift is caught, an edge fade is not.

## Design decisions

- **Docker, not the Mac.** The theme uses `system-ui` fonts. macOS and Linux render them differently, so a baseline from one OS always fails on the other. `qa/visual.sh` runs the official `mcr.microsoft.com/playwright` image, pinned to the same version as `@playwright/test`.
- **No platform suffix** in `snapshotPathTemplate`: one baseline set, because it is always made in Docker.
- **Vendor tags blocked.** GTM can inject consent banners or chat widgets that change between runs.
- **iframes masked.** Calendly renders differently each time.
- **Lazy images loaded first.** The test scrolls the page before the screenshot.
- **Tolerance 0.001** (0.1% of pixels): absorbs anti-aliasing noise, still catches a 2px shift.

## Limits

- **Regression, not design fidelity.** The test catches "it changed". It does not prove "it matches the Figma mockup". For fidelity, compare by hand against the Figma frame at the same widths (overlay at 50% opacity), then accept that version as the baseline.
- **Baselines depend on content.** Baselines come from the local DB. Staging has different content, so these baselines do not apply there. A CI version needs a staging site with fixed test content.

## Reviewing a failure

1. Run `npx playwright show-report` and open the failing test.
2. Look at the diff image. Red pixels show what moved.
3. Intended change? Run `qa:visual:update` and commit the new baseline in the same PR as the CSS change. The reviewer then sees the before/after images in the PR diff.
4. Unintended change? Fix the CSS. Do not update the baseline.
