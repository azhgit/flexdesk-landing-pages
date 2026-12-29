<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

const FLEXDESK_VERSION = '0.1.0';

foreach (['setup', 'cpt', 'acf', 'tracking', 'demo', 'consent', 'lead-form', 'schema', 'seo', 'health', 'promo', 'icon'] as $file) {
    require_once __DIR__ . "/inc/{$file}.php";
}
