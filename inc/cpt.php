<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * One `location` = one physical coworking space. Landing pages reference a
 * location, so pricing/address/booking URL change in one place for every LP.
 */
add_action('init', static function (): void {
    register_post_type('location', [
        'label'         => __('Locations', 'flexdesk'),
        'labels'        => ['singular_name' => __('Location', 'flexdesk')],
        'public'        => true,
        'show_in_rest'  => true,
        'menu_icon'     => 'dashicons-location',
        'supports'      => ['title', 'thumbnail', 'excerpt'],
        'rewrite'       => ['slug' => 'locations'],
        'has_archive'   => true,
    ]);
});

/**
 * "+14165550142" → "416 555 0142" for display. The tel: link keeps the E.164 value.
 * Non-North-American numbers are shown as stored.
 */
function flexdesk_phone_display(string $e164): string
{
    return preg_match('/^\+1(\d{3})(\d{3})(\d{4})$/', $e164, $m) === 1 ? "{$m[1]} {$m[2]} {$m[3]}" : $e164;
}

/**
 * Typed accessor so templates never touch raw meta keys.
 *
 * @return array{id:int,slug:string,name:string,street_address:string,city:string,region:string,postal_code:string,country:string,phone:string,booking_url:string,hours:string,transit:array{rail:?array{station:string,line:string,walk:int},surface:?array{kind:string,route:string,note:string},spur:?array{kind:string,label:string,note:string}}}|null
 */
function flexdesk_get_location(int|WP_Post|null $location): ?array
{
    $post = get_post($location);
    if (!$post instanceof WP_Post || $post->post_type !== 'location') {
        return null;
    }
    $field = static fn (string $key): string => function_exists('get_field')
        ? (string) (get_field($key, $post->ID) ?? '')
        : (string) get_post_meta($post->ID, $key, true);

    return [
        'id'             => $post->ID,
        'slug'           => $post->post_name,
        'name'           => get_the_title($post),
        'street_address' => $field('street_address'),
        'city'           => $field('city'),
        'region'         => $field('region'),
        'postal_code'    => $field('postal_code'),
        'country'        => $field('country'),
        'phone'          => $field('phone'),
        'booking_url'    => $field('booking_url'),
        'hours'          => $field('hours'),
        // Each map slot is null when its key field is empty, so templates test one thing.
        'transit'        => [
            'rail'    => $field('rail_station') === '' ? null : [
                'station' => $field('rail_station'),
                'line'    => $field('rail_line'),
                'walk'    => (int) $field('rail_walk'),
            ],
            'surface' => $field('surface_kind') === '' || $field('surface_route') === '' ? null : [
                'kind'  => $field('surface_kind'),
                'route' => $field('surface_route'),
                'note'  => $field('surface_note'),
            ],
            'spur'    => $field('spur_kind') === '' ? null : [
                'kind'  => $field('spur_kind'),
                'label' => $field('spur_label'),
                'note'  => $field('spur_note'),
            ],
        ],
    ];
}
