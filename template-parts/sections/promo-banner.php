<?php
/**
 * Promo banner: one line of offer text above the hero, shown only between start and end date.
 *
 * Outside the dates it prints nothing. The check runs when the page is built. With a full-page cache
 * the old HTML stays, so a banner with an end date also carries `data-promo-until` and assets/js/promo.js
 * removes it in the browser. See docs/runbooks/promo-banner.md.
 */

defined('ABSPATH') || exit;

$text  = (string) get_sub_field('text');
$label = (string) (get_sub_field('link_label') ?: __('Book a tour', 'flexdesk'));
// esc_url() here, once: it keeps #tour and /paths/, and returns '' for javascript: and similar, so no empty link is printed.
$url   = esc_url((string) get_sub_field('link_url'));
$start = (string) get_sub_field('start_date');
$end   = (string) get_sub_field('end_date');

if ($text === '' || !flexdesk_promo_is_active($start, $end)) {
    return;
}

// Only pages that print a banner load the script. It removes the banner after its end date, because a
// full-page cache keeps this HTML (inc/promo.php, assets/js/promo.js).
$until = flexdesk_promo_until($end);
if ($until !== null) {
    wp_enqueue_script(
        'flexdesk-promo',
        get_template_directory_uri() . '/assets/js/promo.js',
        [],
        (string) filemtime(get_template_directory() . '/assets/js/promo.js'),
        ['strategy' => 'defer', 'in_footer' => true]
    );
}
?>
<aside class="promo-banner" aria-label="<?php esc_attr_e('Promotion', 'flexdesk'); ?>"<?php echo $until !== null ? ' data-promo-until="' . esc_attr((string) $until) . '"' : ''; ?>>
    <p class="promo-banner__text"><?php echo esc_html($text); ?></p>
    <?php if ($url !== '') : ?>
        <a class="promo-banner__link" href="<?php echo $url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already esc_url()'d above. ?>"><?php echo esc_html($label); ?></a>
    <?php endif; ?>
</aside>
