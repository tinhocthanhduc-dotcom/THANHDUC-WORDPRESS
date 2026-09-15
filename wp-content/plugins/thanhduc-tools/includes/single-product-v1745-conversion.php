<?php
/**
 * v1.7.4.5 - Single Product Conversion Layer.
 *
 * Adds clear stock messaging, service/warranty facts and a mobile sticky CTA
 * without changing the v1.7.4.3 gallery/image pipeline.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1745_product')) {
    function tdt_v1745_product() {
        if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) {
            return false;
        }
        $product = wc_get_product(get_queried_object_id());
        return ($product && is_a($product, 'WC_Product')) ? $product : false;
    }
}

if (!function_exists('tdt_v1745_stock_state')) {
    function tdt_v1745_stock_state($product) {
        if (!$product || !is_a($product, 'WC_Product')) {
            return ['key' => 'contact', 'label' => 'Liên hệ xác nhận hàng'];
        }

        $status = (string) $product->get_stock_status();
        if ($status === 'outofstock') {
            return ['key' => 'out', 'label' => 'Tạm hết hàng'];
        }
        if ($status === 'onbackorder') {
            return ['key' => 'backorder', 'label' => 'Có thể đặt trước'];
        }

        if ($product->managing_stock()) {
            $qty = $product->get_stock_quantity();
            if ($qty !== null && (int) $qty > 0) {
                return ['key' => 'in', 'label' => 'Còn hàng'];
            }
        }

        // Many legacy products use WooCommerce "in stock" without quantity.
        // Do not over-promise physical stock; ask the customer to confirm first.
        return ['key' => 'contact', 'label' => 'Liên hệ xác nhận hàng'];
    }
}

if (!function_exists('tdt_v1745_warranty_value')) {
    function tdt_v1745_warranty_value($product) {
        if (!$product || !is_a($product, 'WC_Product')) {
            return '';
        }

        if (function_exists('thanhduc_single_product_v1740_collect_specs')) {
            $data = thanhduc_single_product_v1740_collect_specs($product);
            foreach ((array) ($data['items'] ?? []) as $item) {
                if (($item['label'] ?? '') === 'Bảo hành' && !empty($item['value'])) {
                    return trim((string) $item['value']);
                }
            }
        }

        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute')) {
                continue;
            }
            $name = $attribute->get_name();
            $label = function_exists('wc_attribute_label') ? wc_attribute_label($name, $product) : $name;
            $key = function_exists('thanhduc_single_product_v171_key')
                ? thanhduc_single_product_v171_key($label)
                : sanitize_title($label);
            if (!in_array($key, ['bao hanh', 'warranty'], true)) {
                continue;
            }

            $values = $attribute->is_taxonomy() && function_exists('wc_get_product_terms')
                ? wc_get_product_terms($product->get_id(), $name, ['fields' => 'names'])
                : $attribute->get_options();
            $value = trim(implode(', ', array_map('strval', (array) $values)));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }
}

add_action('woocommerce_single_product_summary', function () {
    $product = tdt_v1745_product();
    if (!$product) {
        return;
    }

    $state = tdt_v1745_stock_state($product);
    echo '<div class="tdt-sp-stock tdt-sp-stock--' . esc_attr($state['key']) . '" aria-label="Tình trạng sản phẩm">';
    echo '<span class="tdt-sp-stock__dot" aria-hidden="true"></span>';
    echo '<strong>' . esc_html($state['label']) . '</strong>';
    echo '</div>';
}, 12);

// Anchor immediately before WooCommerce cart/variation form (default priority 30).
add_action('woocommerce_single_product_summary', function () {
    echo '<span id="tdt-sp-buy" class="tdt-sp-buy-anchor" aria-hidden="true"></span>';
}, 29);

add_action('woocommerce_single_product_summary', function () {
    $product = tdt_v1745_product();
    if (!$product) {
        return;
    }

    $warranty = tdt_v1745_warranty_value($product);
    echo '<div class="tdt-sp-service-facts" aria-label="Dịch vụ bán hàng">';
    if ($warranty !== '') {
        echo '<span><strong>Bảo hành:</strong> ' . esc_html($warranty) . '</span>';
    }
    echo '<span>Hỗ trợ giao/lắp tại TP.HCM</span>';
    echo '<span>Giao hàng toàn quốc</span>';
    echo '</div>';
}, 36);

add_action('wp_footer', function () {
    $product = tdt_v1745_product();
    if (!$product) {
        return;
    }

    $phone = preg_replace('/\D+/', '', (string) apply_filters('thanhduc_single_product_phone', '0888304668'));
    $zalo = (string) apply_filters('thanhduc_single_product_zalo_url', 'https://zalo.me/0888304668');
    $can_buy = $product->is_purchasable()
        && $product->is_in_stock()
        && (string) $product->get_price() !== '';

    $buy_href = $can_buy ? '#tdt-sp-buy' : $zalo;
    $buy_target = $can_buy ? '' : ' target="_blank" rel="noopener"';
    $buy_label = $can_buy ? 'Mua hàng' : 'Liên hệ giá';
    ?>
    <nav class="tdt-sp-mobile-bar" aria-label="Liên hệ và mua hàng nhanh">
        <a class="tdt-sp-mobile-bar__item" href="tel:<?php echo esc_attr($phone); ?>">
            <span>☎</span><strong>Gọi</strong>
        </a>
        <a class="tdt-sp-mobile-bar__item" href="<?php echo esc_url($zalo); ?>" target="_blank" rel="noopener">
            <span>Z</span><strong>Zalo</strong>
        </a>
        <a class="tdt-sp-mobile-bar__buy" href="<?php echo esc_url($buy_href); ?>"<?php echo $buy_target; ?>>
            <?php echo esc_html($buy_label); ?>
        </a>
    </nav>
    <?php
}, 40);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css = 'assets/css/single-product-v1745-conversion.css';
    $path = THANHDUC_TOOLS_DIR . $css;
    wp_enqueue_style(
        'thanhduc-single-product-v1745-conversion',
        THANHDUC_TOOLS_URL . $css,
        ['thanhduc-single-product-v1740'],
        is_file($path) ? (string) filemtime($path) : THANHDUC_TOOLS_VERSION
    );
}, 10001);
