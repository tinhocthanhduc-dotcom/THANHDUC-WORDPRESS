<?php
/**
 * v1.8.2 - Header live-search UX + Flatsome integration.
 *
 * Keeps Flatsome's existing autocomplete renderer/endpoint, but replaces the
 * product retrieval function with the v1.8.1 smart-search candidate engine.
 * This keeps theme compatibility while aligning live suggestions with the
 * full product-search relevance model.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v182_is_flatsome_live_search')) {
    function tdt_v182_is_flatsome_live_search() {
        if (!(function_exists('wp_doing_ajax') && wp_doing_ajax())) {
            return false;
        }

        $action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
        return $action === 'flatsome_ajax_search_products';
    }
}

if (!function_exists('tdt_v182_live_search_query')) {
    function tdt_v182_live_search_query() {
        $raw = isset($_REQUEST['query']) ? sanitize_text_field(wp_unslash($_REQUEST['query'])) : '';
        return trim($raw);
    }
}

/**
 * Flatsome calls this filter once for the product query and again for its
 * optional post/page query. Replace only those query functions; its JSON
 * renderer and selection behavior remain owned by Flatsome.
 */
add_filter('flatsome_ajax_search_function', function ($query_function, $search_query, $args, $defaults) {
    if (!tdt_v182_is_flatsome_live_search()) {
        return $query_function;
    }

    $post_type = $args['post_type'] ?? null;

    if ($post_type === 'product' && function_exists('tdt_v181_lookup_product_ids')) {
        return 'tdt_v182_flatsome_product_query';
    }

    if (is_array($post_type) && (in_array('post', $post_type, true) || in_array('page', $post_type, true))) {
        return 'tdt_v182_flatsome_content_query';
    }

    return $query_function;
}, 999, 4);

if (!function_exists('tdt_v182_flatsome_product_query')) {
    function tdt_v182_flatsome_product_query($search_query, $args, $defaults) {
        $raw = tdt_v182_live_search_query();
        if ($raw === '' || tdt_v181_strlen($raw) < 2 || tdt_v181_strlen($raw) > 100) {
            return [];
        }

        $ids = tdt_v181_lookup_product_ids($raw);
        if (!$ids) {
            return [];
        }

        // Keep Flatsome/WooCommerce visibility, stock and category constraints.
        $args['s'] = '';
        $args['post_type'] = 'product';
        $args['post__in'] = $ids;
        $args['orderby'] = 'post__in';
        $args['order'] = 'ASC';
        $args['posts_per_page'] = 8;
        $args['no_found_rows'] = true;
        $args['suppress_filters'] = false;
        $args['tdt_v182_live_search'] = 1;
        $args['tdt_v181_search_ids'] = $ids;
        $args['tdt_v182_search_raw'] = $raw;

        return get_posts($args);
    }
}

if (!function_exists('tdt_v182_flatsome_content_query')) {
    function tdt_v182_flatsome_content_query($search_query, $args, $defaults) {
        // Product search remains primary. Keep at most two useful content hits.
        $args['posts_per_page'] = 2;
        $args['no_found_rows'] = true;
        $args['suppress_filters'] = false;
        return get_posts($args);
    }
}

/**
 * v1.8.1 already covers SKU matching. Prevent Flatsome from appending a second
 * exact-SKU query, which could otherwise duplicate live suggestions.
 */
add_filter('theme_mod_search_by_sku', function ($value) {
    return tdt_v182_is_flatsome_live_search() ? 0 : $value;
}, 999);

/**
 * Fine ranking shared by the full search page and live autocomplete:
 * exact SKU -> exact title -> title prefix -> title suffix/model -> v1.8.1 rank.
 * A suffix boost is especially useful for model queries such as 4003DW, where
 * the printer title normally ends with the model while compatible toner titles
 * only mention it in the middle.
 */
add_filter('posts_orderby', function ($orderby, $query) {
    global $wpdb;

    if (!($query instanceof WP_Query)) {
        return $orderby;
    }

    $is_live = (bool) $query->get('tdt_v182_live_search');
    $is_full = (bool) $query->get('tdt_v181_smart_search');
    if (!$is_live && !$is_full) {
        return $orderby;
    }

    if ($is_full && isset($_GET['orderby']) && sanitize_key(wp_unslash($_GET['orderby'])) !== '') {
        return $orderby;
    }

    $raw = $is_live
        ? trim((string) $query->get('tdt_v182_search_raw'))
        : trim((string) $query->get('s'));

    $ids = array_values(array_filter(array_map('intval', (array) $query->get('tdt_v181_search_ids'))));
    if ($raw === '' || !$ids) {
        return $orderby;
    }

    $prefix = $wpdb->esc_like($raw) . '%';
    $suffix = '%' . $wpdb->esc_like($raw);

    $edge_rank = $wpdb->prepare(
        'CASE ' .
        'WHEN EXISTS (' .
            "SELECT 1 FROM {$wpdb->postmeta} tdt_v182_sku " .
            "WHERE tdt_v182_sku.post_id = {$wpdb->posts}.ID " .
            "AND tdt_v182_sku.meta_key = '_sku' " .
            'AND tdt_v182_sku.meta_value = %s' .
        ') THEN 0 ' .
        'WHEN EXISTS (' .
            "SELECT 1 FROM {$wpdb->posts} tdt_v182_var " .
            "INNER JOIN {$wpdb->postmeta} tdt_v182_var_sku ON tdt_v182_var_sku.post_id = tdt_v182_var.ID " .
            "WHERE tdt_v182_var.post_parent = {$wpdb->posts}.ID " .
            "AND tdt_v182_var.post_type = 'product_variation' " .
            "AND tdt_v182_var_sku.meta_key = '_sku' " .
            'AND tdt_v182_var_sku.meta_value = %s' .
        ') THEN 0 ' .
        "WHEN {$wpdb->posts}.post_title = %s THEN 1 " .
        "WHEN {$wpdb->posts}.post_title LIKE %s THEN 2 " .
        "WHEN {$wpdb->posts}.post_title LIKE %s THEN 3 " .
        'ELSE 4 END',
        $raw,
        $raw,
        $raw,
        $prefix,
        $suffix
    );

    return $edge_rank . ' ASC, FIELD(' . $wpdb->posts . '.ID,' . implode(',', $ids) . ') ASC';
}, 2000, 2);

add_filter('body_class', function ($classes) {
    if (!is_admin()) {
        $classes[] = 'tdt-search-ux-v182';
    }
    return array_values(array_unique($classes));
}, 98);

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }

    $css_rel = 'assets/css/search-ux-v182.css';
    $js_rel = 'assets/js/search-ux-v182.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-search-ux-v182',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-header-search-logo'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-search-ux-v182',
            THANHDUC_TOOLS_URL . $js_rel,
            ['jquery'],
            (string) filemtime($js_path),
            true
        );
    }
}, 270);
