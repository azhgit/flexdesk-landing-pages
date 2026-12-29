<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Site icon (favicon): the FlexDesk logo instead of WordPress's default.
 *
 * Core prints the icon tags in wp_head (wp_site_icon) and answers /favicon.ico (do_favicon) only when a Site Icon is
 * set in Settings. This filter supplies the theme's own icon when none is set, so core's own code does the rest:
 * `<link rel="icon">` (32 and 192 px), `apple-touch-icon` (180 px), the Windows tile, and the /favicon.ico redirect
 * (without it, browsers that ask for /favicon.ico get the WordPress logo). A Site Icon chosen in wp-admin still wins.
 * The artwork is assets/img/site-icon.svg: the ring-and-line mark from header-landing.php on the midnight colour.
 *
 * Core passes its own default (the WordPress logo, for /favicon.ico) as `$url` when no Site Icon is set, so `$url` is
 * not a safe "is one set?" test: the `site_icon` option is.
 *
 * @param string $url  Icon URL core found, or its default.
 * @param int    $size Requested size in pixels.
 */
function flexdesk_site_icon_url(string $url, int $size): string
{
    if ((int) get_option('site_icon') > 0) {
        return $url;
    }

    // Pick the smallest file that is at least as large as the request.
    $file = match (true) {
        $size <= 32  => 'site-icon-32.png',
        $size <= 180 => 'site-icon-180.png',
        $size <= 192 => 'site-icon-192.png',
        default      => 'site-icon-512.png',
    };

    return get_template_directory_uri() . '/assets/img/' . $file;
}
add_filter('get_site_icon_url', 'flexdesk_site_icon_url', 10, 2);
