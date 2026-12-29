<?php
/**
 * Landing page header: no site navigation (one goal per page).
 * Loaded by page-landing.php with get_header('landing', ['location' => ...]).
 *
 * @var array{location?: ?array} $args
 */

defined('ABSPATH') || exit;

$location = $args['location'] ?? null;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('lp'); ?>>
<?php wp_body_open(); ?>
<header class="lp-header">
    <span class="lp-logo">
        <svg viewBox="0 0 28 28" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="#fff" stroke-width="3.5"/><path d="M0 14h3.5M24.5 14H28" stroke="#e21d2d" stroke-width="3.5"/></svg>
        FlexDesk
    </span>
    <?php if ($location !== null) : ?>
        <p class="lp-header__place"><?php echo esc_html($location['name'] . ' · ' . $location['street_address']); ?></p>
        <?php if ($location['phone'] !== '') : ?>
            <a class="lp-phone" href="tel:<?php echo esc_attr($location['phone']); ?>" data-track="click_to_call">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/></svg>
                <span><span class="visually-hidden"><?php esc_html_e('Call', 'flexdesk'); ?> </span><?php echo esc_html(flexdesk_phone_display($location['phone'])); ?></span>
            </a>
        <?php endif; ?>
    <?php endif; ?>
</header>
