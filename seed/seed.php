<?php
/**
 * Demo content seed: 3 locations, 4 landing pages (one A/B pair), a demo guide front page.
 *
 *   wp eval-file seed/seed.php           # create or update (idempotent)
 *   wp eval-file seed/seed.php reset     # delete everything this script created
 *   wp eval-file seed/seed.php force     # allow on a "production" environment
 *
 * Env: CALENDLY_URL (Vancouver booking widget; without it Vancouver uses the lead form),
 *      LOOM_URL (optional link on the demo guide).
 * Images: seed/images/{toronto,vancouver,calgary}.webp. A missing file gets a generated
 *      placeholder, so the seed works before the real photos exist.
 *
 * Idempotent: every item carries post meta _flexdesk_seed = <key>. A rerun updates in place,
 * never duplicates, and "reset" deletes only items with that meta.
 * Runbook: docs/runbooks/demo-site.md
 *
 * No declare(strict_types=1): `wp eval-file` runs this through eval(), where the declare would
 * have to be the very first statement, and it fails with a fatal error.
 */

// Inside the theme folder, this file is reachable over HTTP. Run only under WP-CLI.
defined('WP_CLI') || exit;

const FLEXDESK_SEED_META = '_flexdesk_seed';

$flexdesk_args = array_map('strtolower', (array) ($args ?? []));

if (wp_get_environment_type() === 'production' && !in_array('force', $flexdesk_args, true)) {
    WP_CLI::error('Environment type is "production". Refusing to seed. Add "force" if you really mean it.');
}
if (!function_exists('update_field')) {
    WP_CLI::error('ACF / Secure Custom Fields is not active.');
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

/** Post ID of the item with this seed key, or 0. */
function flexdesk_seed_find(string $key, string $post_type = 'any'): int
{
    $ids = get_posts([
        'post_type'      => $post_type,
        'post_status'    => 'any',
        'meta_key'       => FLEXDESK_SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only, tiny table
        'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- CLI only
        'fields'         => 'ids',
        'posts_per_page' => 1,
    ]);
    return (int) ($ids[0] ?? 0);
}

/** Create or update a post identified by its seed key. */
function flexdesk_seed_upsert(string $key, array $postarr): int
{
    $postarr['ID'] = flexdesk_seed_find($key, $postarr['post_type']);
    $id = $postarr['ID'] ? wp_update_post($postarr, true) : wp_insert_post($postarr, true);
    if (is_wp_error($id)) {
        WP_CLI::error("{$key}: " . $id->get_error_message());
    }
    update_post_meta($id, FLEXDESK_SEED_META, $key);
    WP_CLI::log(sprintf('%-8s %-24s #%d', $postarr['ID'] ? 'updated' : 'created', $key, $id));
    return (int) $id;
}

/** 1600×900 WebP placeholder with the city name, written to a temp file. */
function flexdesk_seed_placeholder(string $label, array $rgb): string
{
    $w = 1600;
    $h = 900;
    $img = imagecreatetruecolor($w, $h);
    for ($y = 0; $y < $h; $y++) { // vertical gradient, darker at the bottom
        $f = 1 - 0.45 * $y / $h;
        imageline($img, 0, $y, $w, $y, imagecolorallocate($img, (int) ($rgb[0] * $f), (int) ($rgb[1] * $f), (int) ($rgb[2] * $f)));
    }
    $white = imagecolorallocate($img, 255, 255, 255);
    $text  = "{$label} - placeholder photo";
    $font  = null;
    foreach (['/System/Library/Fonts/Supplemental/Arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'] as $candidate) {
        if (is_readable($candidate)) {
            $font = $candidate;
            break;
        }
    }
    if ($font !== null) {
        imagettftext($img, 48, 0, 80, $h - 100, $white, $font, $text);
    } else {
        imagestring($img, 5, 80, $h - 100, $text, $white);
    }
    $tmp = wp_tempnam('flexdesk-placeholder') . '.webp';
    imagewebp($img, $tmp, 80); // no imagedestroy(): GD images are objects since PHP 8.0, and it is deprecated in 8.5
    return $tmp;
}

/**
 * Attachment for a hero image. Reimports only when the source file changed, so dropping a
 * real photo into seed/images/ and rerunning replaces the placeholder.
 */
function flexdesk_seed_image(string $key, string $label, array $rgb): int
{
    $src      = __DIR__ . "/images/{$key}.webp";
    $is_photo = is_readable($src);
    $file     = $is_photo ? $src : flexdesk_seed_placeholder($label, $rgb);
    $hash     = md5_file($file) ?: '';
    $seed_key = "image-{$key}";

    $existing = flexdesk_seed_find($seed_key, 'attachment');
    if ($existing && get_post_meta($existing, '_flexdesk_seed_hash', true) === $hash) {
        WP_CLI::log(sprintf('%-8s %-24s #%d', 'kept', $seed_key, $existing));
        return $existing;
    }
    if ($existing) {
        wp_delete_attachment($existing, true);
    }

    // media_handle_sideload moves the file, so give it a copy.
    $tmp = wp_tempnam($key);
    copy($file, $tmp);
    $id = media_handle_sideload(['name' => "flexdesk-{$key}.webp", 'tmp_name' => $tmp], 0, "{$label} coworking space");
    if (is_wp_error($id)) {
        WP_CLI::error("{$seed_key}: " . $id->get_error_message());
    }
    update_post_meta($id, FLEXDESK_SEED_META, $seed_key);
    update_post_meta($id, '_flexdesk_seed_hash', $hash);
    update_post_meta($id, '_wp_attachment_image_alt', "Members working at FlexDesk {$label}");
    WP_CLI::log(sprintf('%-8s %-24s #%d (%s)', 'imported', $seed_key, $id, $is_photo ? 'photo' : 'placeholder'));
    return (int) $id;
}

// ---------------------------------------------------------------- reset

if (in_array('reset', $flexdesk_args, true)) {
    $ids = get_posts([
        'post_type'      => 'any',
        'post_status'    => 'any',
        'meta_key'       => FLEXDESK_SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only
        'fields'         => 'ids',
        'posts_per_page' => -1,
    ]);
    $attachments = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => FLEXDESK_SEED_META, 'fields' => 'ids', 'posts_per_page' => -1]); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only
    foreach (array_unique(array_merge($ids, $attachments)) as $id) {
        get_post_type($id) === 'attachment' ? wp_delete_attachment($id, true) : wp_delete_post($id, true);
    }
    update_option('show_on_front', 'posts');
    delete_option('page_on_front');
    WP_CLI::success(sprintf('Deleted %d seeded items. Front page reset to latest posts.', count(array_unique(array_merge($ids, $attachments)))));
    return;
}

