<?php
/**
 * Step 6G rich homepage section headings based on approved visual mockup.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6g-rich-headings.css';
    $js_rel  = 'assets/js/homepage-step6g-rich-headings.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6g-rich-headings',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6f-density'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6g-rich-headings',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-homepage-step6f-density'],
            (string) filemtime($js_path),
            true
        );
    }
}, 175);
