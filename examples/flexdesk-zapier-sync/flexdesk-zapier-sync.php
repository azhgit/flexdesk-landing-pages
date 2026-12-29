<?php
/**
 * Plugin Name: FlexDesk Zapier Sync (example)
 * Description: Posts each new FlexDesk lead to a Zapier "Catch Hook" webhook. Example of a client-specific integration that lives in a plugin, not in the theme.
 * Version:     1.0.0
 * Requires PHP: 8.3
 * Text Domain: flexdesk-zapier-sync
 *
 * Setup: add to wp-config.php
 *   define('FLEXDESK_ZAPIER_WEBHOOK', 'https://hooks.zapier.com/hooks/catch/123456/abcdef/');
 * No constant, or a URL that is not https: the plugin does nothing (fail closed).
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Send one lead to Zapier. Runs on the theme action `flexdesk/lead_created`.
 *
 * @param array<string, mixed> $lead Lead array built in inc/lead-form.php.
 */
function flexdesk_zapier_send(array $lead): void {
    $url = defined('FLEXDESK_ZAPIER_WEBHOOK') ? (string) FLEXDESK_ZAPIER_WEBHOOK : '';
    if (!str_starts_with($url, 'https://')) {
        return;
    }

    // Send only what the sheet or CRM needs. event_id lets Zapier skip duplicates
    // and lets a later offline-conversion import match the lead.
    $payload = [
        'event_id'    => $lead['event_id'] ?? '',
        'name'        => $lead['name'] ?? '',
        'email'       => $lead['email'] ?? '',
        'team_size'   => $lead['team_size'] ?? '',
        'location_id' => $lead['location_id'] ?? '',
        'lp_variant'  => $lead['lp_variant'] ?? '',
        'gclid'       => $lead['gclid'] ?? '',
        'gbraid'      => $lead['gbraid'] ?? '',
        'wbraid'      => $lead['wbraid'] ?? '',
        'utm'         => $lead['utm'] ?? [],
        'created_at'  => $lead['created_at'] ?? '',
    ];

    $response = wp_remote_post($url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode($payload),
        // Short timeout: a slow Zapier must not make the visitor wait on the form.
        'timeout' => 5,
    ]);

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) >= 300) {
        // The lead email still goes out from the theme. Log so the monthly care check sees it.
        error_log('[flexdesk-zapier] webhook failed for lead ' . ($payload['event_id'] ?: 'unknown')); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional ops log
    }
}
// Register only when an https webhook is set, so the theme's demo notice (has_action) stays true.
if (defined('FLEXDESK_ZAPIER_WEBHOOK') && str_starts_with((string) FLEXDESK_ZAPIER_WEBHOOK, 'https://')) {
    add_action('flexdesk/lead_created', 'flexdesk_zapier_send');
    // Demo mode never fires lead_created. It fires this one, so a demo can feed a demo-only Zap.
    add_action('flexdesk/demo_lead_created', 'flexdesk_zapier_send');
}
