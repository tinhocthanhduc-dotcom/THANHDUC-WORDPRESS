<?php
/**
 * Step 6C/6D homepage hotfixes.
 * - Hero banner hover/Flickity control fix.
 * - News / Events: exactly 5 visible posts, 1 lead + 4 secondary.
 * - Step 6D widens the lead article on desktop.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6c-fixes.css';
    $js_rel  = 'assets/js/homepage-step6c-fixes.js';
    $step6d_css_rel = 'assets/css/homepage-step6d-overrides.css';

    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;
    $step6d_css_path = THANHDUC_TOOLS_DIR . $step6d_css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6c-fixes',
            THANHDUC_TOOLS_URL . $css_rel,
            [
                'thanhduc-homepage-news-ui',
                'thanhduc-homepage-product-sections-ui',
            ],
            (string) filemtime($css_path)
        );
    }

    if (is_file($step6d_css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6d-overrides',
            THANHDUC_TOOLS_URL . $step6d_css_rel,
            ['thanhduc-homepage-step6c-fixes'],
            (string) filemtime($step6d_css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6c-fixes',
            THANHDUC_TOOLS_URL . $js_rel,
            [
                'thanhduc-homepage-step4b',
                'thanhduc-homepage-news-ui',
            ],
            (string) filemtime($js_path),
            true
        );
    }
}, 120);
