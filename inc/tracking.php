<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Order matters in <head>:
 *   1. Consent Mode v2 defaults (all denied)
 *   2. A returning visitor's stored choice (inc/consent.php), applied before any tag loads
 *   3. page-level dataLayer  4. GTM container.
 * The container and environment come from wp-config.php (see flexdesk_gtm_config()),
 * so staging and production differ by config, not by code.
 */
add_action('wp_head', static function (): void {
    $gtm  = flexdesk_gtm_config();
    $page = flexdesk_page_context();
    ?>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('consent', 'default', {
  ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
  analytics_storage: 'denied', wait_for_update: 500
});
// Stored choice from the consent banner: applied here so even the first event of the page
// (experiment_view, page_view) carries it. Same key and shape as assets/js/consent.js.
try {
  var fdConsent = JSON.parse(localStorage.getItem('flexdesk_consent') || 'null');
  if (fdConsent && fdConsent.v === 1 && Date.now() - fdConsent.t < 15552000000) { // 180 days
    var fdState = fdConsent.ok ? 'granted' : 'denied';
    gtag('consent', 'update', { ad_storage: fdState, ad_user_data: fdState, ad_personalization: fdState, analytics_storage: fdState });
  }
} catch (e) { /* storage blocked: defaults stay denied */ }
dataLayer.push(<?php echo wp_json_encode($page, JSON_HEX_TAG); // < > → < >: editor text like "<!--<script>" cannot change how the HTML parser ends this tag ?>);
</script>
<?php if ($gtm !== null) :
    // wp_json_encode, not esc_js: esc_js turns & into &amp;, which inside <script> would
    // become a literal "&amp;" in the URL and break the environment parameters.
    ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl+<?php echo wp_json_encode($gtm['query'], JSON_HEX_TAG); ?>;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',<?php echo wp_json_encode($gtm['id'], JSON_HEX_TAG); ?>);</script>
<?php endif;
}, 1);

add_action('wp_body_open', static function (): void {
    $gtm = flexdesk_gtm_config();
    if ($gtm === null) {
        return;
    }
    printf(
        '<noscript><iframe src="%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
        // In an HTML attribute, esc_url encodes & as &#038;, which the browser decodes back to &.
        esc_url('https://www.googletagmanager.com/ns.html?id=' . $gtm['id'] . $gtm['query'])
    );
});

/**
 * GTM container and optional environment, from wp-config.php:
 *
 *   define('FLEXDESK_GTM_ID', 'GTM-XXXXXXX');          // every environment
 *   define('FLEXDESK_GTM_AUTH', 'aBc123_xyz');         // staging only: GTM → Admin →
 *   define('FLEXDESK_GTM_PREVIEW', 'env-5');           // Environments → Get snippet
 *
 * No AUTH / PREVIEW = the Live environment (production).
 *
 * @return array{id:string, query:string}|null null = do not load GTM.
 */
function flexdesk_gtm_config(): ?array
{
    $id = defined('FLEXDESK_GTM_ID') ? (string) FLEXDESK_GTM_ID : '';
    if (preg_match('/^GTM-[A-Z0-9]+$/', $id) !== 1) {
        return null;
    }

    $auth    = defined('FLEXDESK_GTM_AUTH') ? (string) FLEXDESK_GTM_AUTH : '';
    $preview = defined('FLEXDESK_GTM_PREVIEW') ? (string) FLEXDESK_GTM_PREVIEW : '';
    if ($auth === '' && $preview === '') {
        return ['id' => $id, 'query' => ''];
    }

    // Fail closed: a half-configured staging site must not fall back to the Live
    // environment, or staging test leads reach production GA4 and Google Ads bidding.
    if (preg_match('/^[A-Za-z0-9_-]+$/', $auth) !== 1 || preg_match('/^env-[0-9]+$/', $preview) !== 1) {
        error_log('[flexdesk] GTM not loaded: FLEXDESK_GTM_AUTH / FLEXDESK_GTM_PREVIEW incomplete or invalid'); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional config error log
        return null;
    }

    return ['id' => $id, 'query' => '&gtm_auth=' . $auth . '&gtm_preview=' . $preview . '&gtm_cookies_win=x'];
}

/**
 * Page-level context pushed before GTM loads, so every tag can read it.
 *
 * @return array<string, string|int|null>
 */
function flexdesk_page_context(): array
{
    $is_lp    = is_page_template('page-landing.php');
    $location = $is_lp && function_exists('get_field') ? flexdesk_get_location((int) get_field('location')) : null;

    return [
        'page_type'     => $is_lp ? 'landing_page' : (is_front_page() ? 'home' : (get_post_type() ?: 'other')),
        'location_id'   => $location['slug'] ?? null,
        'experiment_id' => $is_lp ? ((string) get_field('experiment_id') ?: null) : null,
        'lp_variant'    => $is_lp ? ((string) get_field('lp_variant') ?: 'a') : null,
    ];
}
