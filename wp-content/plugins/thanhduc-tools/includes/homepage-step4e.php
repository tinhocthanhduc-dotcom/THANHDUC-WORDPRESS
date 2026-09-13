<?php
/**
 * Step 4E homepage product card normalization.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-step4e-products.css';

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step4e-products',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-step4e-products.css',
            ['thanhduc-homepage-step4d'],
            (string) filemtime($css_path)
        );
    }
}, 46);
