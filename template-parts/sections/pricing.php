<?php
/**
 * Plans as a fare board. data-track-view="view_pricing" fires when half the section is in view,
 * so the section must start below the fold (DESIGN.md, "Pricing Below the Fold").
 */

defined('ABSPATH') || exit;

$plans    = (array) get_sub_field('plans');
$intro    = (string) get_sub_field('intro');
$footnote = (string) get_sub_field('footnote');
?>
<section class="lp-pricing sect" data-track-view="view_pricing" data-plan-count="<?php echo esc_attr((string) count($plans)); ?>" aria-labelledby="plans-title">
    <div class="sect-head">
        <h2 id="plans-title"><?php esc_html_e('Plans', 'flexdesk'); ?></h2>
        <?php if ($intro !== '') : ?><p class="sect-aside"><?php echo esc_html($intro); ?></p><?php endif; ?>
    </div>
    <div class="fares-wrap">
        <ul class="fares">
            <?php foreach ($plans as $plan) : ?>
                <li class="fare plan">
                    <h3><?php echo esc_html($plan['name'] ?? ''); ?></h3>
                    <p class="plan__price">
                        <?php if (!empty($plan['from'])) : ?><small class="from"><?php esc_html_e('from', 'flexdesk'); ?></small><?php endif; ?>
                        <?php echo esc_html($plan['price'] ?? ''); ?><small><?php esc_html_e('/month', 'flexdesk'); ?></small>
                    </p>
                    <?php if (!empty($plan['note'])) : ?><p class="plan__note"><?php echo esc_html($plan['note']); ?></p><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($footnote !== '') : ?><p class="fares-terms"><?php echo esc_html($footnote); ?></p><?php endif; ?>
    </div>
</section>
