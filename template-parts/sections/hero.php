<?php
/**
 * Hero: the headline (the LCP element), the transit diagram, and two fare rows.
 *
 * @var array{location?: ?array} $args
 */

defined('ABSPATH') || exit;

$location    = $args['location'] ?? null;
$fare_label  = (string) get_sub_field('fare_label');
$fare_value  = (string) get_sub_field('fare_value');
$offer_label = (string) (get_sub_field('offer_label') ?: __('Your first day', 'flexdesk'));
$offer_value = (string) (get_sub_field('offer_value') ?: __('Free', 'flexdesk'));

// "$299/mo" → "$299" + a smaller "/mo".
$fare_parts = explode('/', $fare_value, 2);
?>
<section class="lp-hero">
    <div class="hero-head">
        <h1><?php echo esc_html((string) get_sub_field('headline')); ?></h1>
        <?php if ($sub = (string) get_sub_field('subhead')) : ?>
            <p class="hero-sub"><?php echo esc_html($sub); ?></p>
        <?php endif; ?>
    </div>

    <?php get_template_part('template-parts/transit-map', null, ['location' => $location]); ?>

    <ul class="hero-fares">
        <?php if ($fare_value !== '') : ?>
            <li><span>
                <span class="k"><?php echo esc_html($fare_label); ?></span>
                <span class="v"><?php echo esc_html($fare_parts[0]); ?><?php if (isset($fare_parts[1])) : ?><small>/<?php echo esc_html($fare_parts[1]); ?></small><?php endif; ?></span>
            </span></li>
        <?php endif; ?>
        <li><a class="btn" href="#tour">
            <span class="k"><?php echo esc_html($offer_label); ?></span>
            <span class="v"><?php echo esc_html($offer_value); ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
            </span>
        </a></li>
    </ul>
</section>
