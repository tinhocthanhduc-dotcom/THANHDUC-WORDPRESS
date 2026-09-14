<?php
/**
 * v1.4.5 - Catalogue card visual hierarchy + longer SEO preview for /muc-in/.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('body_class', function ($classes) {
    if (function_exists('thanhduc_is_muc_in_archive') && thanhduc_is_muc_in_archive()) {
        $classes[] = 'tdt-muc-in-v145';
    }
    return $classes;
});

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_is_muc_in_archive') || !thanhduc_is_muc_in_archive()) {
        return;
    }

    $css_rel  = 'assets/css/archive-muc-in-v145.css';
    $js_rel   = 'assets/js/archive-muc-in-v145.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-archive-muc-in-v145',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-archive-muc-in-v144'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-archive-muc-in-v145',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-archive-muc-in-v144'],
            (string) filemtime($js_path),
            true
        );
    }
}, 235);
