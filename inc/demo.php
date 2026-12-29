<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Demo mode: one switch for the public portfolio demo.
 *
 *   define('FLEXDESK_DEMO_MODE', true); // wp-config.php
 *
 * When on:
 *   1. Every page shows a "fictional brand" notice (wp_body_open).
 *   2. Every page is noindex, nofollow (wp_robots), so the demo never competes in search
 *      with a real business that has a similar name.
 *   3. The lead endpoint stores and sends nothing (see inc/lead-form.php), so the notice's
 *      promise is true. Tracking still runs: generate_lead and event_id work as normal.
 *
 * One switch on purpose: the notice, noindex and "no data sent" must never disagree.
 */
function flexdesk_is_demo(): bool
{
    return defined('FLEXDESK_DEMO_MODE') && FLEXDESK_DEMO_MODE === true;
}

add_filter('wp_robots', static function (array $robots): array {
    if (flexdesk_is_demo()) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
    }
    return $robots;
});

// Priority 20: after the GTM <noscript> iframe (priority 10), so it stays the first thing in <body>.
add_action('wp_body_open', static function (): void {
    if (!flexdesk_is_demo()) {
        return;
    }
    // Keep this true. Without a demo webhook the lead form stores nothing. With one (a plugin
    // hooked to flexdesk/demo_lead_created), the details go to a demo spreadsheet the developer
    // can read, so the notice must say so. On the Vancouver page the form also opens a real
    // Calendly booking, prefilled with name and email. docs/runbooks/demo-site.md
    $notice = has_action('flexdesk/demo_lead_created')
        ? __('Portfolio demo: FlexDesk is a fictional brand. Do not enter real details: the form writes them to a demo spreadsheet that the developer can read. On the Vancouver page, your name and email then prefill a real Calendly booking with the developer.', 'flexdesk')
        : __('Portfolio demo: FlexDesk is a fictional brand. Forms do not store your details. On the Vancouver page, your name and email then prefill a real Calendly booking with the developer.', 'flexdesk');
    printf('<div class="demo-notice" role="note">%s</div>', esc_html($notice));
}, 20);