// ---------------------------------------------------------------- data

$calendly = (string) getenv('CALENDLY_URL');
if ($calendly !== '' && preg_match('#^https://calendly\.com/[\w-]+(/[\w-]+)?/?$#', $calendly) !== 1) {
    WP_CLI::error('CALENDLY_URL must look like https://calendly.com/<user>/<event>.');
}
if ($calendly === '') {
    WP_CLI::warning('CALENDLY_URL is not set: Vancouver uses the lead form instead of the Calendly widget.');
}

$faq_common = [
    ['Is there a long-term contract?', "No. Every membership is month-to-month. Cancel with 30 days' notice."],
    ['Can I get in after hours?', 'Dedicated desk and private office members have 24/7 keycard access. Hot desks are open 8 am to 8 pm, Monday to Friday.'],
    ['Can I book meeting rooms and bring guests?', 'Yes. Every plan includes meeting room credits, and you can sign guests in at the front desk.'],
];

$locations = [
    'toronto' => [
        'slug' => 'flexdesk-king-west', 'title' => 'FlexDesk King West', 'label' => 'King West',
        'street_address' => '455 King St W, Suite 300', 'city' => 'Toronto', 'region' => 'ON', 'postal_code' => 'M5V 1K4',
        'phone' => '+14165550142', 'booking_url' => '', 'rgb' => [196, 92, 58],
        'hours' => "Hot desks 8 am-8 pm, Mon-Fri\nMembers 24/7",
        'rail' => ['King Station', 'Line 1', 4], 'surface' => ['streetcar', '504 King', 'at the door'], 'spur' => ['parking', 'Paid parking', 'next door'],
        'credit' => 'Photo: Adriana Macias, Unsplash',
        'prices' => ['$299 / month', '$449 / month', 'From $1,150 / month'],
        'transit' => ['How do I get there?', "It's a 4-minute walk from King Station on Line 1, and the 504 King streetcar stops at the door. Paid parking is next door."],
    ],
    'vancouver' => [
        'slug' => 'flexdesk-gastown', 'title' => 'FlexDesk Gastown', 'label' => 'Gastown',
        'street_address' => '88 Water St, Suite 210', 'city' => 'Vancouver', 'region' => 'BC', 'postal_code' => 'V6B 1A4',
        'phone' => '+16045550177', 'booking_url' => $calendly, 'rgb' => [52, 110, 140],
        'hours' => "Hot desks 8 am-8 pm, Mon-Fri\nMembers 24/7",
        'rail' => ['Waterfront Station', 'SkyTrain · SeaBus', 3], 'surface' => null, 'spur' => ['bike', 'Bike storage', 'in the building'],
        'credit' => 'Photo: Anthony Maw, Unsplash',
        'prices' => ['$279 / month', '$429 / month', 'From $1,090 / month'],
        'transit' => ['How do I get there?', 'Waterfront Station (SkyTrain, SeaBus and West Coast Express) is a 3-minute walk. Secure bike storage is in the building.'],
    ],
    'calgary' => [
        'slug' => 'flexdesk-beltline', 'title' => 'FlexDesk Beltline', 'label' => 'Beltline',
        'street_address' => '1010 11 Ave SW, Suite 400', 'city' => 'Calgary', 'region' => 'AB', 'postal_code' => 'T2R 0E7',
        'phone' => '+14035550163', 'booking_url' => '', 'rgb' => [70, 120, 80],
        'hours' => "Hot desks 8 am-8 pm, Mon-Fri\nMembers 24/7",
        'rail' => null, 'surface' => ['bus', '17 Ave SW', 'one block away'], 'spur' => ['parking', 'Free parking', 'underground'],
        'credit' => 'Photo: Zach Heiberg, Unsplash',
        'prices' => ['$239 / month', '$369 / month', 'From $890 / month'],
        'transit' => ['Is there parking?', 'Yes. Members get free underground parking. Bus routes on 17 Ave SW stop one block away.'],
    ],
];

