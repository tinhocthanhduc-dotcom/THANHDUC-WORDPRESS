<?php
/**
 * v1.8.3.9 - Cart / Checkout visual polish.
 * UI-only layer over the locked v1.8.0 commerce-flow logic.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1839_is_commerce')) {
    function tdt_v1839_is_commerce() {
        if (is_admin()) {
            return false;
        }

        $is_cart = function_exists('is_cart') && is_cart();
        $is_checkout = function_exists('is_checkout') && is_checkout();
        return $is_cart || $is_checkout;
    }
}

if (!function_exists('tdt_v1839_page_head')) {
    function tdt_v1839_page_head($title, $description) {
        echo '<section class="tdt-commerce-page-head">';
        echo '<span class="tdt-commerce-page-head__eyebrow">ĐẶT HÀNG THÀNH ĐỨC</span>';
        echo '<h1>' . esc_html($title) . '</h1>';
        echo '<p>' . esc_html($description) . '</p>';
        echo '</section>';
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_v1839_is_commerce()) {
        $classes[] = 'tdt-commerce-v1839';
    }
    return array_values(array_unique($classes));
}, 109);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v1839_is_commerce()) {
        return;
    }

    $rel = 'assets/css/cart-checkout-v1839.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (!is_file($path)) {
        return;
    }

    wp_enqueue_style(
        'thanhduc-cart-checkout-v1839',
        THANHDUC_TOOLS_URL . $rel,
        ['thanhduc-cart-checkout-v180'],
        (string) filemtime($path)
    );
}, 360);

// Non-empty cart. The empty-cart template does not execute woocommerce_before_cart.
add_action('woocommerce_before_cart', function () {
    if (!function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) {
        return;
    }

    tdt_v1839_page_head(
        'Giỏ hàng',
        'Kiểm tra sản phẩm, số lượng và tổng tiền trước khi chuyển sang thanh toán.'
    );
}, 0);

// Empty cart uses a different WooCommerce render path.
add_action('woocommerce_cart_is_empty', function () {
    tdt_v1839_page_head(
        'Giỏ hàng',
        'Giỏ hàng hiện chưa có sản phẩm. Bạn có thể quay lại cửa hàng để tiếp tục lựa chọn.'
    );
}, 1);

add_action('woocommerce_before_checkout_form', function ($checkout = null) {
    if (function_exists('is_order_received_page') && is_order_received_page()) {
        return;
    }

    tdt_v1839_page_head(
        'Thanh toán',
        'Điền thông tin nhận hàng, kiểm tra đơn và chọn phương thức thanh toán phù hợp.'
    );
}, 4);
