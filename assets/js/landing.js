/**
 * Landing page UI behavior (not tracking: tracking.js stays the tracking layer).
 *
 * Links to the tour form (`a[href="#tour"]`: the hero offer and the closing CTA). A plain anchor
 * puts the top of the form box at the top of the window. On wide screens the form is docked inside
 * the hero, so that cut the headline and the map in half. Instead:
 *   - the whole form, submit button included, fits on the first screen (form docked in the hero)
 *     → scroll to the top of the page, so headline, map and form show together;
 *   - otherwise (phones and tablets, form below the hero; or the Calendly step after a lead)
 *     → scroll the tour section into view, 16px below the top of the window.
 * Then put the cursor in Name, without a second scroll.
 *
 * Without JS the #tour anchor still works. This focus does not fire form_start: tracking.js fires
 * it on the first input, not on focus.
 */
(() => {
  const tour = document.getElementById('tour');
  if (!tour) return;

  const GAP = 16;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Page Y of an element's edge, independent of the current scroll position.
  const pageY = (el, edge) => el.getBoundingClientRect()[edge] + window.scrollY;

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href="#tour"]');
    // Leave modified clicks (new tab, etc.) to the browser.
    if (!link || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();

    const form = tour.querySelector('form.tour-form:not([hidden])');
    const submit = form?.querySelector('button[type=submit]');
    const fitsFirstScreen = submit && pageY(submit, 'bottom') <= window.innerHeight;
    const top = fitsFirstScreen ? 0 : Math.max(0, pageY(tour, 'top') - GAP);

    window.scrollTo({ top, behavior: reduceMotion ? 'auto' : 'smooth' });
    form?.querySelector('[name=name]')?.focus({ preventScroll: true });
  });
})();
