<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * REST endpoint for the tour form. The client only fires `generate_lead`
 * after this returns 200, so failed validation never counts as a conversion.
 * Returns an event_id used for dedup (GA4 / Ads / future offline import).
 */
add_action('rest_api_init', static function (): void {
    register_rest_route('flexdesk/v1', '/lead', [
        'methods'             => WP_REST_Server::CREATABLE,
        /*
         * Public on purpose: no nonce. LPs are served from the page cache, and an anonymous
         * wp_rest nonce expires after 12–24 h. A page cached longer than that embedded a dead
         * nonce, and every submission failed with 403: lost leads, no error anyone saw.
         * A nonce protects a logged-in user's session from CSRF. This endpoint uses no session
         * or privilege, and a bot can read a nonce from the page anyway, so it added no
         * protection. Abuse is handled by the rate limit, honeypot and validation below.
         */
        'permission_callback' => '__return_true',
        'args'                => [
            'name'        => ['type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'email'       => ['type' => 'string', 'required' => true, 'format' => 'email', 'sanitize_callback' => 'sanitize_email'],
            'team_size'   => ['type' => 'string', 'enum' => ['1', '2-5', '6-15', '16+'], 'default' => '1'],
            'location_id' => ['type' => 'string', 'sanitize_callback' => 'sanitize_title'],
            // 'elementor' is the page-builder comparison page (scripts/elementor-variant.php); it is a plain page, so the
            // value comes from its hidden field, not from ACF. Anything outside this list is rejected (400).
            'lp_variant'  => ['type' => 'string', 'enum' => ['a', 'b', 'elementor'], 'default' => 'a'],
            // Attribution captured client-side into a first-party cookie, sent as hidden fields.
            'gclid'       => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => ''],
            'gbraid'      => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => ''],
            'wbraid'      => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => ''],
            'utm'         => ['type' => 'object', 'default' => []],
            // Honeypot. Not "website": autofill fills that name and real leads were dropped.
            'fd_hp'       => ['type' => 'string', 'default' => ''],
        ],
        'callback'            => 'flexdesk_handle_lead',
    ]);
});

function flexdesk_handle_lead(WP_REST_Request $request): WP_REST_Response|WP_Error
{
    // Before any other check: honeypot hits and invalid emails count as attempts too.
    $retry_after = flexdesk_lead_rate_limit(flexdesk_lead_client_ip());
    if ($retry_after > 0) {
        // Non-2xx: tracking.js pushes form_error, never generate_lead, so no Ads conversion.
        $response = new WP_REST_Response([
            'code'    => 'rate_limited',
            'message' => __('Too many requests. Please try again later, or call us.', 'flexdesk'),
        ], 429);
        $response->header('Retry-After', (string) $retry_after);
        return $response;
    }

    if ($request->get_param('fd_hp') !== '') {
        // Bot: pretend success, but do not return an event_id so nothing is tracked.
        return new WP_REST_Response(['ok' => true], 200);
    }

    $email = (string) $request->get_param('email');
    if (!is_email($email)) {
        return new WP_Error('invalid_email', __('Please enter a valid email.', 'flexdesk'), ['status' => 422]);
    }

    $event_id = wp_generate_uuid4();
    $lead     = [
        'event_id'    => $event_id,
        'name'        => $request->get_param('name'),
        'email'       => $email,
        'team_size'   => $request->get_param('team_size'),
        'location_id' => $request->get_param('location_id'),
        'lp_variant'  => $request->get_param('lp_variant'),
        'gclid'       => $request->get_param('gclid'),
        'gbraid'      => $request->get_param('gbraid'),
        'wbraid'      => $request->get_param('wbraid'),
        'utm'         => array_map('sanitize_text_field', (array) $request->get_param('utm')),
        'created_at'  => gmdate('c'),
    ];

    if (flexdesk_is_demo()) {
        // Public demo: no email, no CRM hook (flexdesk/lead_created), no email hash (a hash of an
        // email is still personal data). event_id is returned, so generate_lead still fires.
        // flexdesk/demo_lead_created is the one exception: a plugin can send demo leads to a
        // demo-only spreadsheet. The demo notice says so (inc/demo.php).
        do_action('flexdesk/demo_lead_created', $lead);

        return new WP_REST_Response([
            'ok'       => true,
            'event_id' => $event_id,
            'demo'     => true,
            // No 'message': tracking.js then shows its normal "Thanks! We'll confirm your tour…" text. The demo notice
            // at the top of every page already says that nothing is sent (inc/demo.php).
        ], 200);
    }

    /**
     * Integration point: HubSpot / OfficeRnD / Nexudus / Zapier webhook.
     * Hook in from a site-specific plugin so the theme stays client-agnostic.
     */
    do_action('flexdesk/lead_created', $lead);

    $sent = wp_mail(
        (string) get_option('admin_email'),
        sprintf('[Tour request] %s (%s)', $lead['name'], $lead['location_id'] ?: 'no location'),
        wp_json_encode($lead, JSON_PRETTY_PRINT) ?: ''
    );
    if (!$sent) {
        // Lead is still passed to the CRM hook above; log so care checks catch it.
        error_log('[flexdesk] wp_mail failed for lead ' . $event_id); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional ops log, not debug code
    }

    return new WP_REST_Response([
        'ok'       => true,
        'event_id' => $event_id,
        // SHA-256 of normalized email for Google Ads enhanced conversions (user_provided_data).
        'em_hash'  => hash('sha256', strtolower(trim($email))),
    ], 200);
}

