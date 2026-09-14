<?php
/**
 * v1.7.2 - Single Product compact hero + content framework.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * In-page navigation before WooCommerce tabs (default priority 10).
 * Does not replace WooCommerce tab/related render paths.
 */
add_action('woocommerce_after_single_product_summary', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    global $product;
    $has_description = $product && is_a($product, 'WC_Product') && trim((string) $product->get_description()) !== '';
    $has_specs = $product && is_a($product, 'WC_Product') && $product->has_attributes();

    if (!$has_description && !$has_specs) {
        return;
    }
    ?>
    <nav class="tdt-sp-content-nav" aria-label="Điều hướng nội dung sản phẩm">
        <?php if ($has_description) : ?>
            <a href="#tab-description">Mô tả</a>
        <?php endif; ?>
        <?php if ($has_specs) : ?>
            <a href="#tab-additional_information">Thông số</a>
        <?php endif; ?>
        <a href="#tdt-related-products">Sản phẩm liên quan</a>
    </nav>
    <?php
}, 4);

/** Stable anchor right before WooCommerce related products (default priority 20). */
add_action('woocommerce_after_single_product_summary', function () {
    echo '<span id="tdt-related-products" class="tdt-sp-related-anchor" aria-hidden="true"></span>';
}, 19);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/single-product-v172.css';
    wp_enqueue_style(
        'thanhduc-single-product-v172',
        THANHDUC_TOOLS_URL . 'assets/css/single-product-v172.css',
        ['thanhduc-single-product-v171'],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );
}, 62);
