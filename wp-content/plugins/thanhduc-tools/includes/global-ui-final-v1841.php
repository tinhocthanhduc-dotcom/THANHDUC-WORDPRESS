<?php
/**
 * v1.8.4.1 - Global UI / responsive final pass.
 *
 * Only measured regressions are fixed here:
 * - homepage mobile body overflow caused by horizontal quick-nav / carousel children;
 * - mobile quantity input font size below 16px (iOS focus zoom).
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('body_class', function ($classes) {
    if (!is_admin()) {
        $classes[] = 'tdt-global-ui-v1841';
    }
    return array_values(array_unique($classes));
}, 99);

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }

    $rel  = 'assets/css/global-ui-final-v1841.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (!is_file($path)) {
        return;
    }

    wp_enqueue_style(
        'thanhduc-global-ui-v1841',
        THANHDUC_TOOLS_URL . $rel,
        [],
        (string) filemtime($path)
    );
}, 390);
