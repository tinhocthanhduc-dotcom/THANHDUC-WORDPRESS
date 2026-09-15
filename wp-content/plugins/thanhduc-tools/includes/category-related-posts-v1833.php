<?php
/**
 * v1.8.3.3 - Product category related-posts UI polish.
 *
 * The legacy related-article block is rendered by Flatsome/shortcode content.
 * We keep its data/query intact and only decorate the existing frontend DOM.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('body_class', function ($classes) {
    if (function_exists('is_product_category') && is_product_category()) {
        $classes[] = 'tdt-category-related-posts-v1833';
    }

    return $classes;
}, 92);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product_category') || !is_product_category()) {
        return;
    }

    $css_rel  = 'assets/css/category-related-posts-v1833.css';
    $js_rel   = 'assets/js/category-related-posts-v1833.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-category-related-posts-v1833',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-category-related-posts-v1833',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 320);
