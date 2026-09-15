<?php
/**
 * v1.7.3.1 - Related product image sizing fix.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_rel = 'assets/css/single-product-v1731.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-single-product-v1731',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-single-product-v173'],
            (string) filemtime($css_path)
        );
    }
}, 274);
