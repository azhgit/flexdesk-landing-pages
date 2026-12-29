<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Cookie consent banner (Consent Mode v2).
 *
 * Defaults are "denied" in inc/tracking.php. This banner is the only way consent becomes
 * "granted". Rules:
 *   - Accept and Reject are equally prominent (no dark pattern), neither uses the scarlet
 *     action ink (scarlet means "book a tour").
 *   - The choice is stored in localStorage (flexdesk_consent, 180 days) and re-applied in
 *     <head> before GTM loads (inc/tracking.php), so a returning visitor's first event
 *     already carries it.
 *   - Not a modal: the page stays usable. "Cookie settings" in the footer reopens it.
 *   - Hidden by default; assets/js/consent.js shows it only when no valid choice is stored.
 *     Without JavaScript no tag runs anyway, so no banner is needed.
 */
add_action('wp_body_open', static function (): void {
    ?>
<section id="consent" class="consent" aria-labelledby="consent-title" hidden>
    <div class="consent__text">
        <h2 id="consent-title"><?php esc_html_e('Cookies for measurement', 'flexdesk'); ?></h2>
        <p><?php esc_html_e('We use analytics and advertising cookies to see which ads bring visitors to this page. None are set until you choose.', 'flexdesk'); ?></p>
    </div>
    <div class="consent__actions">
        <button type="button" data-consent="reject"><?php esc_html_e('Reject', 'flexdesk'); ?></button>
        <button type="button" data-consent="accept"><?php esc_html_e('Accept', 'flexdesk'); ?></button>
    </div>
</section>
    <?php
}, 30);
