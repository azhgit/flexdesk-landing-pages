<?php
/**
 * Closing band: the scarlet line's last stop, with a second way to reach the form.
 */

defined('ABSPATH') || exit;

$text  = (string) get_sub_field('text');
$label = (string) (get_sub_field('button_label') ?: __('Book a tour', 'flexdesk'));
?>
<section class="last-stop" aria-label="<?php echo esc_attr($label); ?>">
    <div class="last-stop__inner">
        <span class="line-end" aria-hidden="true"></span>
        <?php if ($text !== '') : ?><p><?php echo esc_html($text); ?></p><?php endif; ?>
        <a class="btn-ride" href="#tour"><?php echo esc_html($label); ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</section>
