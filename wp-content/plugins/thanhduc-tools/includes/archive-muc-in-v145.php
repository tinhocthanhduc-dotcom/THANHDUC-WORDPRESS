<?php
/**
 * v1.4.5 - Catalogue card visual hierarchy for /muc-in/.
 *
 * The SEO preview JavaScript from the original v1.4.5 is intentionally no
 * longer enqueued. It duplicated the legacy green "Xem thêm" control already
 * present on the site. v1.4.6 restores and extends that legacy control instead.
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
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-archive-muc-in-v145',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-archive-muc-in-v144'],
            (string) filemtime($css_path)
        );
    }
}, 235);
