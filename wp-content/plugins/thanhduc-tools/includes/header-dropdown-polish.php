<?php
/**
 * Step 6M polished header dropdowns and cart stacking.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $css_rel = 'assets/css/header-dropdown-polish.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (!is_file($css_path)) {
        return;
    }

    $deps = ['thanhduc-header-ui'];

    if (is_front_page()) {
        $deps[] = 'thanhduc-homepage-step6k-category-nav';
    }

    wp_enqueue_style(
        'thanhduc-header-dropdown-polish',
        THANHDUC_TOOLS_URL . $css_rel,
        $deps,
        (string) filemtime($css_path)
    );
}, 245);
