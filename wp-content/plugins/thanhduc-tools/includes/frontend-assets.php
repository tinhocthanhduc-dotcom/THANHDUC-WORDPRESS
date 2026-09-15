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

// Stable loader bridge for v1.8.3.5.
// This existing module is already present in older cached bootstraps, so it safely
// activates the new blog-category module even during an OPcache transition.
$thanhduc_blog_category_v1835 = THANHDUC_TOOLS_DIR . 'includes/blog-category-v1835.php';
if (is_file($thanhduc_blog_category_v1835)) {
    require_once $thanhduc_blog_category_v1835;
}

// Stable loader bridge for v1.8.3.6 Single Post UI.
$thanhduc_single_post_v1836 = THANHDUC_TOOLS_DIR . 'includes/single-post-v1836.php';
if (is_file($thanhduc_single_post_v1836)) {
    require_once $thanhduc_single_post_v1836;
}

// Stable loader bridge for v1.8.3.7 Static Content Page UI.
$thanhduc_static_content_v1837 = THANHDUC_TOOLS_DIR . 'includes/static-content-pages-v1837.php';
if (is_file($thanhduc_static_content_v1837)) {
    require_once $thanhduc_static_content_v1837;
}

// Stable loader bridge for v1.8.3.8 Product Search Results UI.
$thanhduc_search_results_v1838 = THANHDUC_TOOLS_DIR . 'includes/search-results-ui-v1838.php';
if (is_file($thanhduc_search_results_v1838)) {
    require_once $thanhduc_search_results_v1838;
}

// Stable loader bridge for v1.8.5.0 Performance / Technical SEO.
$thanhduc_performance_seo_v1850 = THANHDUC_TOOLS_DIR . 'includes/performance-seo-v1850.php';
if (is_file($thanhduc_performance_seo_v1850)) {
    require_once $thanhduc_performance_seo_v1850;
}

add_action('wp', function () {
    remove_action('wp_footer', 'chowordpress_readmore_taxonomy_flatsome');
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
