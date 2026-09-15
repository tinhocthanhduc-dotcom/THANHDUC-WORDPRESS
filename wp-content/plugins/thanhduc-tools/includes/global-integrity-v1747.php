<?php
/**
 * v1.7.4.7 - Global integrity baseline.
 *
 * Goals:
 * - one canonical company/contact profile for frontend modules;
 * - enforce one H1 per WooCommerce product/category page by demoting legacy
 *   H1 tags stored inside old product/term descriptions to H2;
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
            'name'          => 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC',
            'tax_id'        => '0313015734',
            'address_line1' => '58 Đường Mã Lò',
            'ward'          => 'P. Bình Trị Đông',
            'city'          => 'TP. Hồ Chí Minh',
            'address'       => '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh',
            'phone_display' => '0888 304 668',
            'phone_digits'  => '0888304668',
            'email'         => 'info@thanhduc.vn',
            'zalo_url'      => 'https://zalo.me/0888304668',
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

// Keep existing Single Product extension points but source their values centrally.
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

// Scope normalization to stored WooCommerce description fields only. Do not
// filter the final `the_content` HTML because Flatsome may render the canonical
// product title through that pipeline.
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

// Product-category archive title remains the only H1; old taxonomy copy may
// contain pasted H1 tags from legacy SEO content.
add_filter('term_description', function ($description, $term_id = 0) {
    if (is_admin() || !function_exists('is_tax') || !is_tax('product_cat')) {
        return $description;
    }
    return tdt_v1747_demote_legacy_h1($description);
}, 9999, 2);

add_filter('body_class', function ($classes) {
    if (!is_admin()) {
        $classes[] = 'tdt-global-integrity-v1747';
    }
    return array_values(array_unique($classes));
}, 95);
