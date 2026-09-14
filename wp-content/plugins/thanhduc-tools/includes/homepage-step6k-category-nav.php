<?php
/**
 * Step 6K sticky homepage category navigation.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6k-category-nav.css';
    $js_rel  = 'assets/js/homepage-step6k-category-nav.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6k-category-nav',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6j-product-cards'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6k-category-nav',
            THANHDUC_TOOLS_URL . $js_rel,
            [
                'thanhduc-homepage-step6g-rich-headings',
                'thanhduc-homepage-step6j-product-cards',
            ],
            (string) filemtime($js_path),
            true
        );
    }
}, 220);
