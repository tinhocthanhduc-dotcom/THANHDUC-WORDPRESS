<?php
/**
 * v1.7.2.1 - Single Product compact title/gallery polish.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/single-product-v1721.css';
    wp_enqueue_style(
        'thanhduc-single-product-v1721',
        THANHDUC_TOOLS_URL . 'assets/css/single-product-v1721.css',
        ['thanhduc-single-product-v172'],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );
}, 63);
