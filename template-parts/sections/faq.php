<?php
/**
 * Questions: native details/summary, so it works without JavaScript and with the keyboard.
 */

defined('ABSPATH') || exit;

$plus = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
?>
<section class="lp-faq sect sect--tile" aria-labelledby="faq-title">
    <div class="sect-head"><h2 id="faq-title"><?php esc_html_e('Questions', 'flexdesk'); ?></h2></div>
    <div class="faq-list">
        <?php foreach ((array) get_sub_field('items') as $item) : ?>
            <details>
                <summary><?php echo esc_html($item['q'] ?? ''); ?><?php echo $plus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?></summary>
                <p><?php echo esc_html($item['a'] ?? ''); ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>
