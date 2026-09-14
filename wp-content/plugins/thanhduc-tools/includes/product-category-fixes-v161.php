<?php
/**
 * v1.6.1 - Post-rollout fixes for shared WooCommerce category UX.
 *
 * - Support the canonical scanner category slug /may-scan-tai-lieu/ while keeping
 *   the legacy /may-scan/ config available for compatibility.
 * - Restore a reliable product count in the shared toolbar without depending on
 *   Flatsome's responsive result-count markup.
 * - Add a scanner-specific cleanup script for the legacy global category row.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('thanhduc_category_framework_configs', function ($configs) {
    if (isset($configs['may-scan']) && !isset($configs['may-scan-tai-lieu'])) {
        $scan = $configs['may-scan'];
        $scan['body_class'] = 'tdt-cat-may-scan';
        $scan['title'] = 'Máy Scan';

        /* Put the canonical term first so it wins immediately when queried. */
        $configs = ['may-scan-tai-lieu' => $scan] + $configs;
    }

    return $configs;
}, 40);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_category_framework_current')) {
        return;
    }

    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    $js_rel  = 'assets/js/product-category-framework-v161.js';
    $js_path = THANHDUC_TOOLS_DIR . $js_rel;

    if (!is_file($js_path)) {
        return;
    }

    wp_enqueue_script(
        'thanhduc-product-category-framework-v161',
        THANHDUC_TOOLS_URL . $js_rel,
        ['thanhduc-product-category-framework'],
        (string) filemtime($js_path),
        true
    );

    global $wp_query;
    $total_products = 0;

    if ($wp_query instanceof WP_Query) {
        $total_products = max(0, (int) $wp_query->found_posts);
    }

    wp_localize_script('thanhduc-product-category-framework-v161', 'ThanhDucCategoryUX161', [
        'totalProducts' => $total_products,
        'bodyClass'     => (string) ($config['body_class'] ?? ''),
        'rootSlug'      => (string) ($config['slug'] ?? ''),
    ]);
}, 265);
