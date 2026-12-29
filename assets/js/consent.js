/**
 * Cookie consent banner (markup: inc/consent.php).
 *
 * Shows the banner when no valid choice is stored, stores the choice, and sends a Consent
 * Mode v2 update. The same stored value is re-applied in <head> before GTM loads on the next
 * page (inc/tracking.php), so keep KEY, the { v, t, ok } shape and MAX_AGE in sync there.
 */
(() => {
  const KEY = 'flexdesk_consent';
  const MAX_AGE = 180 * 24 * 60 * 60 * 1000; // 180 days
  const banner = document.getElementById('consent');
  if (!banner) return;

  const stored = () => {
    try {
      const c = JSON.parse(localStorage.getItem(KEY) || 'null');
      return c && c.v === 1 && Date.now() - c.t < MAX_AGE ? c : null;
    } catch {
      return null; // storage blocked: ask again each page
    }
  };

  const choose = (ok) => {
    const state = ok ? 'granted' : 'denied';
    // gtag() is defined inline in <head> (inc/tracking.php) and pushes to the dataLayer.
    if (typeof window.gtag === 'function') {
      window.gtag('consent', 'update', {
        ad_storage: state, ad_user_data: state, ad_personalization: state, analytics_storage: state,
      });
    }
    try {
      localStorage.setItem(KEY, JSON.stringify({ v: 1, t: Date.now(), ok }));
    } catch { /* not stored: the banner returns on the next page */ }
    banner.hidden = true;
  };

  if (!stored()) banner.hidden = false;

  banner.addEventListener('click', (e) => {
    const button = e.target.closest('[data-consent]');
    if (button) choose(button.dataset.consent === 'accept');
  });

  // Footer "Cookie settings" reopens the banner so a visitor can change their mind.
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.consent-reopen')) return;
    banner.hidden = false;
    banner.querySelector('button').focus();
  });
})();
