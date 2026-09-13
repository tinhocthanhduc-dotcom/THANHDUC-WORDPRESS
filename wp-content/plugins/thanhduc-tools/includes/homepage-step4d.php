<?php
/**
 * Step 4D homepage category/service shortcuts.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-step4d.css';
    $js_path  = THANHDUC_TOOLS_DIR . 'assets/js/homepage-step4d.js';

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step4d',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-step4d.css',
            ['thanhduc-homepage-step4b'],
            (string) filemtime($css_path)
        );
    }

    if (file_exists($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step4d',
            THANHDUC_TOOLS_URL . 'assets/js/homepage-step4d.js',
            ['thanhduc-homepage-step4b'],
            (string) filemtime($js_path),
            true
        );
    }
}, 45);
