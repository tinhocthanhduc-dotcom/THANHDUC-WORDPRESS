<?php
/**
 * v1.7.4.8 - Targeted final-HTML integrity repair.
 *
 * The active theme stack rewrites selected H1 closing tags to </p> late in the
 * response pipeline. Repair only known Thành Đức/WooCommerce title classes at
 * the final HTML boundary; do not touch arbitrary page content.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1748_repair_heading_markup')) {
    function tdt_v1748_repair_heading_markup($html) {
        if (!is_string($html) || $html === '' || stripos($html, '<h1') === false) {
            return $html;
        }

        $pattern = '~(<h1\b(?=[^>]*class=["\'][^"\']*(?:product-title|tdt-category-intro__title)[^"\']*["\'])[^>]*>)(.*?)(</p>)~is';
        return preg_replace($pattern, '$1$2</h1>', $html);
    }
}

add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    ob_start('tdt_v1748_repair_heading_markup');
}, PHP_INT_MIN);
