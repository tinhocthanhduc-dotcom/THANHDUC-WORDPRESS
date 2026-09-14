<?php
/**
 * Step 6O mobile homepage polish after production audit at 375/390/430px.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6o-mobile-polish.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6o-mobile-polish',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6n-news-heading-fix'],
            (string) filemtime($css_path)
        );
    }
}, 245);
