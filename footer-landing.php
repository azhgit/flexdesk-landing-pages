<?php
/**
 * Landing page footer. Loaded by page-landing.php with get_footer('landing').
 */

defined('ABSPATH') || exit;
?>
<footer class="foot">
    <p><?php echo esc_html(sprintf('© %s %s', wp_date('Y'), get_bloginfo('name'))); ?>. <?php esc_html_e('Line colours show the mode: rail, street transit, parking, bike.', 'flexdesk'); ?>
        <button type="button" class="consent-reopen"><?php esc_html_e('Cookie settings', 'flexdesk'); ?></button></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
