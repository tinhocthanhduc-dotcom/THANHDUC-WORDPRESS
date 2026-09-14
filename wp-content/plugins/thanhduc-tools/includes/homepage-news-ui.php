<?php
/**
 * Step 6A: Editorial UX/UI for the homepage news/events block.
 *
 * The homepage block itself is stored in UX Builder/database. We avoid mutating
 * that content here and instead identify the existing block on the frontend,
 * add scoped classes, and style only that block.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-news-ui.css';
    $js_rel  = 'assets/js/homepage-news-ui.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-news-ui',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-news-ui',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 96);
