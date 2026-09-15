<?php
/**
 * v1.8.3.1 - Category heading semantic hotfix.
 *
 * Loaded after the legacy Muc in modules so the final WooCommerce loop output
 * always contains a real H1 even when an older FTP-synced renderer still emits
 * the historical div + ARIA heading markup.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('woocommerce_before_shop_loop', function () {
    if (!function_exists('thanhduc_is_muc_in_archive') || !thanhduc_is_muc_in_archive()) {
        return;
    }

    $GLOBALS['tdt_v1831_muc_heading_buffer_level'] = ob_get_level();
    ob_start();
}, 0);

add_action('woocommerce_before_shop_loop', function () {
    if (!array_key_exists('tdt_v1831_muc_heading_buffer_level', $GLOBALS)) {
        return;
    }

    $start_level = (int) $GLOBALS['tdt_v1831_muc_heading_buffer_level'];
    unset($GLOBALS['tdt_v1831_muc_heading_buffer_level']);

    if (ob_get_level() <= $start_level) {
        return;
    }

    $buffer = ob_get_clean();
    $pattern = '#<div(?=[^>]*class=["\'][^"\']*tdt-muc-in-intro__title[^"\']*["\'])(?=[^>]*role=["\']heading["\'])(?=[^>]*aria-level=["\']1["\'])[^>]*>(.*?)</div>#is';
    $replacement = '<h1 class="tdt-muc-in-intro__title">$1</h1>';
    $buffer = preg_replace($pattern, $replacement, $buffer, 1);

    echo $buffer;
}, 2);

add_filter('body_class', function ($classes) {
    if (function_exists('thanhduc_is_muc_in_archive') && thanhduc_is_muc_in_archive()) {
        $classes[] = 'tdt-category-heading-v1831';
    }
    return array_values(array_unique($classes));
}, 99);
