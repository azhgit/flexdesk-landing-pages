<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * <meta name="description"> for pages that have no SEO plugin doing it.
 *
 * Priority 2: priority 1 is reserved for the tracking order (consent → dataLayer → GTM).
 * The description is not a tag, so it only needs to be early in <head>, next to <title>.
 */
add_action('wp_head', 'flexdesk_print_meta_description', 2);

function flexdesk_print_meta_description(): void
{
    // An SEO plugin already prints one. Two descriptions on a page is an SEO error,
    // so the theme steps aside. Yoast defines WPSEO_VERSION; Rank Math has class RankMath.
    if (defined('WPSEO_VERSION') || class_exists('RankMath')) {
        return;
    }

    /**
     * Lets a client plugin change or drop the description (return '').
     */
    $description = (string) apply_filters('flexdesk/meta_description', flexdesk_meta_description());
    if ($description === '') {
        return;
    }

    // Escape late, on output. The value goes into an attribute, so esc_attr().
    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
}

/**
 * Where the text comes from, first match wins:
 * 1. Landing page: its own "Meta description" field.
 * 2. Landing page with an empty field: a sentence built from its location.
 * 3. Any other page or post: its manual excerpt.
 * 4. Front page: the site tagline (Settings → General).
 * Otherwise '' (no tag is better than a vague one: Google then picks text from the page).
 */
function flexdesk_meta_description(): string
{
    if (is_page_template('page-landing.php') && function_exists('get_field')) {
        $text = (string) get_field('meta_description');
        if ($text === '') {
            $location = flexdesk_get_location((int) get_field('location'));
            if ($location !== null) {
                $text = sprintf(
                    /* translators: 1: location name, e.g. "FlexDesk King West", 2: city */
                    __('Coworking at %1$s in %2$s. See desk and office prices, then book a tour.', 'flexdesk'),
                    $location['name'],
                    $location['city']
                );
            }
        }
        return flexdesk_clean_description($text);
    }

    if (is_singular() && has_excerpt()) {
        return flexdesk_clean_description(get_the_excerpt());
    }

    if (is_front_page()) {
        return flexdesk_clean_description(get_bloginfo('description'));
    }

    return '';
}

/**
 * Plain text, one line, at most 160 characters (Google cuts the snippet at about that length).
 * Cuts at a word boundary, so a word is never split in half.
 */
function flexdesk_clean_description(string $text, int $max = 160): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)));
    if (mb_strlen($text) <= $max) {
        return $text;
    }

    $cut  = mb_substr($text, 0, $max - 1);
    $last = mb_strrpos($cut, ' ');
    return rtrim($last === false ? $cut : mb_substr($cut, 0, $last), " ,.;:") . '…';
}
