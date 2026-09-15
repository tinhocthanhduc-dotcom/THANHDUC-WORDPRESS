<?php
/**
 * v1.7.3 - Single Product related-products card framework.
 *
 * Keeps WooCommerce related-product selection intact while normalizing the
 * presentation to the approved Thanh Duc product-card system.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('woocommerce_output_related_products_args', function ($args) {
    if (!function_exists('is_product') || !is_product()) {
        return $args;
    }

    $args['posts_per_page'] = 4;
    $args['columns'] = 4;
    return $args;
}, 30);

add_filter('woocommerce_product_related_products_heading', function ($heading) {
    if (!function_exists('is_product') || !is_product()) {
        return $heading;
    }
    return 'Sản phẩm liên quan';
}, 30);

add_filter('body_class', function ($classes) {
    if (function_exists('is_product') && is_product()) {
        $classes[] = 'tdt-single-related-v173';
    }
    return array_values(array_unique($classes));
}, 40);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_rel = 'assets/css/single-product-v173.css';
    $js_rel = 'assets/js/single-product-v173.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-single-product-v173',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-single-product-v172'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-single-product-v173',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 64);
