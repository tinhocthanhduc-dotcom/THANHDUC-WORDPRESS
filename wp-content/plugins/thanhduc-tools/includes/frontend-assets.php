<?php
/**
 * Front-end asset cleanup.
 *
 * Replaces selected legacy inline CSS/JS emitted by the child theme with normal,
 * cacheable WordPress assets. No template markup or WooCommerce query logic is changed.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp', function () {
    // Legacy product-category read-more function outputs both CSS and JS in wp_footer.
    remove_action('wp_footer', 'chowordpress_readmore_taxonomy_flatsome');

    // Legacy horizontal-category function outputs CSS directly in wp_head.
    remove_action('wp_head', 'custom_horizontal_cats_css');
}, 1);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_woocommerce') || !is_woocommerce()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/woocommerce-cleanup.css';
    wp_enqueue_style(
        'thanhduc-woocommerce-cleanup',
        THANHDUC_TOOLS_URL . 'assets/css/woocommerce-cleanup.css',
        [],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );

    if (function_exists('is_product_category') && is_product_category()) {
        $js_path = THANHDUC_TOOLS_DIR . 'assets/js/product-category-readmore.js';
        wp_enqueue_script(
            'thanhduc-product-category-readmore',
            THANHDUC_TOOLS_URL . 'assets/js/product-category-readmore.js',
            ['jquery'],
            file_exists($js_path) ? (string) filemtime($js_path) : THANHDUC_TOOLS_VERSION,
            true
        );
    }
}, 30);
