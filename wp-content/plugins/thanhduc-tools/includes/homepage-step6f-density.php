<?php
/**
 * Step 6F homepage density polish.
 * - Reduce product-card height ~10%.
 * - Tighten section spacing to 20px.
 * - Reduce whitespace before footer.
 * - Normalize News heading to the product heading system.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6f-density.css';
    $js_rel  = 'assets/js/homepage-step6f-density.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6f-density',
            THANHDUC_TOOLS_URL . $css_rel,
            [
                'thanhduc-homepage-step6e-commerce-compact',
                'thanhduc-homepage-news-ui',
                'thanhduc-footer-benefits-polish',
            ],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6f-density',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-homepage-news-ui'],
            (string) filemtime($js_path),
            true
        );
    }
}, 160);
