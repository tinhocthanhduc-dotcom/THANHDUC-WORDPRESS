<?php
/**
 * v1.7.1 - Single Product conversion + quick specs.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_single_product_v171_plain')) {
    function thanhduc_single_product_v171_plain($value) {
        $value = html_entity_decode(wp_strip_all_tags((string) $value), ENT_QUOTES, get_bloginfo('charset'));
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        return $value;
    }
}

if (!function_exists('thanhduc_single_product_v171_key')) {
    function thanhduc_single_product_v171_key($label) {
        $label = remove_accents(mb_strtolower(thanhduc_single_product_v171_plain($label), 'UTF-8'));
        $label = preg_replace('/[^a-z0-9]+/u', ' ', $label);
        return trim(preg_replace('/\s+/u', ' ', $label));
    }
}

if (!function_exists('thanhduc_single_product_v171_canonical_label')) {
    function thanhduc_single_product_v171_canonical_label($label) {
        $key = thanhduc_single_product_v171_key($label);

        $aliases = [
            'Mã sản phẩm'      => ['ma muc', 'ma san pham', 'ma sp', 'model', 'ma may', 'ma linh kien'],
            'Loại'             => ['loai muc', 'loai san pham', 'loai may', 'cong nghe in', 'loai'],
            'Dung lượng'       => ['dung luong', 'dung tich', 'hieu suat', 'so trang', 'so luong trang in'],
            'Máy tương thích'  => ['may dung', 'may tuong thich', 'tuong thich', 'dung cho', 'may su dung'],
            'Màu'              => ['mau muc', 'mau'],
            'Xuất xứ'          => ['xuat xu'],
            'Khổ giấy'         => ['kho giay', 'kho scan'],
            'Tốc độ'           => ['toc do', 'toc do in', 'toc do scan'],
            'Kết nối'          => ['ket noi', 'giao tiep'],
            'Chức năng'        => ['chuc nang'],
            'Bảo hành'         => ['bao hanh'],
        ];

        foreach ($aliases as $canonical => $keys) {
            foreach ($keys as $candidate) {
                if ($key === $candidate || strpos($key, $candidate . ' ') === 0) {
                    return $canonical;
                }
            }
        }

        return thanhduc_single_product_v171_plain($label);
    }
}

if (!function_exists('thanhduc_single_product_v171_excerpt_specs')) {
    function thanhduc_single_product_v171_excerpt_specs($html) {
        $working = (string) $html;
        $working = preg_replace('/<br\s*\/?\s*>/i', "\n", $working);
        $working = preg_replace('/<\/(p|li|div)>/i', "\n", $working);
        $working = preg_replace('/<li[^>]*>/i', '', $working);
        $working = html_entity_decode(wp_strip_all_tags($working), ENT_QUOTES, get_bloginfo('charset'));

        $lines = preg_split('/[\r\n]+/u', $working);
        $specs = [];
        $unmatched_words = 0;
        $total_lines = 0;

        foreach ((array) $lines as $line) {
            $line = trim(preg_replace('/^[\s\-–—•♦]+/u', '', (string) $line));
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            if ($line === '') {
                continue;
            }

            $total_lines++;
            if (preg_match('/^([^:：]{2,45})\s*[:：]\s*(.+)$/u', $line, $matches)) {
                $label = thanhduc_single_product_v171_canonical_label($matches[1]);
                $value = thanhduc_single_product_v171_plain($matches[2]);
                if ($label !== '' && $value !== '' && !isset($specs[$label])) {
                    $specs[$label] = $value;
                    continue;
                }
            }

            $unmatched_words += str_word_count($line);
        }

        return [
            'specs' => $specs,
            'replace_excerpt' => count($specs) >= 3 && $unmatched_words <= 16 && $total_lines <= (count($specs) + 2),
        ];
    }
}

if (!function_exists('thanhduc_single_product_v171_collect_specs')) {
    function thanhduc_single_product_v171_collect_specs($product = null) {
        static $cache = [];

        if (!$product && function_exists('wc_get_product')) {
            $product = wc_get_product(get_queried_object_id());
        }
        if (!$product || !is_a($product, 'WC_Product')) {
            return ['items' => [], 'replace_excerpt' => false];
        }

        $product_id = (int) $product->get_id();
        if (isset($cache[$product_id])) {
            return $cache[$product_id];
        }

        $specs = [];
        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute') || $attribute->get_variation()) {
                continue;
            }

            $name = $attribute->get_name();
            $label = function_exists('wc_attribute_label') ? wc_attribute_label($name, $product) : $name;
            $label = thanhduc_single_product_v171_canonical_label($label);

            if ($attribute->is_taxonomy()) {
                $values = function_exists('wc_get_product_terms')
                    ? wc_get_product_terms($product_id, $name, ['fields' => 'names'])
                    : [];
            } else {
                $values = $attribute->get_options();
            }

            $value = thanhduc_single_product_v171_plain(implode(', ', array_map('strval', (array) $values)));
            if ($label !== '' && $value !== '' && !isset($specs[$label])) {
                $specs[$label] = $value;
            }
        }

        $excerpt_data = thanhduc_single_product_v171_excerpt_specs($product->get_short_description());
        foreach ($excerpt_data['specs'] as $label => $value) {
            if (!isset($specs[$label])) {
                $specs[$label] = $value;
            }
        }

        $profile = function_exists('thanhduc_single_product_v170_profile')
            ? thanhduc_single_product_v170_profile()
            : 'default';

        $priority = [
            'ink' => ['Mã sản phẩm', 'Dung lượng', 'Máy tương thích', 'Loại', 'Xuất xứ', 'Màu'],
            'printer' => ['Mã sản phẩm', 'Chức năng', 'Tốc độ', 'Khổ giấy', 'Kết nối', 'Bảo hành'],
            'scanner' => ['Mã sản phẩm', 'Tốc độ', 'Khổ giấy', 'Kết nối', 'Chức năng', 'Bảo hành'],
            'parts' => ['Mã sản phẩm', 'Máy tương thích', 'Loại', 'Xuất xứ', 'Bảo hành'],
            'default' => ['Mã sản phẩm', 'Loại', 'Dung lượng', 'Máy tương thích', 'Kết nối', 'Bảo hành'],
        ];

        $ordered = [];
        foreach ($priority[$profile] ?? $priority['default'] as $label) {
            if (isset($specs[$label])) {
                $ordered[$label] = $specs[$label];
            }
        }
        foreach ($specs as $label => $value) {
            if (!isset($ordered[$label])) {
                $ordered[$label] = $value;
            }
        }

        $items = [];
        foreach (array_slice($ordered, 0, 6, true) as $label => $value) {
            $items[] = ['label' => $label, 'value' => $value];
        }

        $cache[$product_id] = [
            'items' => $items,
            'replace_excerpt' => (bool) $excerpt_data['replace_excerpt'],
        ];

        return $cache[$product_id];
    }
}

add_filter('body_class', function ($classes) {
    if (!function_exists('is_product') || !is_product()) {
        return $classes;
    }

    $data = thanhduc_single_product_v171_collect_specs();
    if (!empty($data['items'])) {
        $classes[] = 'tdt-single-has-quick-specs';
    }
    if (!empty($data['replace_excerpt'])) {
        $classes[] = 'tdt-single-replace-short-desc';
    }

    return array_values(array_unique($classes));
}, 36);

add_action('woocommerce_single_product_summary', function () {
    $data = thanhduc_single_product_v171_collect_specs();
    if (empty($data['items'])) {
        return;
    }
    ?>
    <section class="tdt-sp-quick-specs" aria-label="Thông tin nhanh sản phẩm">
        <div class="tdt-sp-quick-specs__heading">Thông tin nhanh</div>
        <div class="tdt-sp-quick-specs__grid">
            <?php foreach ($data['items'] as $item) : ?>
                <div class="tdt-sp-quick-spec">
                    <span><?php echo esc_html($item['label']); ?></span>
                    <strong><?php echo esc_html($item['value']); ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}, 21);

if (!function_exists('thanhduc_single_product_v171_icon')) {
    function thanhduc_single_product_v171_icon($name) {
        $icons = [
            'phone' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.2 3.5 4.7 5.1c-.8.5-1.1 1.5-.8 2.4 2 5.8 6.8 10.6 12.6 12.6.9.3 1.9 0 2.4-.8l1.6-2.5c.4-.7.3-1.6-.4-2.1l-3-2.2c-.6-.4-1.4-.4-1.9.1l-1.5 1.5a14 14 0 0 1-3.8-3.8l1.5-1.5c.5-.5.5-1.3.1-1.9l-2.2-3c-.5-.7-1.4-.8-2.1-.4Z"/></svg>',
            'zalo' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="4" width="19" height="16" rx="4"/><path d="M6 9h4l-4 6h4M12 15V9h3c2 0 3 1 3 3s-1 3-3 3h-3Z"/></svg>',
            'check' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>',
        ];
        return $icons[$name] ?? '';
    }
}

add_action('woocommerce_single_product_summary', function () {
    $phone = preg_replace('/\D+/', '', (string) apply_filters('thanhduc_single_product_phone', '0888304668'));
    $zalo_url = (string) apply_filters('thanhduc_single_product_zalo_url', 'https://zalo.me/0888304668');
    ?>
    <div class="tdt-sp-contact-actions" aria-label="Liên hệ tư vấn">
        <a class="tdt-sp-contact tdt-sp-contact--phone" href="tel:<?php echo esc_attr($phone); ?>">
            <span class="tdt-sp-contact__icon"><?php echo thanhduc_single_product_v171_icon('phone'); ?></span>
            <span><small>Hỗ trợ nhanh</small><strong>Gọi tư vấn</strong></span>
        </a>
        <a class="tdt-sp-contact tdt-sp-contact--zalo" href="<?php echo esc_url($zalo_url); ?>" target="_blank" rel="noopener">
            <span class="tdt-sp-contact__icon"><?php echo thanhduc_single_product_v171_icon('zalo'); ?></span>
            <span><small>Nhắn trực tiếp</small><strong>Zalo tư vấn</strong></span>
        </a>
    </div>
    <div class="tdt-sp-trust" aria-label="Cam kết hỗ trợ">
        <span><?php echo thanhduc_single_product_v171_icon('check'); ?> Hỗ trợ kiểm tra đúng model</span>
        <span><?php echo thanhduc_single_product_v171_icon('check'); ?> Báo giá rõ ràng</span>
        <span><?php echo thanhduc_single_product_v171_icon('check'); ?> Hỗ trợ hóa đơn VAT</span>
    </div>
    <?php
}, 35);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/single-product-v171.css';
    wp_enqueue_style(
        'thanhduc-single-product-v171',
        THANHDUC_TOOLS_URL . 'assets/css/single-product-v171.css',
        ['thanhduc-single-product-v170'],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );
}, 61);
