<?php
/**
 * v1.7.0 - Single Product Framework.
 *
 * First phase: normalize the WooCommerce/Flatsome single-product hero without
 * replacing gallery, variation, cart or product-content render paths.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_single_product_v170_profile')) {
    function thanhduc_single_product_v170_profile() {
        static $profile = null;

        if ($profile !== null) {
            return $profile;
        }

        $profile = 'default';

        if (!function_exists('is_product') || !is_product()) {
            return $profile;
        }

        $product_id = get_queried_object_id();
        if (!$product_id) {
            return $profile;
        }

        // v1.7.2.3: allow the quick-specs admin panel to explicitly select a profile.
        $manual_profile = sanitize_key((string) get_post_meta($product_id, '_tdt_qs_profile', true));
        if (in_array($manual_profile, ['ink', 'printer', 'scanner', 'parts', 'default'], true)) {
            $profile = $manual_profile;
            return $profile;
        }

        $terms = wp_get_post_terms($product_id, 'product_cat');
        if (is_wp_error($terms) || !$terms) {
            return $profile;
        }

        $slugs = [];
        foreach ($terms as $term) {
            $slugs[] = (string) $term->slug;

            $ancestors = get_ancestors((int) $term->term_id, 'product_cat', 'taxonomy');
            foreach ($ancestors as $ancestor_id) {
                $ancestor = get_term((int) $ancestor_id, 'product_cat');
                if ($ancestor && !is_wp_error($ancestor)) {
                    $slugs[] = (string) $ancestor->slug;
                }
            }
        }

        $slugs = array_values(array_unique($slugs));

        $groups = [
            'ink' => [
                'muc-in', 'muc-chinh-hang', 'muc-gia-re', 'muc-nap-chai',
                'muc-thuong-hieu', 'muc-inkviet', 'muc-in-inkmax',
            ],
            'printer' => [
                'may-in', 'may-in-cu', 'may-in-kho-a0', 'may-in-the-nhua',
                'may-in-bill-ma-vach',
            ],
            'scanner' => ['may-scan', 'may-scan-tai-lieu'],
            'parts' => ['linh-kien-may-in', 'linh-kien-hop-muc', 'vat-tu-photocopy'],
        ];

        foreach ($groups as $candidate => $group_slugs) {
            if (array_intersect($slugs, $group_slugs)) {
                $profile = $candidate;
                break;
            }
        }

        return $profile;
    }
}

add_filter('body_class', function ($classes) {
    if (!function_exists('is_product') || !is_product()) {
        return $classes;
    }

    $classes[] = 'tdt-single-product';
    $classes[] = 'tdt-single-profile-' . sanitize_html_class(thanhduc_single_product_v170_profile());

    return array_values(array_unique($classes));
}, 35);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/single-product-v170.css';
    $js_path  = THANHDUC_TOOLS_DIR . 'assets/js/single-product-v170.js';

    wp_enqueue_style(
        'thanhduc-single-product-v170',
        THANHDUC_TOOLS_URL . 'assets/css/single-product-v170.css',
        [],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );

    wp_enqueue_script(
        'thanhduc-single-product-v170',
        THANHDUC_TOOLS_URL . 'assets/js/single-product-v170.js',
        [],
        file_exists($js_path) ? (string) filemtime($js_path) : THANHDUC_TOOLS_VERSION,
        true
    );
}, 60);
