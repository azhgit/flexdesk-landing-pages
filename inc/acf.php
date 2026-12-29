<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

// Field groups live in the theme's acf-json/ so they deploy with Git, not by clicking in prod.
add_filter('acf/settings/save_json', static fn (): string => get_template_directory() . '/acf-json');
add_filter('acf/settings/load_json', static function (array $paths): array {
    $paths[] = get_template_directory() . '/acf-json';
    return $paths;
});

/**
 * Also registered in PHP so the demo works on a fresh install before syncing JSON.
 * Requires ACF Pro (Flexible Content).
 */
add_action('acf/include_fields', static function (): void {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key'      => 'group_flexdesk_location',
        'title'    => 'Location details',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'location']]],
        'fields'   => [
            // Address fields are split (not one textarea) so they map 1:1 to schema.org PostalAddress.
            ['key' => 'field_loc_street', 'name' => 'street_address', 'label' => 'Street address', 'type' => 'text', 'instructions' => 'e.g. 123 King St W, Suite 400'],
            ['key' => 'field_loc_city', 'name' => 'city', 'label' => 'City', 'type' => 'text', 'required' => 1],
            ['key' => 'field_loc_region', 'name' => 'region', 'label' => 'Province / state', 'type' => 'text', 'instructions' => 'Two-letter code, e.g. ON, BC, NY'],
            ['key' => 'field_loc_postal', 'name' => 'postal_code', 'label' => 'Postal / ZIP code', 'type' => 'text'],
            ['key' => 'field_loc_country', 'name' => 'country', 'label' => 'Country', 'type' => 'select', 'choices' => ['CA' => 'Canada', 'US' => 'United States'], 'default_value' => 'CA'],
            ['key' => 'field_loc_phone', 'name' => 'phone', 'label' => 'Phone (E.164)', 'type' => 'text'],
            ['key' => 'field_loc_booking', 'name' => 'booking_url', 'label' => 'Calendly / booking URL', 'type' => 'url'],
            ['key' => 'field_loc_hours', 'name' => 'hours', 'label' => 'Hours', 'type' => 'textarea', 'rows' => 2, 'new_lines' => '', 'instructions' => 'Two short lines, e.g. "Hot desks 8 am-8 pm, Mon-Fri" and "Members 24/7".'],

            /*
             * Getting there. The hero transit diagram has three fixed slots, so the fields mirror
             * them instead of a free-form repeater: every slot has a known position, colour and
             * label place on the map. Any slot can stay empty; the map draws only what is filled.
             * Ink = mode, not agency: amber rail, scarlet surface (also the action), cobalt parking,
             * green bike.
             */
            ['key' => 'field_loc_tab_transit', 'label' => 'Getting there', 'type' => 'tab'],
            ['key' => 'field_loc_rail_station', 'name' => 'rail_station', 'label' => 'Rail station', 'type' => 'text', 'instructions' => 'Nearest subway / SkyTrain station, e.g. "King Station". Empty = no rail line on the map.'],
            ['key' => 'field_loc_rail_line', 'name' => 'rail_line', 'label' => 'Rail line', 'type' => 'text', 'instructions' => 'e.g. "Line 1" or "SkyTrain". A number in it becomes the line bullet.'],
            ['key' => 'field_loc_rail_walk', 'name' => 'rail_walk', 'label' => 'Walk from the station (minutes)', 'type' => 'number', 'min' => 1, 'max' => 30],
            ['key' => 'field_loc_surface_kind', 'name' => 'surface_kind', 'label' => 'Street transit', 'type' => 'select', 'choices' => ['' => 'None', 'streetcar' => 'Streetcar', 'bus' => 'Bus'], 'default_value' => ''],
            ['key' => 'field_loc_surface_route', 'name' => 'surface_route', 'label' => 'Route', 'type' => 'text', 'instructions' => 'Short, e.g. "504 King" or "17 Ave SW".'],
            ['key' => 'field_loc_surface_note', 'name' => 'surface_note', 'label' => 'Where it stops', 'type' => 'text', 'instructions' => 'e.g. "at the door", "one block away".'],
            ['key' => 'field_loc_spur_kind', 'name' => 'spur_kind', 'label' => 'Parking or bike', 'type' => 'select', 'choices' => ['' => 'None', 'parking' => 'Parking', 'bike' => 'Bike storage'], 'default_value' => ''],
            ['key' => 'field_loc_spur_label', 'name' => 'spur_label', 'label' => 'Label', 'type' => 'text', 'instructions' => 'e.g. "Paid parking", "Bike storage".'],
            ['key' => 'field_loc_spur_note', 'name' => 'spur_note', 'label' => 'Where', 'type' => 'text', 'instructions' => 'e.g. "next door", "underground".'],
        ],
    ]);

    acf_add_local_field_group([
        'key'      => 'group_flexdesk_landing',
        'title'    => 'Landing page',
        'location' => [[['param' => 'page_template', 'operator' => '==', 'value' => 'page-landing.php']]],
        'fields'   => [
            ['key' => 'field_lp_location', 'name' => 'location', 'label' => 'Location', 'type' => 'post_object', 'post_type' => ['location'], 'return_format' => 'id', 'required' => 1],
            ['key' => 'field_lp_experiment', 'name' => 'experiment_id', 'label' => 'Experiment ID', 'type' => 'text', 'instructions' => 'e.g. hero-headline-2026-12. Leave empty for no test.'],
            ['key' => 'field_lp_variant', 'name' => 'lp_variant', 'label' => 'Variant', 'type' => 'select', 'choices' => ['a' => 'A (control)', 'b' => 'B'], 'default_value' => 'a'],
            // Not required: empty = a sentence built from the location (inc/seo.php), so a new LP is never without one.
            ['key' => 'field_lp_meta_description', 'name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'rows' => 2, 'new_lines' => '', 'maxlength' => 160, 'instructions' => 'Search result snippet, max 160 characters. Leave empty to use "Coworking at {location} in {city}…". Ignored when Yoast or Rank Math is active.'],
            [
                'key'          => 'field_lp_sections',
                'name'         => 'sections',
                'label'        => 'Sections',
                'type'         => 'flexible_content',
                'button_label' => 'Add section',
                'layouts'      => [
                    // Optional, first in the page. Dates are Y-m-d; empty start = started, empty end = no expiry.
                    // The link is a text field, not 'url': ACF's url type rejects #tour and /paths/ and the editor could not save.
                    // The template runs esc_url(), which also drops javascript: and other unsafe schemes.
                    // The check is flexdesk_promo_is_active() in inc/promo.php (site time zone).
                    'layout_promo_banner' => [
                        'key' => 'layout_promo_banner', 'name' => 'promo_banner', 'label' => 'Promo banner', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_pb_text', 'name' => 'text', 'label' => 'Offer text', 'type' => 'text', 'required' => 1, 'maxlength' => 90, 'instructions' => 'e.g. "First month free at King West".'],
                            ['key' => 'field_pb_label', 'name' => 'link_label', 'label' => 'Link label', 'type' => 'text', 'default_value' => 'Book a tour'],
                            ['key' => 'field_pb_url', 'name' => 'link_url', 'label' => 'Link', 'type' => 'text', 'default_value' => '#tour', 'instructions' => 'A full address (https://...), a path (/book/) or #tour (scrolls to the form). Empty = no link.'],
                            ['key' => 'field_pb_start', 'name' => 'start_date', 'label' => 'Start date', 'type' => 'date_picker', 'display_format' => 'Y-m-d', 'return_format' => 'Y-m-d', 'instructions' => 'Empty = starts now.'],
                            ['key' => 'field_pb_end', 'name' => 'end_date', 'label' => 'End date (last day shown)', 'type' => 'date_picker', 'display_format' => 'Y-m-d', 'return_format' => 'Y-m-d', 'instructions' => 'Empty = never ends. Site time zone.'],
                        ],
                    ],
                    'layout_hero' => [
                        'key' => 'layout_hero', 'name' => 'hero', 'label' => 'Hero', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_hero_h', 'name' => 'headline', 'label' => 'Headline', 'type' => 'text', 'required' => 1],
                            ['key' => 'field_hero_sub', 'name' => 'subhead', 'label' => 'Subhead', 'type' => 'textarea', 'rows' => 2],
                            // The hero has no photo: the headline is the LCP element. The location photo
                            // shows in "Getting here". Fare + offer are content so variant B can swap them.
                            ['key' => 'field_hero_fare_label', 'name' => 'fare_label', 'label' => 'Fare label', 'type' => 'text', 'default_value' => 'Hot desks from'],
                            ['key' => 'field_hero_fare_value', 'name' => 'fare_value', 'label' => 'Fare value', 'type' => 'text', 'instructions' => 'e.g. "$299/mo". If the headline already states the price, show another fact here.'],
                            ['key' => 'field_hero_offer_label', 'name' => 'offer_label', 'label' => 'Offer label', 'type' => 'text', 'default_value' => 'Your first day'],
                            ['key' => 'field_hero_offer_value', 'name' => 'offer_value', 'label' => 'Offer value', 'type' => 'text', 'default_value' => 'Free'],
                        ],
                    ],
                    'layout_pricing' => [
                        'key' => 'layout_pricing', 'name' => 'pricing', 'label' => 'Pricing', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_pricing_intro', 'name' => 'intro', 'label' => 'Intro', 'type' => 'text', 'instructions' => 'One line beside the heading, e.g. contract terms.'],
                            [
                                'key' => 'field_pricing_plans', 'name' => 'plans', 'label' => 'Plans', 'type' => 'repeater', 'layout' => 'table',
                                'sub_fields' => [
                                    ['key' => 'field_plan_name', 'name' => 'name', 'label' => 'Name', 'type' => 'text'],
                                    ['key' => 'field_plan_price', 'name' => 'price', 'label' => 'Price', 'type' => 'text', 'instructions' => 'Number only, e.g. "$299" or "$1,150".'],
                                    ['key' => 'field_plan_from', 'name' => 'from', 'label' => '"from" price', 'type' => 'true_false', 'ui' => 1],
                                    ['key' => 'field_plan_note', 'name' => 'note', 'label' => 'Note', 'type' => 'text'],
                                ],
                            ],
                            ['key' => 'field_pricing_footnote', 'name' => 'footnote', 'label' => 'Footnote', 'type' => 'text'],
                        ],
                    ],
                    'layout_faq' => [
                        'key' => 'layout_faq', 'name' => 'faq', 'label' => 'FAQ', 'display' => 'block',
                        'sub_fields' => [[
                            'key' => 'field_faq_items', 'name' => 'items', 'label' => 'Items', 'type' => 'repeater',
                            'sub_fields' => [
                                ['key' => 'field_faq_q', 'name' => 'q', 'label' => 'Question', 'type' => 'text'],
                                ['key' => 'field_faq_a', 'name' => 'a', 'label' => 'Answer', 'type' => 'textarea'],
                            ],
                        ]],
                    ],
                    'layout_tour_form' => [
                        'key' => 'layout_tour_form', 'name' => 'tour_form', 'label' => 'Tour form + Calendly', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_tf_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'default_value' => 'See the space in person'],
                            ['key' => 'field_tf_note', 'name' => 'note', 'label' => 'Note', 'type' => 'text', 'default_value' => 'We confirm a time within one business day.'],
                            ['key' => 'field_tf_mode', 'name' => 'mode', 'label' => 'Mode', 'type' => 'select', 'choices' => ['form' => 'Lead form', 'calendly' => 'Calendly embed']],
                        ],
                    ],
                    // Reads the location's "Getting there" fields and photo; nothing to fill in but the title.
                    'layout_getting_here' => [
                        'key' => 'layout_getting_here', 'name' => 'getting_here', 'label' => 'Getting here', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_gh_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'default_value' => 'Getting here'],
                        ],
                    ],
                    'layout_closing' => [
                        'key' => 'layout_closing', 'name' => 'closing', 'label' => 'Closing band', 'display' => 'block',
                        'sub_fields' => [
                            ['key' => 'field_cl_text', 'name' => 'text', 'label' => 'Text', 'type' => 'text', 'instructions' => 'e.g. "Your first day at King West is free".'],
                            ['key' => 'field_cl_button', 'name' => 'button_label', 'label' => 'Button label', 'type' => 'text', 'default_value' => 'Book a tour'],
                        ],
                    ],
                ],
            ],
        ],
    ]);
});