$pages = [
    'lp-toronto-a' => ['slug' => 'toronto-king-west', 'loc' => 'toronto', 'variant' => 'a', 'experiment' => 'kw-hero-headline-2026-12',
        'headline' => 'Coworking in King West, 4 minutes from King Station'],
    'lp-toronto-b' => ['slug' => 'toronto-king-west-b', 'loc' => 'toronto', 'variant' => 'b', 'experiment' => 'kw-hero-headline-2026-12',
        'headline' => 'Hot desks in King West from $299/month'],
    'lp-vancouver' => ['slug' => 'vancouver-gastown', 'loc' => 'vancouver', 'variant' => 'a', 'experiment' => '',
        'headline' => 'Coworking in Gastown, steps from Waterfront Station'],
    'lp-calgary'   => ['slug' => 'calgary-beltline', 'loc' => 'calgary', 'variant' => 'a', 'experiment' => '',
        'headline' => 'Coworking in the Beltline, with free underground parking'],
];

// ---------------------------------------------------------------- locations + images

$location_ids = [];
$image_ids    = [];
foreach ($locations as $key => $loc) {
    $id = flexdesk_seed_upsert("location-{$key}", [
        'post_type'   => 'location',
        'post_status' => 'publish',
        'post_title'  => $loc['title'],
        'post_name'   => $loc['slug'],
    ]);
    $fields = [
        'field_loc_street'  => $loc['street_address'],
        'field_loc_city'    => $loc['city'],
        'field_loc_region'  => $loc['region'],
        'field_loc_postal'  => $loc['postal_code'],
        'field_loc_country' => 'CA',
        'field_loc_phone'   => $loc['phone'],
        'field_loc_booking' => $loc['booking_url'],
        'field_loc_hours'   => $loc['hours'],
        'field_loc_rail_station'  => $loc['rail'][0] ?? '',
        'field_loc_rail_line'     => $loc['rail'][1] ?? '',
        'field_loc_rail_walk'     => $loc['rail'][2] ?? '',
        'field_loc_surface_kind'  => $loc['surface'][0] ?? '',
        'field_loc_surface_route' => $loc['surface'][1] ?? '',
        'field_loc_surface_note'  => $loc['surface'][2] ?? '',
        'field_loc_spur_kind'     => $loc['spur'][0] ?? '',
        'field_loc_spur_label'    => $loc['spur'][1] ?? '',
        'field_loc_spur_note'     => $loc['spur'][2] ?? '',
    ];
    foreach ($fields as $field_key => $value) {
        update_field($field_key, $value, $id);
    }
    $image_ids[$key] = flexdesk_seed_image($key, $loc['label'], $loc['rgb']);
    wp_update_post(['ID' => $image_ids[$key], 'post_excerpt' => $loc['credit']]); // caption shown under the photo
    set_post_thumbnail($id, $image_ids[$key]); // used by the LocalBusiness JSON-LD "image"
    $location_ids[$key] = $id;
}

