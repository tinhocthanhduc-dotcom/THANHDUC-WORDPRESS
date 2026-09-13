<?php
/**
 * Step 1B: safer navigation improvements for the existing Flatsome menu.
 *
 * This module does not delete, reorder or rewrite WordPress menu data. It only
 * enhances long desktop dropdowns and keeps the mobile menu touch-friendly.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/header-menu.css';
    $js_path  = THANHDUC_TOOLS_DIR . 'assets/js/header-menu.js';

    wp_enqueue_style(
        'thanhduc-header-menu',
        THANHDUC_TOOLS_URL . 'assets/css/header-menu.css',
        ['thanhduc-header-ui'],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );

    wp_enqueue_script(
        'thanhduc-header-menu',
        THANHDUC_TOOLS_URL . 'assets/js/header-menu.js',
        [],
        file_exists($js_path) ? (string) filemtime($js_path) : THANHDUC_TOOLS_VERSION,
        true
    );
}, 45);
