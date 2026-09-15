<?php
/**
 * v1.7.4.8 - WooCommerce Shop Catalog baseline.
 *
 * Brings /san-pham/ onto the approved category card/grid system without
 * changing the locked Single Product runtime.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1748_is_shop')) {
    function tdt_v1748_is_shop() {
        return function_exists('is_shop') && is_shop();
    }
}

if (!function_exists('tdt_v1748_shop_items')) {
    function tdt_v1748_shop_items() {
        return [
            ['label' => 'Máy in', 'slugs' => ['may-in'], 'names' => ['Máy in']],
            ['label' => 'Mực in', 'slugs' => ['muc-in'], 'names' => ['Mực in']],
            ['label' => 'Máy in cũ', 'slugs' => ['may-in-cu'], 'names' => ['Máy in cũ']],
            ['label' => 'Máy Scan', 'slugs' => ['may-scan'], 'names' => ['Máy Scan', 'Máy scan']],
            ['label' => 'Linh kiện máy in', 'slugs' => ['linh-kien-may-in'], 'names' => ['Linh kiện máy in']],
            ['label' => 'Máy in Bill – Mã vạch', 'slugs' => ['may-in-bill-ma-vach'], 'names' => ['Máy in Bill - Mã vạch', 'Máy in bill - mã vạch']],
            ['label' => 'Máy in khổ A0', 'slugs' => ['may-in-kho-a0'], 'names' => ['Máy in khổ A0']],
            ['label' => 'Máy in thẻ nhựa', 'slugs' => ['may-in-the-nhua'], 'names' => ['Máy in thẻ nhựa']],
            ['label' => 'Vật tư PhotoCopy', 'slugs' => ['vat-tu-photocopy'], 'names' => ['Vật tư PhotoCopy', 'Vật tư Photocopy']],
        ];
    }
}

if (!function_exists('tdt_v1748_find_shop_term')) {
    function tdt_v1748_find_shop_term($item) {
        foreach ((array) ($item['slugs'] ?? []) as $slug) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        foreach ((array) ($item['names'] ?? []) as $name) {
            $term = get_term_by('name', $name, 'product_cat');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        return null;
    }
}

add_filter('body_class', function ($classes) {
    if (!tdt_v1748_is_shop()) {
        return $classes;
    }

    $classes[] = 'tdt-category-framework';
    $classes[] = 'tdt-category-framework-v151';
    $classes[] = 'tdt-shop-catalog';
    $classes[] = 'tdt-shop-catalog-v1748';
    return array_values(array_unique($classes));
}, 90);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v1748_is_shop()) {
        return;
    }

    $base_css_rel = 'assets/css/product-category-framework.css';
    $polish_css_rel = 'assets/css/product-category-framework-v151.css';
    $shop_css_rel = 'assets/css/shop-catalog-v1748.css';
    $js_rel = 'assets/js/product-category-framework.js';

    foreach ([
        'thanhduc-product-category-framework' => [$base_css_rel, []],
        'thanhduc-product-category-framework-v151' => [$polish_css_rel, ['thanhduc-product-category-framework']],
        'thanhduc-shop-catalog-v1748' => [$shop_css_rel, ['thanhduc-product-category-framework', 'thanhduc-product-category-framework-v151']],
    ] as $handle => $data) {
        $path = THANHDUC_TOOLS_DIR . $data[0];
        if (is_file($path)) {
            wp_enqueue_style($handle, THANHDUC_TOOLS_URL . $data[0], $data[1], (string) filemtime($path));
        }
    }

    $js_path = THANHDUC_TOOLS_DIR . $js_rel;
    if (is_file($js_path)) {
        wp_enqueue_script('thanhduc-shop-catalog-v1748', THANHDUC_TOOLS_URL . $js_rel, [], (string) filemtime($js_path), true);
        wp_localize_script('thanhduc-shop-catalog-v1748', 'ThanhDucCategoryUX', [
            'slug' => 'shop',
            'currentTermSlug' => '',
            'quickLabels' => array_values(array_map(function ($item) {
                return (string) $item['label'];
            }, tdt_v1748_shop_items())),
        ]);
    }
}, 245);

add_action('wp', function () {
    if (!tdt_v1748_is_shop()) {
        return;
    }

    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
}, 30);

add_action('woocommerce_before_shop_loop', function () {
    if (!tdt_v1748_is_shop()) {
        return;
    }

    echo '<section class="tdt-category-intro tdt-shop-intro" aria-label="Danh mục sản phẩm Thành Đức">';
    echo '<span class="tdt-category-intro__hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 9V3h12v6"></path><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><path d="M6 14h12v7H6z"></path><path d="M18 12h.01"></path></svg></span>';
    echo '<div class="tdt-category-intro__main">';
    echo '<span class="tdt-category-intro__eyebrow">Danh mục sản phẩm</span>';
    echo '<h1 class="tdt-category-intro__title">Sản phẩm Thành Đức</h1>';
    echo '<div class="tdt-category-intro__desc">Máy in · Mực in · Máy scan · Linh kiện · Thiết bị và vật tư văn phòng</div>';
    echo '</div>';
    echo '<div class="tdt-category-intro__note">';
    echo '<span class="tdt-category-intro__note-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"></path><path d="M21 12a9 9 0 1 1-5.3-8.2"></path></svg></span>';
    echo '<span class="tdt-category-intro__note-text"><strong>Chọn đúng sản phẩm</strong><small>Hỗ trợ kiểm tra model trước khi mua</small></span>';
    echo '</div>';
    echo '</section>';
}, 1);

add_action('woocommerce_before_shop_loop', function () {
    if (!tdt_v1748_is_shop()) {
        return;
    }

    $links = [];
    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/san-pham/');
    $links[] = '<a class="tdt-category-chip is-active" href="' . esc_url($shop_url) . '" aria-current="page">Tất cả</a>';

    foreach (tdt_v1748_shop_items() as $item) {
        $term = tdt_v1748_find_shop_term($item);
        if (!$term) {
            continue;
        }

        $url = get_term_link($term);
        if (is_wp_error($url)) {
            continue;
        }

        $links[] = '<a class="tdt-category-chip" href="' . esc_url($url) . '">' . esc_html($item['label']) . '</a>';
    }

    echo '<nav class="tdt-category-quick tdt-shop-quick" aria-label="Chọn nhanh nhóm sản phẩm">';
    echo '<span class="tdt-category-quick__label">Chọn nhanh:</span>';
    echo '<div class="tdt-category-quick__links">' . implode('', $links) . '</div>';
    echo '</nav>';
}, 4);

add_action('woocommerce_before_shop_loop', function () {
    if (!tdt_v1748_is_shop()) {
        return;
    }

    echo '<div class="tdt-category-toolbar">';
    echo '<div class="tdt-category-toolbar__count">';
    if (function_exists('woocommerce_result_count')) {
        woocommerce_result_count();
    }
    echo '</div>';
    echo '<div class="tdt-category-toolbar__sort"><span class="tdt-category-toolbar__sort-label">Sắp xếp:</span>';
    if (function_exists('woocommerce_catalog_ordering')) {
        woocommerce_catalog_ordering();
    }
    echo '</div></div>';
}, 8);
