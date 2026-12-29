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
    if (function_exists('tdt_legal_2027_product_condition')) {
        echo '<div class="tdt-sp-condition"><strong>Tình trạng:</strong> ' . esc_html(tdt_legal_2027_product_condition($product)) . '</div>';
    }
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
    // Only fill absent warranties for confirmed ink. Keep any explicit product data.
    if ($warranty === '' && function_exists('tdt_legal_2027_ink_warranty')) {
        $warranty = tdt_legal_2027_ink_warranty(tdt_legal_2027_product_condition($product));
    }
    // Warranty is already visible in the quick specifications when present.
    if ($warranty !== '' && function_exists('thanhduc_single_product_v1740_collect_specs')) {
        $specs = thanhduc_single_product_v1740_collect_specs($product);
        foreach ((array) ($specs['items'] ?? []) as $item) {
            if (($item['label'] ?? '') === 'Bảo hành' && !empty($item['value'])) {
                $warranty = '';
                break;
            }
        }
    }
    ?>
    <section class="tdt-sp-service-facts" aria-label="Giá, giao hàng và lắp đặt">
        <div class="tdt-sp-policy-heading">Giá &amp; chính sách giao nhận</div>
        <div class="tdt-sp-policy-row tdt-sp-policy-row--price">
            <span class="tdt-sp-policy-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="m9 11 2 2 4-4"/></svg></span>
            <div>
                <strong>Giá niêm yết đã bao gồm thuế GTGT</strong>
                <p>Thuế suất 10% từ 01/01/2027 đối với hàng hóa thuộc mức thuế này; các trường hợp khác theo quy định.</p>
                <p>Chưa bao gồm công thợ lắp đặt tận nơi.</p>
            </div>
        </div>
        <div class="tdt-sp-policy-row">
            <span class="tdt-sp-policy-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span>
            <div>
                <strong>Giao hàng toàn quốc</strong>
                <p>Qua đơn vị vận chuyển hoặc chọn gói giao 4 giờ tại nội thành TP.HCM. Phí và thời gian giao được xác nhận theo đơn hàng.</p>
            </div>
        </div>
        <div class="tdt-sp-policy-row">
            <span class="tdt-sp-policy-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 6a5 5 0 0 0-6 6L3 17l4 4 5-5a5 5 0 0 0 6-6l-4 4-4-4 4-4Z"/></svg></span>
            <div>
                <strong>Cần thợ lắp đặt tận nơi?</strong>
                <p>Liên hệ Thành Đức để báo giá công lắp theo số lượng và khoảng cách đi lại.</p>
            </div>
        </div>
        <?php if ($warranty !== '') : ?>
            <div class="tdt-sp-policy-warranty"><strong>Bảo hành:</strong> <?php echo esc_html($warranty); ?></div>
        <?php endif; ?>
        <a class="tdt-sp-policy-detail" href="<?php echo esc_url(home_url('/chinh-sach-van-chuyen/')); ?>">Xem chính sách giao nhận &amp; lắp đặt</a>
    </section>
    <?php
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
