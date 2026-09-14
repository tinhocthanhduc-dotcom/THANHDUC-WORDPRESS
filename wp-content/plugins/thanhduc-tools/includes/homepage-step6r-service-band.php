<?php
/**
 * Step 6R: visual service band for the homepage benefits strip.
 * Fills the empty transition between News / Events and the footer benefits
 * without adding more homepage content.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6r-service-band.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6r-service-band',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6p-cwv'],
            (string) filemtime($css_path)
        );
    }
}, 260);
