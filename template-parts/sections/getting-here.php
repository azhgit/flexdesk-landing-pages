<?php
/**
 * Getting here: a departures board built from the same location fields as the hero map,
 * plus the location photo (lazy: it is below the fold, never the LCP).
 *
 * @var array{location?: ?array} $args
 */

defined('ABSPATH') || exit;

$location = $args['location'] ?? null;
if ($location === null) {
    return;
}

$transit = $location['transit'];
$title   = (string) (get_sub_field('title') ?: __('Getting here', 'flexdesk'));
$photo   = (int) get_post_thumbnail_id($location['id']);
$caption = $photo ? (string) wp_get_attachment_caption($photo) : '';

// Line bullets: a number in the line or route name ("Line 1", "504 King"), else its first letter.
$bullet = static function (string $name): string {
    return preg_match('/\d+/', $name, $m) === 1 ? $m[0] : mb_strtoupper(mb_substr($name, 0, 1));
};
$hours = array_values(array_filter(array_map('trim', explode("\n", $location['hours']))));
?>
<section class="lp-here sect" aria-labelledby="here-title">
    <div class="sect-head"><h2 id="here-title"><?php echo esc_html($title); ?></h2></div>

    <?php if ($photo) : ?>
        <figure class="here-photo">
            <?php echo wp_get_attachment_image($photo, 'large', false, ['loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(min-width: 1024px) 33vw, 100vw']); ?>
            <?php if ($caption !== '') : ?><figcaption><?php echo esc_html($caption); ?></figcaption><?php endif; ?>
        </figure>
    <?php endif; ?>

    <ul class="board">
        <?php if ($transit['rail'] !== null) : ?>
            <li>
                <span class="bullet bullet--rail"><?php echo esc_html($bullet($transit['rail']['line'])); ?></span>
                <span class="what"><?php echo esc_html($transit['rail']['station']); ?><small><?php echo esc_html($transit['rail']['line']); ?></small></span>
                <span class="when"><?php echo esc_html(sprintf(/* translators: %d: minutes */ __('%d min walk', 'flexdesk'), $transit['rail']['walk'])); ?></span>
            </li>
        <?php endif; ?>
        <?php if ($transit['surface'] !== null) : ?>
            <li>
                <span class="bullet bullet--surface"><?php echo esc_html($bullet($transit['surface']['route'])); ?></span>
                <span class="what"><?php echo esc_html($transit['surface']['route']); ?><small><?php echo esc_html($transit['surface']['kind'] === 'bus' ? __('Bus', 'flexdesk') : __('Streetcar', 'flexdesk')); ?></small></span>
                <span class="when"><?php echo esc_html($transit['surface']['note']); ?></span>
            </li>
        <?php endif; ?>
        <?php if ($transit['spur'] !== null) : ?>
            <li>
                <span class="bullet bullet--<?php echo esc_attr($transit['spur']['kind']); ?>"><?php echo $transit['spur']['kind'] === 'bike' ? 'B' : 'P'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- literal ?></span>
                <span class="what"><?php echo esc_html($transit['spur']['label']); ?></span>
                <span class="when"><?php echo esc_html($transit['spur']['note']); ?></span>
            </li>
        <?php endif; ?>
        <li>
            <span class="bullet bullet--outline"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
            <span class="what"><?php echo esc_html($location['street_address']); ?><small><?php echo esc_html(trim($location['city'] . ', ' . $location['region'] . ' ' . $location['postal_code'])); ?></small></span>
            <span class="when"></span>
        </li>
        <?php if ($hours !== []) : ?>
            <li>
                <span class="bullet bullet--outline"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
                <span class="what"><?php echo esc_html($hours[0]); ?><?php if (isset($hours[1])) : ?><small><?php echo esc_html($hours[1]); ?></small><?php endif; ?></span>
                <span class="when"></span>
            </li>
        <?php endif; ?>
    </ul>
</section>
