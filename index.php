<?php
/**
 * Fallback template. WordPress requires index.php for a classic theme.
 *
 * Landing pages use page-landing.php. This file renders any other request
 * (blog index, archives, single posts, 404) as a plain post list.
 */
declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main id="main">
<?php if (have_posts()) : ?>
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>>
            <h1><?php the_title(); ?></h1>
            <?php the_content(); ?>
        </article>
    <?php endwhile; ?>
<?php else : ?>
    <p><?php esc_html_e('Nothing found.', 'flexdesk'); ?></p>
<?php endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
