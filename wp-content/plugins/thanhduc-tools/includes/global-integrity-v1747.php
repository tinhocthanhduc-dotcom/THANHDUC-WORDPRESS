<?php
/**
 * v1.7.4.7 - Global integrity baseline.
 *
 * Goals:
 * - one canonical company/contact profile for frontend modules;
 * - enforce one H1 per WooCommerce product/category page;
 * - repair the broken Flatsome product-title markup without changing layout;
 * - expose a stable runtime marker for live smoke tests.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1747_company_profile')) {
    function tdt_v1747_company_profile() {
        static $profile = null;
        if ($profile !== null) {
            return $profile;
        }

        $profile = [
            'name'               => 'CÔNG TY TNHH THƯƠNG MẠI DỊCH VỤ TIN HỌC THÀNH ĐỨC',
            'tax_id'             => '0313015734',
            'address_line1'      => 'Số 58 Đường Mã Lò',
            'ward'               => 'Phường Bình Trị Đông',
            'city'               => 'TP. Hồ Chí Minh',
            'address'            => 'Số 58 Đường Mã Lò, Phường Bình Trị Đông, TP. Hồ Chí Minh',
            'phone_display'      => '0888 304 668',
            'phone_digits'       => '0888304668',
            'tech_phone_display' => '0888 799 559',
            'tech_phone_digits'  => '0888799559',
            'email'              => 'tinhocthanhduc@gmail.com',
            'zalo_url'           => 'https://zalo.me/0888304668',
        ];

        $profile = (array) apply_filters('tdt_company_profile', $profile);
        return $profile;
    }
}

if (!function_exists('tdt_v1747_company')) {
    function tdt_v1747_company($key, $default = '') {
        $profile = tdt_v1747_company_profile();
        return array_key_exists($key, $profile) ? $profile[$key] : $default;
    }
}

add_filter('thanhduc_single_product_phone', function ($phone) {
    return (string) tdt_v1747_company('phone_digits', $phone);
}, 999);

add_filter('thanhduc_single_product_zalo_url', function ($url) {
    return (string) tdt_v1747_company('zalo_url', $url);
}, 999);

if (!function_exists('tdt_v1747_demote_legacy_h1')) {
    function tdt_v1747_demote_legacy_h1($html) {
        $html = (string) $html;
        if ($html === '' || stripos($html, '<h1') === false) {
            return $html;
        }

        $html = preg_replace('/<h1\b([^>]*)>/i', '<h2$1>', $html);
        $html = preg_replace('/<\/h1\s*>/i', '</h2>', $html);
        return $html;
    }
}

add_filter('woocommerce_product_get_description', function ($description, $product) {
    if (is_admin()) {
        return $description;
    }
    return tdt_v1747_demote_legacy_h1($description);
}, 9999, 2);

add_filter('woocommerce_product_get_short_description', function ($description, $product) {
    if (is_admin()) {
        return $description;
    }
    return tdt_v1747_demote_legacy_h1($description);
}, 9999, 2);

add_filter('term_description', function ($description, $term_id = 0) {
    if (is_admin() || !function_exists('is_tax') || !is_tax('product_cat')) {
        return $description;
    }
    return tdt_v1747_demote_legacy_h1($description);
}, 9999, 2);

if (!function_exists('tdt_v1747_render_product_title')) {
    function tdt_v1747_render_product_title() {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        $title = get_the_title();
        if ($title === '') {
            return;
        }

        echo '<h1 class="product-title product_title entry-title">' . esc_html($title) . '</h1>';
    }
}

/**
 * The active Flatsome title override renders `<h1 ...>Title</p>`. Flatsome can
 * register the standard Woo title callback after `wp`, so mutate the summary
 * hook immediately before the single-product template renders it.
 */
add_action('woocommerce_before_single_product', function () {
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
    remove_action('woocommerce_single_product_summary', 'tdt_v1747_render_product_title', 5);
    add_action('woocommerce_single_product_summary', 'tdt_v1747_render_product_title', 5);
}, -9999);

add_filter('body_class', function ($classes) {
    if (!is_admin()) {
        $classes[] = 'tdt-global-integrity-v1747';
    }
    return array_values(array_unique($classes));
}, 95);
