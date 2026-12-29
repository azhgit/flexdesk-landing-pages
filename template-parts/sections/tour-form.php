<?php
/**
 * Tour request: the "ticket" at the end of the scarlet line.
 *
 * Form first, then schedule: when the location has a Calendly URL, the lead form still comes first
 * (the lead counts even if no time is booked). After server success, tracking.js swaps in the
 * .tour-schedule block and loads Calendly with name and email prefilled. Calendly's script loads
 * only then, so it never weighs on the first paint.
 *
 * Tracking contract (assets/js/tracking.js): form.tour-form[data-form-id], the field names,
 * the honeypot "fd_hp", and .tour-form__status must not change. The honeypot is display:none
 * (assets/css/main.css .hp): Chrome autofill filled it off-screen and real leads were dropped.
 *
 * @var array{location?: ?array} $args
 */

defined('ABSPATH') || exit;

$location = $args['location'] ?? null;
$mode     = (string) (get_sub_field('mode') ?: 'form');
$schedule = $mode === 'calendly' && $location !== null && $location['booking_url'] !== '' ? $location['booking_url'] : '';
$note     = (string) get_sub_field('note');
$arrow    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>';
$err_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.5"/></svg>';
?>
<section class="lp-tour" id="tour" aria-labelledby="tour-title">
    <div class="ticket">
        <svg class="ticket__terminus" viewBox="0 0 46 14" aria-hidden="true"><path d="M0 7H34" stroke="#e21d2d" stroke-width="12"/><circle cx="38" cy="7" r="6" fill="#131c47" stroke="#fff" stroke-width="3"/></svg>
        <h2 id="tour-title"><?php echo esc_html((string) get_sub_field('title')); ?></h2>
        <?php if ($note !== '') : ?>
            <p class="ticket__lede"><?php echo esc_html($note); ?></p>
        <?php endif; ?>

        <form class="tour-form" data-form-id="tour_request" novalidate>
            <label><?php esc_html_e('Name', 'flexdesk'); ?>
                <input name="name" required autocomplete="name" aria-describedby="err-name">
                <span class="field-error" id="err-name"><?php echo $err_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?><?php esc_html_e('Enter your name so we know who to expect.', 'flexdesk'); ?></span>
            </label>
            <label><?php esc_html_e('Work email', 'flexdesk'); ?>
                <input name="email" type="email" required autocomplete="email" aria-describedby="err-email">
                <span class="field-error" id="err-email"><?php echo $err_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?><?php esc_html_e('Enter an email like name@company.com.', 'flexdesk'); ?></span>
            </label>
            <label><?php esc_html_e('Team size', 'flexdesk'); ?>
                <select name="team_size">
                    <option value="1"><?php esc_html_e('Just me', 'flexdesk'); ?></option><option value="2-5">2–5</option>
                    <option value="6-15">6–15</option><option value="16+">16+</option>
                </select>
            </label>
            <input type="hidden" name="location_id" value="<?php echo esc_attr($location['slug'] ?? ''); ?>">
            <input type="hidden" name="lp_variant" value="<?php echo esc_attr((string) (get_field('lp_variant') ?: 'a')); ?>">
            <input type="hidden" name="gclid"><input type="hidden" name="gbraid"><input type="hidden" name="wbraid">
            <div class="hp" aria-hidden="true"><input name="fd_hp" tabindex="-1" autocomplete="off"></div>
            <button type="submit"><?php esc_html_e('Request a tour', 'flexdesk'); ?> <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?></button>
            <p class="tour-form__status" role="status" aria-live="polite"></p>
        </form>

        <?php if ($schedule !== '') : ?>
            <div class="tour-schedule" data-calendly-url="<?php echo esc_url($schedule); ?>" hidden>
                <p class="tour-schedule__status" role="status" aria-live="polite"></p>
                <div class="tour-schedule__widget"></div>
                <p class="tour-schedule__fallback">
                    <?php esc_html_e('Calendar not loading?', 'flexdesk'); ?>
                    <a href="<?php echo esc_url($schedule); ?>" target="_blank" rel="noopener"><?php esc_html_e('Pick a time on Calendly', 'flexdesk'); ?></a>
                </p>
            </div>
        <?php endif; ?>
    </div>
</section>
