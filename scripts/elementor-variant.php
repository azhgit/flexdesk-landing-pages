<?php
/**
 * Builds the Elementor variant of a landing page, for the Elementor vs hand-coded comparison.
 *
 *   wp eval-file scripts/elementor-variant.php            # create or update (idempotent)
 *   wp eval-file scripts/elementor-variant.php delete     # remove the page
 *
 * Source: the landing page /toronto-king-west-b/ (text from its ACF fields, location from the
 * `location` CPT). Target: /toronto-king-west-elementor/, an Elementor page on the Canvas template.
 *
 * The page is built through Elementor's own Document API, so it opens in the Elementor editor and
 * can be edited there. Native widgets: heading, text editor, button, image, accordion. Two HTML
 * widgets carry markup that has no free Elementor widget: the transit-map SVG and the tour form
 * (Elementor free has no form widget; the form keeps the theme's markup so tracking.js and the lead
 * endpoint work). Both are copied from the rendered source page.
 *
 * LOCAL ONLY. The page content lives in the database, not in Git. Runbook: docs/runbooks/elementor-variant.md
 */

defined('ABSPATH') || exit;

const FLEXDESK_EV_SOURCE = 'toronto-king-west-b';
const FLEXDESK_EV_SLUG   = 'toronto-king-west-elementor';

/** 7-character id, as Elementor makes them. */
function flexdesk_ev_id(string $seed): string
{
    return substr(md5($seed), 0, 7);
}

/** @param array<string, mixed> $settings @param array<int, array<string, mixed>> $children */
function flexdesk_ev_container(string $seed, array $settings, array $children): array
{
    return ['id' => flexdesk_ev_id($seed), 'elType' => 'container', 'isInner' => false, 'settings' => $settings, 'elements' => $children];
}

/** @param array<string, mixed> $settings */
function flexdesk_ev_widget(string $seed, string $type, array $settings): array
{
    return ['id' => flexdesk_ev_id($seed), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []];
}

/** @return array<string, mixed> */
function flexdesk_ev_px(int $size): array
{
    return ['unit' => 'px', 'size' => $size, 'sizes' => []];
}

/** @return array<string, mixed> */
function flexdesk_ev_pad(int $v, int $h): array
{
    return ['unit' => 'px', 'top' => (string) $v, 'right' => (string) $h, 'bottom' => (string) $v, 'left' => (string) $h, 'isLinked' => false];
}

/** Typography: the theme's own fonts (@font-face in main.css), so the two pages use the same type. */
function flexdesk_ev_type(string $family, int $size, int $mobile, string $weight, string $transform = ''): array
{
    return [
        'typography_typography'       => 'custom',
        'typography_font_family'      => $family,
        'typography_font_size'        => flexdesk_ev_px($size),
        'typography_font_size_mobile' => flexdesk_ev_px($mobile),
        'typography_font_weight'      => $weight,
        'typography_text_transform'   => $transform,
        'typography_line_height'      => ['unit' => 'em', 'size' => 1.05, 'sizes' => []],
    ];
}

function flexdesk_ev_heading(string $seed, string $text, string $tag, string $color, int $size, int $mobile): array
{
    return flexdesk_ev_widget($seed, 'heading', ['title' => $text, 'header_size' => $tag, 'title_color' => $color] + flexdesk_ev_type('Barlow Condensed', $size, $mobile, '700', 'uppercase'));
}

function flexdesk_ev_text(string $seed, string $html, string $color, int $size = 17): array
{
    return flexdesk_ev_widget($seed, 'text-editor', ['editor' => $html, 'text_color' => $color] + flexdesk_ev_type('Barlow', $size, $size, '400'));
}

function flexdesk_ev_button(string $seed, string $label, string $url): array
{
    return flexdesk_ev_widget($seed, 'button', [
        'text'                    => $label,
        'link'                    => ['url' => $url, 'is_external' => '', 'nofollow' => '', 'custom_attributes' => ''],
        'background_color'        => '#e21d2d',
        'button_text_color'       => '#ffffff',
        'border_radius'           => ['unit' => 'px', 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'isLinked' => true],
        'text_padding'            => flexdesk_ev_pad(15, 22),
    ] + flexdesk_ev_type('Barlow Condensed', 21, 21, '700', 'uppercase'));
}

/** Full-width row on desktop, column on a phone. */
function flexdesk_ev_section(string $seed, string $bg, array $children, string $direction = 'column', array $extra = []): array
{
    return flexdesk_ev_container($seed, $extra + [
        'content_width'         => 'boxed',
        'boxed_width'           => flexdesk_ev_px(1200),
        'flex_direction'        => $direction,
        'flex_direction_mobile' => 'column',
        'flex_gap'              => ['column' => '32', 'row' => '24', 'isLinked' => false, 'unit' => 'px'],
        'background_background' => 'classic',
        'background_color'      => $bg,
        'padding'               => flexdesk_ev_pad(56, 24),
    ], $children);
}

