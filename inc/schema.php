<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * LocalBusiness JSON-LD on landing pages, built from the page's `location`.
 * One edit to a location updates the structured data on every LP that uses it.
 *
 * Priority 20: priority 1 is reserved for the tracking order (consent → dataLayer → GTM).
 * Structured data has no ordering need, so it goes after.
 */
add_action('wp_head', 'flexdesk_print_location_schema', 20);

function flexdesk_print_location_schema(): void
{
    if (!is_page_template('page-landing.php') || !function_exists('get_field')) {
        return;
    }

    $location = flexdesk_get_location((int) get_field('location'));
    if ($location === null) {
        return;
    }

    /**
     * Lets a client plugin change or drop the schema (return []), e.g. when Yoast
     * Local SEO already outputs LocalBusiness and the page would get it twice.
     */
    $schema = apply_filters('flexdesk/location_schema', flexdesk_location_schema($location), $location);
    if (!is_array($schema) || $schema === []) {
        return;
    }

    // wp_json_encode is the escaping step. Do NOT esc_html() the values first:
    // JSON would then contain "&amp;" literally. JSON_HEX_TAG turns < > into < >,
    // so a "</script>" inside any field cannot close the tag (XSS).
    echo '<script type="application/ld+json">'
        . wp_json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "</script>\n";
}

/**
 * Pure builder: location array in, schema array out. No globals, so it is easy to test.
 *
 * @param array{id:int,name:string,street_address:string,city:string,region:string,postal_code:string,country:string,phone:string} $location
 * @return array<string, mixed>
 */
function flexdesk_location_schema(array $location): array
{
    $location_url = (string) get_permalink($location['id']);

    // array_filter drops empty strings: Google prefers a missing property to an empty one.
    $address = array_filter([
        '@type'           => 'PostalAddress',
        'streetAddress'   => $location['street_address'],
        'addressLocality' => $location['city'],
        'addressRegion'   => $location['region'],
        'postalCode'      => $location['postal_code'],
        'addressCountry'  => $location['country'],
    ], static fn (string $v): bool => $v !== '');

    return array_filter([
        '@context'  => 'https://schema.org',
        '@type'     => 'LocalBusiness',
        // Stable @id: every LP for this location points at the same business entity.
        '@id'       => $location_url . '#business',
        'name'      => $location['name'],
        'url'       => $location_url,
        'telephone' => $location['phone'],
        'image'     => (string) get_the_post_thumbnail_url($location['id'], 'full'),
        'address'   => $address,
    ], static fn (mixed $v): bool => $v !== '' && $v !== []);
}
