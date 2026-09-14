<?php
/**
 * Step 6N scoped News / Events heading overlay fix.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6n-news-heading-fix.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6n-news-heading-fix',
            THANHDUC_TOOLS_URL . $css_rel,
            [
                'thanhduc-homepage-news-ui',
                'thanhduc-homepage-step6g-rich-headings',
            ],
            (string) filemtime($css_path)
        );
    }
}, 235);
