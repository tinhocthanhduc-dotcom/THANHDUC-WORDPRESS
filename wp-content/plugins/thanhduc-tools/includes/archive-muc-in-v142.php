<?php
/**
 * v1.4.2 - Visual proportion and icon polish for /muc-in/.
 * Loaded after v1.4.1 so the approved structure remains unchanged.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_is_muc_in_archive') || !thanhduc_is_muc_in_archive()) {
        return;
    }

    $css_rel  = 'assets/css/archive-muc-in-v142.css';
    $js_rel   = 'assets/js/archive-muc-in-v142.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-archive-muc-in-v142',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-archive-muc-in-v141'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-archive-muc-in-v142',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-archive-muc-in-v141'],
            (string) filemtime($js_path),
            true
        );
    }
}, 225);
