<?php
/**
 * Hero transit diagram, drawn from the location's "Getting there" fields.
 *
 * Geometry is fixed in viewBox units (see DESIGN.md, Layout): the rail line at x=100, the
 * interchange at (220,180), street transit along y=180, the spur down from the interchange.
 * The wide layout docks the tour ticket where y=180 meets it (0.4 × map width below the map
 * top), so these numbers and the CSS formula change together.
 *
 * Three slots, each optional. Ink = mode: amber rail, scarlet street transit (and the action),
 * cobalt parking, green bike, white dashed walking. The scarlet line from the interchange to the
 * ticket is always drawn: it is the action, even where no street route exists.
 *
 * @var array{location?: ?array} $args
 */

defined('ABSPATH') || exit;

$location = $args['location'] ?? null;
if ($location === null) {
    return;
}

$rail    = $location['transit']['rail'];
$surface = $location['transit']['surface'];
$spur    = $location['transit']['spur'];
$up      = static fn (string $s): string => mb_strtoupper($s);
$street  = trim(explode(',', $location['street_address'])[0]);
$id      = 'map-' . $location['slug'];

// The same facts as sentences, for screen readers.
$facts = [];
if ($rail !== null) {
    /* translators: 1: walking minutes, 2: station name, 3: rail line */
    $facts[] = sprintf(__('A %1$d-minute walk from %2$s (%3$s).', 'flexdesk'), $rail['walk'], $rail['station'], $rail['line']);
}
if ($surface !== null) {
    $facts[] = sprintf('%s: %s.', $surface['route'], $surface['note']);
}
if ($spur !== null) {
    $facts[] = sprintf('%s: %s.', $spur['label'], $spur['note']);
}

// Route label: stacked left of the rail line when there is one, one line when there is not.
$route_words = $surface !== null ? preg_split('/\s+/', $up($surface['route']), 2) : [];
?>
<svg class="hero-map" viewBox="0 20 400 360" preserveAspectRatio="xMinYMin meet" role="img" aria-labelledby="<?php echo esc_attr($id); ?>-t <?php echo esc_attr($id); ?>-d">
    <title id="<?php echo esc_attr($id); ?>-t"><?php echo esc_html(sprintf(/* translators: %s: location name */ __('How to get to %s', 'flexdesk'), $location['name'])); ?></title>
    <desc id="<?php echo esc_attr($id); ?>-d"><?php echo esc_html(implode(' ', $facts)); ?></desc>

    <?php // The ghost grid stops at x 0 and x 400 (the map's width). A mask with a short fade at both sides replaces the old hard clipPath rectangle; the mask rect is the same box, so the grid is still cut there, only softly. ?>
    <linearGradient id="<?php echo esc_attr($id); ?>-fade" x1="0" x2="1" y1="0" y2="0">
        <stop offset="0" stop-color="#000"/><stop offset="0.14" stop-color="#fff"/><stop offset="0.86" stop-color="#fff"/><stop offset="1" stop-color="#000"/>
    </linearGradient>
    <mask id="<?php echo esc_attr($id); ?>-mask" maskUnits="userSpaceOnUse" x="0" y="-600" width="400" height="1800">
        <rect x="0" y="-600" width="400" height="1800" fill="url(#<?php echo esc_attr($id); ?>-fade)"/>
    </mask>
    <g class="map-streets" mask="url(#<?php echo esc_attr($id); ?>-mask)" aria-hidden="true">
        <path d="M-600 110 H1400 M-600 270 H1400 M-600 360 H1400 M160 -600 V1200 M310 -600 V1200 M-200 -100 L700 800 M-300 500 L500 -300"/>
    </g>

    <?php if ($rail !== null) : ?>
        <path class="draw map-line map-line--rail" pathLength="1" d="M100 -600 V1200"/>
        <path class="map-ticks map-ticks--rail" d="M90 -40 H110 M90 260 H110 M90 360 H110"/>
        <path class="map-station-tick" d="M88 60 H112"/>
        <text class="map-station" x="126" y="52"><?php echo esc_html($up($rail['station'])); ?></text>
        <text class="map-note" x="126" y="76"><?php echo esc_html($up($rail['line'])); ?></text>
        <path class="fade-in map-walk" d="M108 68 L204 164"/>
        <?php if ($rail['walk'] > 0) : ?>
            <text class="map-note fade-in" x="176" y="100"><?php echo esc_html(sprintf(/* translators: %d: minutes */ __('%d MIN', 'flexdesk'), $rail['walk'])); ?></text>
        <?php endif; ?>
        <text class="map-note fade-in" x="176" y="122"><?php esc_html_e('WALK', 'flexdesk'); ?></text>
    <?php endif; ?>

    <?php if ($surface !== null) : ?>
        <path class="draw draw--2 map-line map-line--surface" pathLength="1" d="M10 180 H460"/>
        <circle class="map-terminal" cx="10" cy="180" r="7"/>
        <path class="map-ticks" d="M160 174 V186 M340 174 V186"/>
        <?php if ($rail !== null && count($route_words) === 2) : ?>
            <text class="map-station" x="12" y="138"><?php echo esc_html($route_words[0]); ?></text>
            <text class="map-station" x="12" y="162"><?php echo esc_html($route_words[1]); ?></text>
        <?php else : ?>
            <text class="map-station" x="12" y="162"><?php echo esc_html($up($surface['route'])); ?></text>
        <?php endif; ?>
        <text class="map-note" x="252" y="214"><?php echo esc_html($surface['kind'] === 'bus' ? __('BUS', 'flexdesk') : __('STREETCAR', 'flexdesk')); ?></text>
        <text class="map-note" x="252" y="236"><?php echo esc_html($up($surface['note'])); ?></text>
    <?php else : ?>
        <path class="draw draw--2 map-line map-line--surface" pathLength="1" d="M220 180 H460"/>
    <?php endif; ?>

    <?php if ($spur !== null) : ?>
        <path class="draw draw--3 map-line map-line--<?php echo esc_attr($spur['kind']); ?>" pathLength="1" d="M220 192 V318"/>
        <circle class="map-spur-end map-spur-end--<?php echo esc_attr($spur['kind']); ?>" cx="220" cy="336" r="17"/>
        <?php if ($spur['kind'] === 'bike') : ?>
            <path class="map-glyph" d="M206 340 a5 5 0 1 0 10 0 a5 5 0 1 0 -10 0 M224 340 a5 5 0 1 0 10 0 a5 5 0 1 0 -10 0 M211 340 L217 330 L229 340 M215 330 H221"/>
        <?php else : ?>
            <text class="map-glyph-text" x="220" y="343" text-anchor="middle">P</text>
        <?php endif; ?>
        <text class="map-note" x="248" y="330"><?php echo esc_html($up($spur['label'])); ?></text>
        <text class="map-note" x="248" y="352"><?php echo esc_html($up($spur['note'])); ?></text>
    <?php endif; ?>

    <circle class="map-interchange" cx="220" cy="180" r="23"/>
    <text class="map-big" x="254" y="154">FLEXDESK</text>
    <text class="map-note" x="254" y="120"><?php echo esc_html($up($street)); ?></text>
</svg>
