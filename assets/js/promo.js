/**
 * Promo banner expiry in the browser (template-parts/sections/promo-banner.php, inc/promo.php).
 *
 * The server decides "inside the dates" when it builds the page. A full-page cache keeps that HTML
 * after the end date, so the banner would stay. `data-promo-until` is a Unix time (seconds): the
 * moment the day after the end date starts in the site's time zone. Past it, remove the banner.
 * A Unix time has no time zone, so the visitor's own time zone does not matter.
 *
 * Removed, not hidden: the wide-screen grid rule `.lp-main:has(> .promo-banner)` then stops matching
 * and the hero moves back up. Not covered: a banner that has not started yet is not in the cached
 * HTML at all, so it appears only when the cache refreshes (docs/runbooks/promo-banner.md).
 */
(() => {
  const now = Date.now() / 1000;
  for (const banner of document.querySelectorAll('.promo-banner[data-promo-until]')) {
    const until = Number(banner.dataset.promoUntil);
    if (Number.isFinite(until) && until > 0 && now >= until) banner.remove();
  }
})();
