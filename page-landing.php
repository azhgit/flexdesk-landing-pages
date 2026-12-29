<?php
/**
 * Template Name: Landing page
 * Template Post Type: page
 *
 * Ads landing page: no site nav (one goal per page), sections from ACF Flexible Content.
 * Design system: DESIGN.md (transit-diagram world). Seeded order: hero, tour_form, pricing,
 * faq, getting_here, closing. An optional promo_banner goes first, above the hero (never between hero and tour_form). On wide screens the tour ticket docks beside the hero (CSS grid),
 * so tour_form should stay directly after hero to keep reading order and visual order the same.
 */

defined('ABSPATH') || exit;

$location = flexdesk_get_location((int) get_field('location'));

get_header('landing', ['location' => $location]);
?>
<main id="main" class="lp-main">
<?php
// Allowlist: a typo'd layout name must never include an arbitrary file.
$flexdesk_layouts = ['promo_banner', 'hero', 'tour_form', 'pricing', 'faq', 'getting_here', 'closing'];
if (have_rows('sections')) {
    while (have_rows('sections')) {
        the_row();
        $flexdesk_layout = get_row_layout();
        if (in_array($flexdesk_layout, $flexdesk_layouts, true)) {
            get_template_part('template-parts/sections/' . str_replace('_', '-', $flexdesk_layout), null, ['location' => $location]);
        }
    }
}
?>
</main>
<?php
get_footer('landing');
