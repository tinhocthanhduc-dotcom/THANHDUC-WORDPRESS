<?php
/**
 * v1.7.3.6 - Final render fix for single-product images.
 *
 * - Keep the original WooCommerce image for the main gallery so no product
 *   detail is lost by the normalized crop pipeline.
 * - Keep v3 normalized derivatives only for Related Product cards.
 * - Load a final CSS layer that gives image links a real box and increases
 *   usable visual area without using transform zoom/cropping.
 */

if (!defined('ABSPATH')) {
    exit;
}

// v1.7.3.5 also applied the normalized derivative to the main gallery. That is
// useful for diagnosis but not desirable for production because a dominant
// segment crop can remove edge details. Restore WooCommerce's normal single
// image for the hero. Related/archive cards still use tdt_product_normalized_v3.
add_filter('woocommerce_gallery_image_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return 'woocommerce_single';
    }
    return $size;
}, 5000);

add_filter('body_class', function ($classes) {
    if (function_exists('is_product') && is_product()) {
        $classes[] = 'tdt-single-product-v1736';
    }
    return array_values(array_unique($classes));
}, 60);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_rel = 'assets/css/single-product-v1736.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-single-product-v1736',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-single-product-v173'],
            (string) filemtime($css_path)
        );
    }
}, 120);