/** A column inside a row: width in percent on desktop, 100 percent on a phone. */
function flexdesk_ev_column(string $seed, int $percent, array $children, array $extra = []): array
{
    return flexdesk_ev_container($seed, $extra + [
        'content_width' => 'full',
        'width'         => ['unit' => '%', 'size' => $percent, 'sizes' => []],
        'width_tablet'  => ['unit' => '%', 'size' => 100, 'sizes' => []],
        'width_mobile'  => ['unit' => '%', 'size' => 100, 'sizes' => []],
        'flex_direction' => 'column',
        'flex_gap'      => ['column' => '16', 'row' => '16', 'isLinked' => true, 'unit' => 'px'],
    ], $children);
}

/** First match of a pattern in the rendered source page, or ''. */
function flexdesk_ev_grab(string $html, string $pattern): string
{
    return preg_match($pattern, $html, $m) === 1 ? $m[0] : '';
}

if (!did_action('elementor/loaded')) {
    exit("Elementor is not active.\n");
}

$existing = get_page_by_path(FLEXDESK_EV_SLUG);
if (in_array('delete', (array) ($args ?? []), true)) {
    if ($existing) {
        wp_delete_post($existing->ID, true);
    }
    echo "Deleted.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
    return;
}

$source = get_page_by_path(FLEXDESK_EV_SOURCE);
if (!$source) {
    exit("Source page not found: " . FLEXDESK_EV_SOURCE . "\n"); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
}

// Content: the source page's ACF sections, by layout name.
$by = [];
foreach ((array) get_field('sections', $source->ID) as $row) {
    $by[(string) $row['acf_fc_layout']] = $row;
}
$location = flexdesk_get_location((int) get_field('location', $source->ID));

// Markup without a free Elementor widget: copy it from the rendered source page.
$res  = wp_remote_get(get_permalink($source), ['sslverify' => false, 'timeout' => 20]);
$html = is_wp_error($res) ? '' : (string) wp_remote_retrieve_body($res);
$map  = flexdesk_ev_grab($html, '#<svg class="hero-map".*?</svg>#s');
$form = flexdesk_ev_grab($html, '#<section class="lp-tour".*?</section>#s');
$img  = flexdesk_ev_grab($html, '#<figure class="here-photo">.*?<img[^>]+src="([^"]+)"#s');
if ($map === '' || $form === '') {
    exit("Could not read the map or the form from the source page.\n"); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
}
// The hand-coded page ends the red line inside the ticket's ring. Here the line stops at x 450 and gets its own
// end ring (same class as the start ring, so the same white fill), so it ends like a real route.
$map = str_replace('d="M10 180 H460"/>', 'd="M10 180 H450"/><circle class="map-terminal" cx="450" cy="180" r="7"/>', $map);
// An Elementor page has no ACF fields, so the hidden variant field says where a lead came from.
$form = str_replace('name="lp_variant" value="b"', 'name="lp_variant" value="elementor"', $form);

$photo = null;
if ($img !== '' && preg_match('#src="([^"]+)"#', $img, $m) === 1) {
    $full  = (string) preg_replace('#-\d+x\d+(\.\w+)$#', '$1', $m[1]);
    $photo = ['url' => $full, 'id' => attachment_url_to_postid($full)];
}

$midnight = '#0b1230';
$tile     = '#f3f4f8';
$soft     = '#aeb6d8';
$ink_soft = '#4b5272';

$hero = $by['hero'];
$tour = $by['tour_form'];
$pr   = $by['pricing'];
$faq  = $by['faq'];
$cl   = $by['closing'];

// The hand-coded page docks the ticket against the map: the red line ends on the ticket's terminus
// ring (a grid and a CSS formula, DESIGN.md). This page does not copy that: the line ends at the map's
// right edge and the form stands beside it, so the ring is hidden. The line's path runs to x 460 of a 400
// wide viewBox (overflow is visible), about 55px past the map; without a margin it ends 3px inside the
// ticket's border (measured). 27px of left padding on the ticket leaves about 24px between them.
// (The draw-on animation of the line is plain CSS in main.css and runs here unchanged.)
$dock = '<style>.fd-ev-form .lp-tour{padding:0 0 28px 27px}.fd-ev-form .ticket__terminus{display:none}</style>';

$fares = sprintf('<p><strong>%1$s:</strong> %2$s</p>', esc_html((string) $hero['fare_label']), esc_html((string) $hero['fare_value']));

$elements = [];

