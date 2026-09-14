<?php
/**
 * Step 6H.1 align homepage News / Events grid without truncating article content.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6h-news-balance-v2.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6h-news-balance',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6g-rich-headings'],
            (string) filemtime($css_path)
        );
    }
}, 190);
