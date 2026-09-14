<?php
/**
 * Step 6B homepage product section heading normalization.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-product-sections-ui.css';
    $js_path = THANHDUC_TOOLS_DIR . 'assets/js/homepage-product-sections-ui.js';

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-product-sections-ui',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-product-sections-ui.css',
            ['thanhduc-homepage-step4e-products'],
            (string) filemtime($css_path)
        );
    }

    if (file_exists($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-product-sections-ui',
            THANHDUC_TOOLS_URL . 'assets/js/homepage-product-sections-ui.js',
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 98);
