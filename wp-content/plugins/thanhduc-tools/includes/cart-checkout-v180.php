<?php
/**
 * v1.8.0 - Cart / Checkout UX baseline.
 *
 * Goals:
 * - improve cart and checkout hierarchy without replacing WooCommerce forms;
 * - keep active payment gateways and order-processing logic untouched;
 * - clarify Vietnamese checkout labels/placeholders without removing fields;
 * - provide canonical Thành Đức sales/technical support and policy links.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v180_is_commerce_flow')) {
    function tdt_v180_is_commerce_flow() {
        if (is_admin()) {
            return false;
        }

        $is_cart = function_exists('is_cart') && is_cart();
        $is_checkout = function_exists('is_checkout') && is_checkout();
        return $is_cart || $is_checkout;
    }
}

if (!function_exists('tdt_v180_company_value')) {
    function tdt_v180_company_value($key, $fallback = '') {
        return function_exists('tdt_v1747_company')
            ? (string) tdt_v1747_company($key, $fallback)
            : (string) $fallback;
    }
}

if (!function_exists('tdt_v180_flow_steps')) {
    function tdt_v180_flow_steps($active = 'cart') {
        $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/gio-hang/');
        $checkout_url = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/thanh-toan/');

        $steps = [
            'cart' => ['01', 'Giỏ hàng', $cart_url],
            'checkout' => ['02', 'Thông tin & thanh toán', $checkout_url],
            'done' => ['03', 'Hoàn tất', ''],
        ];

        echo '<nav class="tdt-commerce-steps" aria-label="Tiến trình đặt hàng">';
        foreach ($steps as $key => $step) {
            $classes = ['tdt-commerce-step'];
            if ($key === $active) {
                $classes[] = 'is-active';
            }
            if (($active === 'checkout' && $key === 'cart') || ($active === 'done' && $key !== 'done')) {
                $classes[] = 'is-complete';
            }

            $inner = '<span class="tdt-commerce-step__index">' . esc_html($step[0]) . '</span>'
                . '<span class="tdt-commerce-step__label">' . esc_html($step[1]) . '</span>';

            if ($step[2] && $key !== 'done') {
                echo '<a class="' . esc_attr(implode(' ', $classes)) . '" href="' . esc_url($step[2]) . '">' . $inner . '</a>';
            } else {
                echo '<span class="' . esc_attr(implode(' ', $classes)) . '">' . $inner . '</span>';
            }
        }
        echo '</nav>';
    }
}

if (!function_exists('tdt_v180_support_panel')) {
    function tdt_v180_support_panel($compact = false) {
        $sales = tdt_v180_company_value('phone_display', '0888 304 668');
        $sales_digits = tdt_v180_company_value('phone_digits', '0888304668');
        $tech = tdt_v180_company_value('tech_phone_display', '0888 799 559');
        $tech_digits = tdt_v180_company_value('tech_phone_digits', '0888799559');

        $class = 'tdt-commerce-support' . ($compact ? ' is-compact' : '');
        echo '<aside class="' . esc_attr($class) . '" aria-label="Hỗ trợ đơn hàng Thành Đức">';
        echo '<div class="tdt-commerce-support__head"><strong>Cần hỗ trợ đơn hàng?</strong><span>Thành Đức hỗ trợ kiểm tra sản phẩm và thông tin giao hàng.</span></div>';
        echo '<div class="tdt-commerce-support__links">';
        echo '<a href="tel:' . esc_attr($sales_digits) . '"><small>Hotline bán hàng</small><b>' . esc_html($sales) . '</b></a>';
        echo '<a href="tel:' . esc_attr($tech_digits) . '"><small>Hỗ trợ kỹ thuật</small><b>' . esc_html($tech) . '</b></a>';
        echo '</div>';
        echo '</aside>';
    }
}

if (!function_exists('tdt_v180_shipping_quote_row')) {
    function tdt_v180_shipping_quote_row() {
        if (!function_exists('WC') || !WC()->cart) {
            return;
        }

        foreach (WC()->cart->get_cart() as $item) {
            $product = $item['data'] ?? null;
            if ($product && is_callable([$product, 'needs_shipping']) && $product->needs_shipping()) {
                echo '<tr class="tdt-shipping-quote"><th>Phí giao hàng</th>';
                echo '<td data-title="Phí giao hàng"><strong>Báo riêng</strong>';
                echo '<small>Tổng tiền chưa bao gồm phí giao hàng.</small></td></tr>';
                return;
            }
        }
    }
}

// Shipping is quoted separately; this is a disclosure, not a calculated fee.
add_action('woocommerce_cart_totals_before_order_total', 'tdt_v180_shipping_quote_row');
add_action('woocommerce_review_order_before_order_total', 'tdt_v180_shipping_quote_row');

add_filter('body_class', function ($classes) {
    if (!tdt_v180_is_commerce_flow()) {
        return $classes;
    }

    $classes[] = 'tdt-commerce-v180';
    if (function_exists('is_cart') && is_cart()) {
        $classes[] = 'tdt-cart-v180';
    }
    if (function_exists('is_checkout') && is_checkout()) {
        $classes[] = 'tdt-checkout-v180';
    }
    if (function_exists('is_order_received_page') && is_order_received_page()) {
        $classes[] = 'tdt-order-received-v180';
    }

    return array_values(array_unique($classes));
}, 100);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v180_is_commerce_flow()) {
        return;
    }

    $rel = 'assets/css/cart-checkout-v180.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-cart-checkout-v180',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 270);

add_action('woocommerce_before_cart', function () {
    echo '<div class="tdt-commerce-intro tdt-commerce-intro--cart">';
    tdt_v180_flow_steps('cart');
    echo '<div class="tdt-commerce-intro__text"><strong>Kiểm tra lại sản phẩm trước khi thanh toán</strong><span>Có thể thay đổi số lượng hoặc xóa sản phẩm ngay trong giỏ hàng.</span></div>';
    echo '</div>';
}, 1);

add_action('woocommerce_cart_actions', function () {
    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/san-pham/');
    echo '<a class="button tdt-continue-shopping" href="' . esc_url($shop_url) . '">Tiếp tục mua hàng</a>';
}, 5);

add_action('woocommerce_after_cart_totals', function () {
    tdt_v180_support_panel(true);
}, 30);

add_action('woocommerce_before_checkout_form', function ($checkout) {
    if (function_exists('is_order_received_page') && is_order_received_page()) {
        return;
    }

    echo '<div class="tdt-commerce-intro tdt-commerce-intro--checkout">';
    tdt_v180_flow_steps('checkout');
    echo '<div class="tdt-commerce-intro__text"><strong>Thông tin giao hàng & thanh toán</strong><span>Vui lòng kiểm tra số điện thoại và địa chỉ trước khi đặt hàng.</span></div>';
    echo '</div>';
}, 5);

add_filter('woocommerce_checkout_fields', function ($fields) {
    if (isset($fields['billing']['billing_last_name'])) {
        $fields['billing']['billing_last_name']['label'] = 'Họ và tên đệm';
        $fields['billing']['billing_last_name']['placeholder'] = 'Ví dụ: Nguyễn Văn';
    }
    if (isset($fields['billing']['billing_first_name'])) {
        $fields['billing']['billing_first_name']['label'] = 'Tên';
        $fields['billing']['billing_first_name']['placeholder'] = 'Ví dụ: An';
    }
    if (isset($fields['billing']['billing_company'])) {
        $fields['billing']['billing_company']['label'] = 'Tên công ty (nếu có)';
        $fields['billing']['billing_company']['placeholder'] = 'Nhập tên công ty nếu cần';
    }
    if (isset($fields['billing']['billing_country'])) {
        $fields['billing']['billing_country']['label'] = 'Quốc gia / Khu vực';
    }
    if (isset($fields['billing']['billing_address_1'])) {
        $fields['billing']['billing_address_1']['label'] = 'Địa chỉ giao hàng';
        $fields['billing']['billing_address_1']['placeholder'] = 'Số nhà, tên đường';
    }
    if (isset($fields['billing']['billing_address_2'])) {
        $fields['billing']['billing_address_2']['label'] = 'Thông tin địa chỉ bổ sung';
        $fields['billing']['billing_address_2']['placeholder'] = 'Tòa nhà, tầng, số phòng… (nếu có)';
    }
    if (isset($fields['billing']['billing_postcode'])) {
        $fields['billing']['billing_postcode']['label'] = 'Mã bưu chính (nếu có)';
        $fields['billing']['billing_postcode']['placeholder'] = 'Không bắt buộc nếu khu vực không yêu cầu';
    }
    if (isset($fields['billing']['billing_city'])) {
        $fields['billing']['billing_city']['label'] = 'Quận / Huyện';
        $fields['billing']['billing_city']['placeholder'] = 'Nhập Quận / Huyện';
    }
    if (isset($fields['billing']['billing_state'])) {
        $fields['billing']['billing_state']['label'] = 'Tỉnh / Thành phố';
    }
    if (isset($fields['billing']['billing_phone'])) {
        $fields['billing']['billing_phone']['label'] = 'Số điện thoại';
        $fields['billing']['billing_phone']['placeholder'] = 'Số điện thoại nhận hàng';
    }
    if (isset($fields['billing']['billing_email'])) {
        $fields['billing']['billing_email']['label'] = 'Email';
        $fields['billing']['billing_email']['placeholder'] = 'Email nhận thông tin đơn hàng';
    }
    if (isset($fields['order']['order_comments'])) {
        $fields['order']['order_comments']['label'] = 'Ghi chú đơn hàng';
        $fields['order']['order_comments']['placeholder'] = 'Model máy, thời gian giao hàng hoặc yêu cầu khác (nếu có)';
    }

    return $fields;
}, 999);

add_action('woocommerce_review_order_before_payment', function () {
    echo '<div class="tdt-payment-heading">';
    echo '<strong>Phương thức thanh toán</strong>';
    echo '<span>Chọn hình thức phù hợp trước khi đặt hàng.</span>';
    echo '</div>';
}, 5);

add_action('woocommerce_review_order_after_submit', function () {
    $payment_url = home_url('/hinh-thuc-thanh-toan/');
    $delivery_url = home_url('/chinh-sach-giao-nhan-va-lap-dat/');
    $returns_url = home_url('/chinh-sach-doi-va-tra-hang/');

    echo '<div class="tdt-checkout-policy-links" aria-label="Chính sách mua hàng">';
    echo '<span>Thông tin tham khảo:</span>';
    echo '<a href="' . esc_url($payment_url) . '" target="_blank" rel="noopener">Thanh toán</a>';
    echo '<a href="' . esc_url($delivery_url) . '" target="_blank" rel="noopener">Giao nhận</a>';
    echo '<a href="' . esc_url($returns_url) . '" target="_blank" rel="noopener">Đổi trả</a>';
    echo '</div>';
    tdt_v180_support_panel(true);
}, 30);

add_action('woocommerce_thankyou', function ($order_id) {
    if (!$order_id) {
        return;
    }

    echo '<div class="tdt-order-received-support">';
    echo '<strong>Đơn hàng đã được ghi nhận.</strong>';
    echo '<span>Nếu cần bổ sung thông tin, vui lòng liên hệ Thành Đức và cung cấp mã đơn hàng.</span>';
    tdt_v180_support_panel(true);
    echo '</div>';
}, 30);
