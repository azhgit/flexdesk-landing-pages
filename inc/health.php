<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * GET /wp-json/flexdesk/v1/runtime: the PHP that actually serves web requests.
 *
 * WP-CLI (`wp eval 'echo PHP_VERSION;'`) runs the CLI PHP binary. The web server can use a
 * different build (PHP-FPM, Apache mod_php) with a different version and php.ini. Security
 * checks (PHP2Shell, CVE-2026-109618/109619) must judge the web runtime, so qa/site-health.sh
 * calls this endpoint with an Application Password.
 *
 * Admins only: the PHP version is useful to attackers, so it is never public.
 */
add_action('rest_api_init', static function (): void {
    register_rest_route('flexdesk/v1', '/runtime', [
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => static fn (): bool => current_user_can('manage_options'),
        'callback'            => static function (): WP_REST_Response {
            $response = new WP_REST_Response([
                'php_version'             => PHP_VERSION,
                // fpm-fcgi, apache2handler (mod_php), litespeed, cgi-fcgi, frankenphp ...
                'php_sapi'                => PHP_SAPI,
                'session_upload_progress' => (bool) ini_get('session.upload_progress.enabled'),
            ]);
            $response->header('Cache-Control', 'no-store');
            return $response;
        },
    ]);
});
