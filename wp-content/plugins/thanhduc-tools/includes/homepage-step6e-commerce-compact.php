<?php
/**
 * Step 6E homepage commerce compaction.
 * - Consolidate duplicate compatible-toner presentation.
 * - Show four representative products per homepage category.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6e-commerce-compact.css';
    $js_rel  = 'assets/js/homepage-step6e-commerce-compact.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6e-commerce-compact',
            THANHDUC_TOOLS_URL . $css_rel,
            [
                'thanhduc-homepage-product-sections-ui',
                'thanhduc-homepage-step6d-overrides',
            ],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6e-commerce-compact',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-homepage-product-sections-ui'],
            (string) filemtime($js_path),
            true
        );
    }
}, 135);