// ---------------------------------------------------------------- landing pages

$page_ids = [];
foreach ($pages as $key => $p) {
    $loc = $locations[$p['loc']];
    $id  = flexdesk_seed_upsert($key, [
        'post_type'   => 'page',
        'post_status' => 'publish',
        'post_title'  => "{$loc['title']}" . ($p['variant'] === 'b' ? ' (variant B)' : ''),
        'post_name'   => $p['slug'],
    ]);
    update_post_meta($id, '_wp_page_template', 'page-landing.php');
    update_field('field_lp_location', $location_ids[$p['loc']], $id);
    update_field('field_lp_experiment', $p['experiment'], $id);
    update_field('field_lp_variant', $p['variant'], $id);

    $faq = array_merge($faq_common, [$loc['transit']]);
    // Variant B states the price in its headline, so its fare row shows a different fact.
    $fare = $p['variant'] === 'b'
        ? ['label' => 'Contract', 'value' => 'Month to month']
        : ['label' => 'Hot desks from', 'value' => str_replace(' / month', '/mo', $loc['prices'][0])];
    // A promo banner added in wp-admin is editor content, not seed content: keep it (first) so a reseed does not delete it.
    $promo_rows = array_values(array_filter(
        (array) get_field('field_lp_sections', $id, false),
        static fn ($row): bool => is_array($row) && ($row['acf_fc_layout'] ?? '') === 'promo_banner'
    ));
    // Section order matters on wide screens: the ticket (tour_form) docks beside the hero.
    update_field('field_lp_sections', array_merge($promo_rows, [
        [
            'acf_fc_layout'          => 'hero',
            'field_hero_h'           => $p['headline'],
            'field_hero_sub'         => 'Hot desks, dedicated desks and private offices with fast Wi-Fi, free coffee and bookable meeting rooms.',
            'field_hero_fare_label'  => $fare['label'],
            'field_hero_fare_value'  => $fare['value'],
            'field_hero_offer_label' => 'Your first day',
            'field_hero_offer_value' => 'Free',
        ],
        [
            'acf_fc_layout'  => 'tour_form',
            'field_tf_title' => 'See the space in person',
            'field_tf_note'  => $loc['booking_url'] !== '' ? 'Step 1 of 2: tell us who is coming. Step 2: pick a time.' : 'We confirm a time within one business day.',
            'field_tf_mode'  => $loc['booking_url'] !== '' ? 'calendly' : 'form',
        ],
        [
            'acf_fc_layout'         => 'pricing',
            'field_pricing_intro'   => "Month to month. Cancel with 30 days' notice.",
            'field_pricing_plans'   => [
                ['field_plan_name' => 'Hot desk', 'field_plan_price' => str_replace(' / month', '', $loc['prices'][0]), 'field_plan_from' => 0, 'field_plan_note' => 'Any open desk, 8 am to 8 pm on weekdays.'],
                ['field_plan_name' => 'Dedicated desk', 'field_plan_price' => str_replace(' / month', '', $loc['prices'][1]), 'field_plan_from' => 0, 'field_plan_note' => 'Your own desk and locker, 24/7 access.'],
                ['field_plan_name' => 'Private office', 'field_plan_price' => str_replace(['From ', ' / month'], '', $loc['prices'][2]), 'field_plan_from' => 1, 'field_plan_note' => 'Lockable office for 2 to 6 people, 24/7 access.'],
            ],
            'field_pricing_footnote' => 'Every plan includes meeting room credits.',
        ],
        [
            'acf_fc_layout'   => 'faq',
            'field_faq_items' => array_map(static fn (array $qa): array => ['field_faq_q' => $qa[0], 'field_faq_a' => $qa[1]], $faq),
        ],
        [
            'acf_fc_layout'  => 'getting_here',
            'field_gh_title' => 'Getting here',
        ],
        [
            'acf_fc_layout'   => 'closing',
            'field_cl_text'   => "Your first day at {$loc['label']} is free",
            'field_cl_button' => 'Book a tour',
        ],
    ]), $id);
    $page_ids[$key] = $id;
}