// 1. Hero: headline column, map, tour form.
// Hero: headline column, map, tour form (three columns on a desktop, stacked below 1025px).
$elements[] = flexdesk_ev_section('hero', $midnight, [
    flexdesk_ev_column('hero-text', 34, [
        flexdesk_ev_heading('h1', (string) $hero['headline'], 'h1', '#ffffff', 56, 38),
        flexdesk_ev_text('sub', '<p>' . esc_html((string) $hero['subhead']) . '</p>', $soft, 18),
        flexdesk_ev_text('fares', $fares, $soft),
        flexdesk_ev_button('offer', sprintf('%s: %s', (string) $hero['offer_label'], (string) $hero['offer_value']), '#tour'),
    ]),
    flexdesk_ev_column('hero-map', 34, [flexdesk_ev_widget('map', 'html', ['html' => $map])]),
    flexdesk_ev_column('hero-form', 32, [flexdesk_ev_widget('form', 'html', ['html' => $dock . $form])], ['css_classes' => 'fd-ev-form']),
], 'row', [
    'css_classes'           => 'fd-ev-hero',
    'flex_direction_tablet' => 'column',
    'flex_align_items'      => 'flex-start',
]);

// 2. Plans.
$cards = [];
foreach ((array) $pr['plans'] as $i => $plan) {
    $price = ($plan['from'] ? 'from ' : '') . $plan['price'] . ' /month';
    $cards[] = flexdesk_ev_column("plan-$i", 33, [
        flexdesk_ev_heading("plan-n-$i", (string) $plan['name'], 'h3', $midnight, 30, 26),
        flexdesk_ev_heading("plan-p-$i", $price, 'h4', '#e21d2d', 34, 30),
        flexdesk_ev_text("plan-t-$i", '<p>' . esc_html((string) $plan['note']) . '</p>', $ink_soft),
    ]);
}
$elements[] = flexdesk_ev_section('plans', '#ffffff', [
    flexdesk_ev_heading('plans-h', 'Plans', 'h2', $midnight, 44, 34),
    flexdesk_ev_text('plans-i', '<p>' . esc_html((string) $pr['intro']) . '</p>', $ink_soft),
    flexdesk_ev_container('plans-row', ['content_width' => 'full', 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_gap' => ['column' => '24', 'row' => '24', 'isLinked' => true, 'unit' => 'px']], $cards),
    flexdesk_ev_text('plans-f', '<p>' . esc_html((string) $pr['footnote']) . '</p>', $ink_soft, 15),
]);

// 3. FAQ: the native Accordion widget.
$tabs = [];
foreach ((array) $faq['items'] as $i => $item) {
    $tabs[] = ['tab_title' => (string) $item['q'], 'tab_content' => '<p>' . esc_html((string) $item['a']) . '</p>', '_id' => flexdesk_ev_id("faq-$i")];
}
$elements[] = flexdesk_ev_section('faq', $tile, [
    flexdesk_ev_heading('faq-h', 'Questions', 'h2', $midnight, 44, 34),
    flexdesk_ev_widget('faq-a', 'accordion', ['tabs' => $tabs, 'title_color' => $midnight, 'tab_active_color' => '#e21d2d']),
]);

// 4. Getting here: photo and the three transit slots.
$t     = (array) $location['transit'];
$lines = [];
if (!empty($t['rail'])) {
    $lines[] = sprintf('<strong>%s</strong> (%s): %d min walk', $t['rail']['station'], $t['rail']['line'], (int) $t['rail']['walk']);
}
if (!empty($t['surface'])) {
    $lines[] = sprintf('<strong>%s</strong>: %s', $t['surface']['route'], $t['surface']['note']);
}
if (!empty($t['spur'])) {
    $lines[] = sprintf('<strong>%s</strong>: %s', $t['spur']['label'], $t['spur']['note']);
}
$here = [flexdesk_ev_heading('here-h', (string) $by['getting_here']['title'], 'h2', $midnight, 44, 34)];
if ($photo !== null) {
    $here[] = flexdesk_ev_widget('here-img', 'image', ['image' => $photo, 'image_size' => 'large']);
}
$here[] = flexdesk_ev_text('here-t', '<p>' . implode('</p><p>', array_map('wp_kses_post', $lines)) . '</p>', $ink_soft);
$elements[] = flexdesk_ev_section('here', '#ffffff', $here);

// 5. Closing band.
$elements[] = flexdesk_ev_section('closing', $midnight, [
    flexdesk_ev_heading('cl-h', (string) $cl['text'], 'h2', '#ffffff', 48, 34),
    flexdesk_ev_button('cl-b', (string) $cl['button_label'], '#tour'),
]);

// Create or update the page through Elementor's Document API.
wp_set_current_user(1);
$doc = $existing
    ? \Elementor\Plugin::$instance->documents->get($existing->ID)
    : \Elementor\Plugin::$instance->documents->create('wp-page', [
        'post_title'  => 'FlexDesk King West (Elementor variant)',
        'post_name'   => FLEXDESK_EV_SLUG,
        'post_status' => 'publish',
        'post_type'   => 'page',
    ]);
$id = $doc->get_main_id();
update_post_meta($id, '_wp_page_template', 'elementor_canvas');
$doc->save(['elements' => $elements, 'settings' => ['post_status' => 'publish']]);
\Elementor\Plugin::$instance->files_manager->clear_cache();

echo 'Elementor variant ready: ' . esc_url(get_permalink($id)) . ' (page ' . (int) $id . ', ' . count($elements) . " sections)\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