/**
 * Fixed-window rate limit per client IP for the lead endpoint.
 *
 * The honeypot only stops bots that do not run JavaScript. A headless browser leaves the
 * hidden field empty, gets a 200, and tracking.js then fires generate_lead: a fake Google
 * Ads conversion that skews bidding. Counting every attempt per IP caps that damage.
 *
 * Tune per site: add_filter('flexdesk/lead_rate_limit', fn () => ['max' => 10, 'window' => HOUR_IN_SECONDS]);
 *
 * @return int 0 when the attempt is allowed, else seconds until the window resets.
 */
function flexdesk_lead_rate_limit(string $ip): int
{
    $limit  = (array) apply_filters('flexdesk/lead_rate_limit', ['max' => 5, 'window' => HOUR_IN_SECONDS]);
    $max    = max(1, (int) ($limit['max'] ?? 5));
    $window = max(1, (int) ($limit['window'] ?? HOUR_IN_SECONDS));

    // Keyed hash, never the raw IP: an IP address is personal data (PIPEDA / GDPR), and
    // without the site's secret salt the hash cannot be reversed by brute-forcing IPv4.
    $key = 'flexdesk_rl_' . substr(hash_hmac('sha256', $ip, wp_salt('nonce')), 0, 32);
    $now = time();

    $state = get_transient($key);
    if (!is_array($state) || (int) ($state['reset'] ?? 0) <= $now) {
        $state = ['count' => 0, 'reset' => $now + $window];
    }
    $state['count'] = (int) $state['count'] + 1;
    // Not atomic: two parallel requests can both read the same count. Fine for spam
    // control; an exact limit would need an atomic counter (wp_cache_incr with an object cache).
    set_transient($key, $state, max(1, $state['reset'] - $now));

    return $state['count'] > $max ? $state['reset'] - $now : 0;
}

/**
 * The client IP used for rate limiting.
 *
 * Defaults to REMOTE_ADDR. X-Forwarded-For is NOT trusted by default: any client can send
 * it and change it on every request to bypass the limit. Behind a proxy or CDN, a
 * site-specific plugin returns the header that the proxy sets and the client cannot forge:
 *
 *   add_filter('flexdesk/lead_client_ip', fn ($ip) => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip); // Cloudflare
 */
function flexdesk_lead_client_ip(): string
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $ip = (string) apply_filters('flexdesk/lead_client_ip', $ip);

    // Invalid or missing: one shared bucket, so a broken proxy setup fails safe (limited).
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : 'unknown';
}