// ---------------------------------------------------------------- demo guide (front page)

$link = static fn (string $key): string => esc_url((string) get_permalink($page_ids[$key]));
$loom = (string) getenv('LOOM_URL');
// The Elementor page is built by scripts/elementor-variant.php, not by this seed: link it only when it exists.
$elementor = get_page_by_path('toronto-king-west-elementor');
$elementor_li = $elementor instanceof WP_Post
    ? '<li><a href="' . esc_url((string) get_permalink($elementor)) . '">Toronto, King West (Elementor)</a>: the same page as variant B, rebuilt in the Elementor page builder, to compare speed and effort with the hand-coded theme.</li>'
    : '';
$guide = <<<HTML
<p>FlexDesk is a <strong>fictional</strong> coworking brand. This site is a portfolio demo of Google Ads landing pages with conversion tracking that is verified, not assumed: a classic WordPress theme, ACF Flexible Content, a <code>location</code> post type, GA4 / GTM dataLayer events and automated QA.</p>
<h2>The landing pages</h2>
<ul>
<li><a href="{$link('lp-toronto-a')}">Toronto, King West (variant A)</a>: submit the tour form and a <code>generate_lead</code> event fires, only after the server accepts it.</li>
<li><a href="{$link('lp-toronto-b')}">Toronto, King West (variant B)</a>: same page, price-led headline. Both carry <code>experiment_id</code> and <code>lp_variant</code>, so GA4 splits conversions by variant.</li>
<li><a href="{$link('lp-vancouver')}">Vancouver, Gastown</a>: the tour is booked in an embedded Calendly widget; a <code>book_tour</code> event fires from its postMessage.</li>
<li><a href="{$link('lp-calgary')}">Calgary, Beltline</a>: a third location. Address, phone and booking link come from one <code>location</code> post, shared by every page for that space.</li>
{$elementor_li}
</ul>
<h2>Check the tracking yourself (no login needed)</h2>
<ol>
<li>Open a landing page, then the browser console (F12 or Cmd+Option+J).</li>
<li>Run <code>dataLayer.filter(e =&gt; e.event)</code> to see every event pushed so far.</li>
<li>Submit the form with any name and email. Run the command again: one <code>generate_lead</code> with an <code>event_id</code>. Click submit twice: still one.</li>
</ol>
<p>Forms on this demo send no email and update no CRM. Do not enter real details.</p>
HTML;
if ($loom !== '') {
    $guide .= '<p><a href="' . esc_url($loom) . '">Watch the 3-minute walkthrough</a></p>';
}
$front = flexdesk_seed_upsert('page-demo-guide', [
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'FlexDesk landing page demo',
    'post_name'    => 'demo',
    'post_content' => $guide,
]);
update_option('show_on_front', 'page');
update_option('page_on_front', $front);

// ---------------------------------------------------------------- WordPress default content

foreach ([['hello-world', 'post'], ['sample-page', 'page']] as [$slug, $type]) {
    $default = get_page_by_path($slug, OBJECT, $type);
    if ($default instanceof WP_Post && $default->post_status === 'publish') {
        wp_trash_post($default->ID);
        WP_CLI::log(sprintf('%-8s %-24s #%d', 'trashed', "default {$type} {$slug}", $default->ID));
    }
}

flush_rewrite_rules(false);
WP_CLI::success(sprintf('Seeded %d locations, %d landing pages and the demo guide (front page #%d).', count($location_ids), count($page_ids), $front));
