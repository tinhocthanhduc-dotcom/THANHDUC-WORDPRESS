<?php
/**
 * v1.7.4.9 - Catalog cleanup.
 *
 * Non-destructive cleanup for the main WooCommerce shop archive:
 * - Keep printer/ink/scanner/parts catalog focused.
 * - Exclude the legacy "Thiết bị tin học" family from /san-pham/ only.
 * - Keep direct product URLs, search history and product data untouched.
 * - Products with no public price remain visible and are handled by the
 *   existing "Liên hệ giá" card UX.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1749_is_main_shop')) {
    function tdt_v1749_is_main_shop() {
        return !is_admin() && function_exists('is_shop') && is_shop();
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_v1749_is_main_shop()) {
        $classes[] = 'tdt-catalog-cleanup-v1749';
    }
    return array_values(array_unique($classes));
}, 95);

/**
 * Remove only the legacy IT-device family from the main shop archive.
 * include_children=true also covers keyboard/mouse/monitor descendants.
 */
add_action('woocommerce_product_query', function ($query) {
    if (!tdt_v1749_is_main_shop() || !is_object($query)) {
        return;
    }

    $legacy_term = get_term_by('slug', 'thiet-bi-tin-hoc', 'product_cat');
    if (!$legacy_term || is_wp_error($legacy_term)) {
        return;
    }

    $tax_query = (array) $query->get('tax_query');
    $tax_query[] = [
        'taxonomy'         => 'product_cat',
        'field'            => 'term_id',
        'terms'            => [(int) $legacy_term->term_id],
        'operator'         => 'NOT IN',
        'include_children' => true,
    ];

    $query->set('tax_query', $tax_query);
}, 30);
