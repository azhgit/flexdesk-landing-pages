<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['script', 'style', 'search-form', 'gallery', 'caption']);
    add_image_size('flexdesk-hero', 1600, 900, true);
});

// Trim default WP front-end weight: every KB matters for mobile LCP on Ads traffic.
add_action('init', static function (): void {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
});

// Preload the display face: on landing pages the H1 (set in it) is the LCP element.
// Priority 2: after the consent → dataLayer → GTM block at priority 1 (inc/tracking.php).
add_action('wp_head', static function (): void {
    printf(
        '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
        esc_url(get_template_directory_uri() . '/assets/fonts/barlow-condensed-700.woff2')
    );
}, 2);

add_action('wp_enqueue_scripts', static function (): void {
    $uri = get_template_directory_uri();
    $dir = get_template_directory();

    wp_enqueue_style('flexdesk', "$uri/assets/css/main.css", [], (string) filemtime("$dir/assets/css/main.css"));

    // No jQuery dependency; defer so it never blocks render.
    wp_enqueue_script('flexdesk-tracking', "$uri/assets/js/tracking.js", [], (string) filemtime("$dir/assets/js/tracking.js"), [
        'strategy'  => 'defer',
        'in_footer' => true,
    ]);
    // Landing page UI: "Book a tour" links scroll to the form and focus Name (not tracking).
    wp_enqueue_script('flexdesk-landing', "$uri/assets/js/landing.js", [], (string) filemtime("$dir/assets/js/landing.js"), [
        'strategy'  => 'defer',
        'in_footer' => true,
    ]);
    // Consent banner (inc/consent.php). Deferred: a stored choice is already applied in <head>.
    wp_enqueue_script('flexdesk-consent', "$uri/assets/js/consent.js", [], (string) filemtime("$dir/assets/js/consent.js"), [
        'strategy'  => 'defer',
        'in_footer' => true,
    ]);
    // No nonce here: this data is printed into cached HTML, where a nonce expires (see inc/lead-form.php).
    wp_localize_script('flexdesk-tracking', 'FLEXDESK', [
        'leadEndpoint' => esc_url_raw(rest_url('flexdesk/v1/lead')),
    ]);

    if (!is_admin()) {
        wp_dequeue_style('wp-block-library'); // classic theme, no blocks on LPs
        wp_dequeue_style('global-styles');
    }
}, 20);
