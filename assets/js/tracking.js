/**
 * FlexDesk tracking layer. Pushes semantic events to dataLayer; GTM maps them to
 * GA4 / Google Ads. No vendor tags live here, so swapping GA4 for anything else
 * is a GTM change, not a deploy.
 */
(() => {
  'use strict';

  const dl = (window.dataLayer = window.dataLayer || []);
  const push = (event, params = {}) => dl.push({ event, ...params });
  const ATTR_COOKIE = 'fd_attr';
  const ATTR_DAYS = 90; // Google Ads click-through conversion window

  // --- 1. Attribution: capture click IDs + UTMs on landing, persist first-party ---
  const readAttr = () => {
    const m = document.cookie.match(new RegExp(`(?:^|; )${ATTR_COOKIE}=([^;]*)`));
    try { return m ? JSON.parse(decodeURIComponent(m[1])) : {}; } catch { return {}; }
  };
  const writeAttr = (data) => {
    const exp = new Date(Date.now() + ATTR_DAYS * 864e5).toUTCString();
    document.cookie = `${ATTR_COOKIE}=${encodeURIComponent(JSON.stringify(data))}; expires=${exp}; path=/; SameSite=Lax; Secure`;
  };

  const qs = new URLSearchParams(location.search);
  const incoming = {};
  for (const k of ['gclid', 'gbraid', 'wbraid']) if (qs.get(k)) incoming[k] = qs.get(k);
  const utm = {};
  for (const k of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']) if (qs.get(k)) utm[k] = qs.get(k);
  if (Object.keys(utm).length) incoming.utm = utm;
  // Last paid click wins; don't overwrite a stored gclid with an organic visit.
  const attr = Object.keys(incoming).length ? { ...readAttr(), ...incoming, ts: Date.now() } : readAttr();
  if (Object.keys(incoming).length) writeAttr(attr);

  // --- 2. Experiment exposure ---
  const ctx = dl.find((e) => e && 'page_type' in e) || {};
  if (ctx.experiment_id) push('experiment_view', { experiment_id: ctx.experiment_id, lp_variant: ctx.lp_variant });

  // --- 3. Click to call ---
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="tel:"]');
    if (a) push('click_to_call', { phone_location: ctx.location_id || null });
  });

  // --- 4. Section views (fires once per element at 50% visibility) ---
  const io = new IntersectionObserver((entries) => {
    for (const en of entries) {
      if (!en.isIntersecting) continue;
      const el = en.target;
      push(el.dataset.trackView, { plan_count: Number(el.dataset.planCount) || undefined });
      io.unobserve(el);
    }
  }, { threshold: 0.5 });
  document.querySelectorAll('[data-track-view]').forEach((el) => io.observe(el));

  // --- 5. Tour form: form_start, then generate_lead ONLY after server success ---
  document.querySelectorAll('form.tour-form').forEach((form) => {
    const formId = form.dataset.formId;
    const status = form.querySelector('.tour-form__status');
    for (const k of ['gclid', 'gbraid', 'wbraid']) if (form.elements[k] && attr[k]) form.elements[k].value = attr[k];

    // First input, not first focus: landing.js focuses Name when a "Book a tour" link is clicked,
    // and that alone is not starting the form. `input` also fires when the select changes.
    form.addEventListener('input', () => push('form_start', { form_id: formId }), { once: true });

    let inFlight = false;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (inFlight) return; // double-click guard = no duplicate conversions
      if (!form.checkValidity()) { form.reportValidity(); return; }

      inFlight = true;
      form.querySelector('button[type=submit]').disabled = true;
      status.textContent = 'Sending…';

      const body = Object.fromEntries(new FormData(form));
      body.utm = attr.utm || {};

      try {
        const res = await fetch(window.FLEXDESK.leadEndpoint, {
          method: 'POST',
          // No X-WP-Nonce: WordPress core rejects an expired one with 403 even for logged-out
          // visitors, and cached LP HTML outlives the nonce. See inc/lead-form.php.
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body),
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(json.message || `HTTP ${res.status}`);

        if (json.event_id) {
          push('generate_lead', {
            form_id: formId,
            lead_type: 'tour_request',
            event_id: json.event_id,
            team_size: body.team_size,
            // GTM user-provided-data variable reads this for Ads enhanced conversions.
            user_data: { sha256_email_address: json.em_hash },
          });
        }
        // A server message wins (demo mode explains that nothing was stored).
        const schedule = form.parentElement.querySelector('.tour-schedule');
        if (schedule && json.event_id) openSchedule(schedule, form, body, json.message);
        else status.textContent = json.message || "Thanks! We'll confirm your tour within one business day.";
        form.reset();
      } catch (err) {
        push('form_error', { form_id: formId, error_message: String(err.message).slice(0, 100) });
        status.textContent = 'Something went wrong. Please call us or try again.';
      } finally {
        inFlight = false;
        form.querySelector('button[type=submit]').disabled = false;
      }
    });
  });

  // --- 6. Form first, then schedule (locations with a Calendly URL) ---
  // The lead already counted (generate_lead). Now offer a time: swap the form for Calendly,
  // prefilled with name and email. Calendly's script loads only here, after a user action, so it
  // never weighs on the first paint and nothing third-party runs before the visitor acts.
  const CALENDLY_JS = 'https://assets.calendly.com/assets/external/widget.js';
  const loadCalendly = () => new Promise((resolve, reject) => {
    if (window.Calendly) return resolve(window.Calendly);
    const s = document.createElement('script');
    s.src = CALENDLY_JS;
    s.async = true;
    s.onload = () => (window.Calendly ? resolve(window.Calendly) : reject(new Error('Calendly missing')));
    s.onerror = () => reject(new Error('Calendly blocked'));
    document.head.appendChild(s);
  });

  const openSchedule = (schedule, form, body, serverMessage) => {
    form.hidden = true;
    schedule.hidden = false;
    // Wide screens: the docked ticket is too narrow for Calendly (min 320px), so the section takes
    // its own full-width row (CSS .lp-tour--calendly), then we scroll to it.
    form.closest('.lp-tour')?.classList.add('lp-tour--calendly');
    schedule.querySelector('.tour-schedule__status').textContent =
      `${serverMessage || 'Thanks, we have your details.'} Step 2 of 2: pick a time. Your details are already filled in.`;
    // Scroll to the whole ticket (title included), not to the schedule: the title and the step text stay in view
    // above the calendar. The 16px gap is CSS scroll-margin-top on .ticket.
    (form.closest('.ticket') || schedule).scrollIntoView({ behavior: 'smooth', block: 'start' });

    // Prefill through URL parameters: the widget's `prefill` option did not reach the iframe
    // (checked 2026-11-28: iframe src had no name/email). Encode with encodeURIComponent, not
    // URLSearchParams: its "+" for a space reached Calendly as a literal "+" ("Demo+Visitor").
    const q = (k, v) => `${k}=${encodeURIComponent(v || '')}`;
    const url = `${schedule.dataset.calendlyUrl}?${[
      q('hide_event_type_details', '1'), // the page already says what the tour is
      q('name', body.name),
      q('email', body.email),
    ].join('&')}`;
    schedule.querySelector('.tour-schedule__fallback a').href = url;
    loadCalendly()
      .then((Calendly) => Calendly.initInlineWidget({
        url,
        parentElement: schedule.querySelector('.tour-schedule__widget'),
      }))
      .catch(() => schedule.classList.add('tour-schedule--fallback')); // ad blocker: the link stays
  };

  // --- 7. Calendly: cross-domain iframe, so listen for its postMessage API ---
  window.addEventListener('message', (e) => {
    if (e.origin !== 'https://calendly.com' || !e.data?.event?.startsWith('calendly.')) return;
    if (e.data.event === 'calendly.event_scheduled') {
      const uri = e.data.payload?.event?.uri || '';
      push('book_tour', {
        booking_platform: 'calendly',
        event_id: uri.split('/').pop() || undefined, // stable per booking → dedup
      });
    }
  });
})();
