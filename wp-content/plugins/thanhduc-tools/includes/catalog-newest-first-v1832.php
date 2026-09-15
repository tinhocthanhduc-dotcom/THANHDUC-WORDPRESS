<?php
/**
 * v1.8.3.2 - Newest products first on product catalog archives.
 *
 * Scope:
 * - Shop archive and product taxonomies only.
 * - Search keeps v1.8.1/v1.8.2 relevance ranking.
 * - Explicit customer sorting (?orderby=...) is always respected.
 * - Freshness is based on post_date, not post_modified.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1832_is_catalog_archive')) {
    function tdt_v1832_is_catalog_archive() {
        if (is_admin() || (function_exists('is_search') && is_search())) {
            return false;
        }

        $is_shop = function_exists('is_shop') && is_shop();
        $is_product_tax = function_exists('is_product_taxonomy') && is_product_taxonomy();
        $is_product_cat = function_exists('is_product_category') && is_product_category();

        return $is_shop || $is_product_tax || $is_product_cat;
    }
}

if (!function_exists('tdt_v1832_has_explicit_orderby')) {
    function tdt_v1832_has_explicit_orderby() {
        return isset($_GET['orderby']) && trim((string) wp_unslash($_GET['orderby'])) !== '';
    }
}

/* Make WooCommerce's default selector/query use "Sort by latest". */
add_filter('woocommerce_default_catalog_orderby', function ($default) {
    if (!tdt_v1832_is_catalog_archive() || tdt_v1832_has_explicit_orderby()) {
        return $default;
    }

    return 'date';
}, 999);

/*
 * Defensive enforcement after other WooCommerce/theme ordering filters.
 * Only applies when the visitor did not explicitly choose another sort mode.
 */
add_filter('woocommerce_get_catalog_ordering_args', function ($args, $orderby, $order) {
    if (!tdt_v1832_is_catalog_archive() || tdt_v1832_has_explicit_orderby()) {
        return $args;
    }

    $args['orderby'] = 'date ID';
    $args['order'] = 'DESC';

    if (isset($args['meta_key'])) {
        unset($args['meta_key']);
    }

    return $args;
}, 999, 3);

add_filter('body_class', function ($classes) {
    if (tdt_v1832_is_catalog_archive()) {
        $classes[] = 'tdt-catalog-newest-first-v1832';
    }
    return array_values(array_unique($classes));
}, 99);
