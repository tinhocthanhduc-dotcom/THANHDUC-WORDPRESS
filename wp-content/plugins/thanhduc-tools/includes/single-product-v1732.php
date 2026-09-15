<?php
/**
 * v1.7.3.2 - Whitespace-aware related product image zoom.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_rel = 'assets/css/single-product-v1732.css';
    $js_rel  = 'assets/js/single-product-v1732.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-single-product-v1732',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-single-product-v1731'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-single-product-v1732',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-single-product-v173'],
            (string) filemtime($js_path),
            true
        );
    }
}, 275);
