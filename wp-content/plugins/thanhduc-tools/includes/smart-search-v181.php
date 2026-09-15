<?php
/**
 * v1.8.1 - Smart product search.
 *
 * Goals:
 * - keep search scoped to frontend WooCommerce product searches;
 * - search title/content plus SKU and local WooCommerce product attributes;
 * - rank exact SKU/title matches ahead of compatibility/content matches;
 * - keep explicit customer sorting intact;
 * - avoid schema/data migrations and keep the existing Flatsome search form.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v181_strlen')) {
    function tdt_v181_strlen($value) {
        $value = (string) $value;
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}

if (!function_exists('tdt_v181_query_is_product_search')) {
    function tdt_v181_query_is_product_search($query, $main_only = true) {
        if (!($query instanceof WP_Query) || !$query->is_search()) {
            return false;
        }

        if ($main_only && !$query->is_main_query()) {
            return false;
        }

        if (is_admin() && !(function_exists('wp_doing_ajax') && wp_doing_ajax())) {
            return false;
        }

        $post_type = $query->get('post_type');
        if (is_array($post_type)) {
            return in_array('product', $post_type, true);
        }

        return (string) $post_type === 'product';
    }
}

if (!function_exists('tdt_v181_search_terms')) {
    function tdt_v181_search_terms($raw) {
        $raw = trim(wp_strip_all_tags((string) $raw));
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $terms = [];
        foreach ((array) $parts as $part) {
            $part = trim((string) $part);
            if ($part === '' || tdt_v181_strlen($part) < 2) {
                continue;
            }
            if (!in_array($part, $terms, true)) {
                $terms[] = $part;
            }
            if (count($terms) >= 6) {
                break;
            }
        }

        return $terms;
    }
}

if (!function_exists('tdt_v181_lookup_product_ids')) {
    function tdt_v181_lookup_product_ids($raw) {
        global $wpdb;

        $raw = trim(wp_strip_all_tags((string) $raw));
        $raw_length = tdt_v181_strlen($raw);
        if ($raw === '' || $raw_length < 2 || $raw_length > 100) {
            return [];
        }

        $terms = tdt_v181_search_terms($raw);
        if (!$terms) {
            return [];
        }

        $groups = [];
        foreach ($terms as $term) {
            $like = '%' . $wpdb->esc_like($term) . '%';
            $groups[] = $wpdb->prepare(
                '(' .
                'p.post_title LIKE %s OR ' .
                'p.post_excerpt LIKE %s OR ' .
                'p.post_content LIKE %s OR ' .
                'EXISTS (' .
                    "SELECT 1 FROM {$wpdb->postmeta} tdt_pm " .
                    'WHERE tdt_pm.post_id = p.ID ' .
                    "AND tdt_pm.meta_key IN ('_sku','_product_attributes') " .
                    'AND tdt_pm.meta_value LIKE %s' .
                ') OR ' .
                'EXISTS (' .
                    "SELECT 1 FROM {$wpdb->posts} tdt_v " .
                    "INNER JOIN {$wpdb->postmeta} tdt_vpm ON tdt_vpm.post_id = tdt_v.ID " .
                    'WHERE tdt_v.post_parent = p.ID ' .
                    "AND tdt_v.post_type = 'product_variation' " .
                    "AND tdt_vpm.meta_key = '_sku' " .
                    'AND tdt_vpm.meta_value LIKE %s' .
                ')' .
                ')',
                $like,
                $like,
                $like,
                $like,
                $like
            );
        }

        $contains = '%' . $wpdb->esc_like($raw) . '%';
        $prefix = $wpdb->esc_like($raw) . '%';

        $rank_sql = $wpdb->prepare(
            'CASE ' .
            'WHEN EXISTS (' .
                "SELECT 1 FROM {$wpdb->postmeta} tdt_rank_sku " .
                'WHERE tdt_rank_sku.post_id = p.ID ' .
                "AND tdt_rank_sku.meta_key = '_sku' " .
                'AND tdt_rank_sku.meta_value = %s' .
            ') THEN 0 ' .
            'WHEN EXISTS (' .
                "SELECT 1 FROM {$wpdb->posts} tdt_rank_v " .
                "INNER JOIN {$wpdb->postmeta} tdt_rank_vsku ON tdt_rank_vsku.post_id = tdt_rank_v.ID " .
                'WHERE tdt_rank_v.post_parent = p.ID ' .
                "AND tdt_rank_v.post_type = 'product_variation' " .
                "AND tdt_rank_vsku.meta_key = '_sku' " .
                'AND tdt_rank_vsku.meta_value = %s' .
            ') THEN 0 ' .
            'WHEN p.post_title = %s THEN 1 ' .
            'WHEN p.post_title LIKE %s THEN 5 ' .
            'WHEN p.post_title LIKE %s THEN 10 ' .
            'WHEN EXISTS (' .
                "SELECT 1 FROM {$wpdb->postmeta} tdt_rank_sku_like " .
                'WHERE tdt_rank_sku_like.post_id = p.ID ' .
                "AND tdt_rank_sku_like.meta_key = '_sku' " .
                'AND tdt_rank_sku_like.meta_value LIKE %s' .
            ') THEN 15 ' .
            'WHEN EXISTS (' .
                "SELECT 1 FROM {$wpdb->postmeta} tdt_rank_attr " .
                'WHERE tdt_rank_attr.post_id = p.ID ' .
                "AND tdt_rank_attr.meta_key = '_product_attributes' " .
                'AND tdt_rank_attr.meta_value LIKE %s' .
            ') THEN 20 ' .
            'WHEN p.post_excerpt LIKE %s THEN 25 ' .
            'WHEN p.post_content LIKE %s THEN 30 ' .
            'ELSE 40 END',
            $raw,
            $raw,
            $raw,
            $prefix,
            $contains,
            $contains,
            $contains,
            $contains,
            $contains
        );

        $sql =
            "SELECT p.ID, {$rank_sql} AS tdt_rank " .
            "FROM {$wpdb->posts} p " .
            "WHERE p.post_type = 'product' " .
            "AND p.post_status = 'publish' " .
            "AND p.post_password = '' " .
            'AND ' . implode(' AND ', $groups) . ' ' .
            'ORDER BY tdt_rank ASC, p.post_date DESC ' .
            'LIMIT 1000';

        $ids = $wpdb->get_col($sql);
        return array_values(array_unique(array_map('intval', (array) $ids)));
    }
}

/**
 * WooCommerce prepares catalogue visibility/order filters on pre_get_posts.
 * Run late so its setup cannot overwrite our final candidate `post__in` list.
 */
add_action('pre_get_posts', function ($query) {
    if (!tdt_v181_query_is_product_search($query, true)) {
        return;
    }

    $raw = trim((string) $query->get('s'));
    $raw_length = tdt_v181_strlen($raw);
    if ($raw === '' || $raw_length < 2 || $raw_length > 100) {
        return;
    }

    $ids = tdt_v181_lookup_product_ids($raw);
    $query->set('post__in', $ids ?: [0]);
    $query->set('tdt_v181_smart_search', 1);
    $query->set('tdt_v181_search_ids', $ids);
}, 9999);

/**
 * The smart lookup already resolves the candidate product IDs. Keep the
 * original `s` query var for headings/forms but skip WordPress' second search
 * condition so SKU/attribute-only matches are not filtered out again.
 */
add_filter('posts_search', function ($search, $query) {
    if ($query instanceof WP_Query && $query->get('tdt_v181_smart_search')) {
        return '';
    }
    return $search;
}, 999, 2);

/**
 * Preserve explicit visitor sorting. Without an explicit orderby, honor the
 * ranked ID order generated above instead of the site's global price default.
 */
add_filter('posts_orderby', function ($orderby, $query) {
    global $wpdb;

    if (!($query instanceof WP_Query) || !$query->get('tdt_v181_smart_search')) {
        return $orderby;
    }

    if (isset($_GET['orderby']) && sanitize_key(wp_unslash($_GET['orderby'])) !== '') {
        return $orderby;
    }

    $ids = array_values(array_filter(array_map('intval', (array) $query->get('tdt_v181_search_ids'))));
    if (!$ids) {
        return $orderby;
    }

    return 'FIELD(' . $wpdb->posts . '.ID,' . implode(',', $ids) . ') ASC';
}, 999, 2);

if (!function_exists('tdt_v181_is_product_search_screen')) {
    function tdt_v181_is_product_search_screen() {
        if (is_admin() || !function_exists('is_search') || !is_search()) {
            return false;
        }

        $post_type = get_query_var('post_type');
        if (is_array($post_type)) {
            return in_array('product', $post_type, true);
        }

        return (string) $post_type === 'product';
    }
}

add_filter('woocommerce_default_catalog_orderby', function ($orderby) {
    if (tdt_v181_is_product_search_screen() && empty($_GET['orderby'])) {
        return 'relevance';
    }
    return $orderby;
}, 999);

add_filter('woocommerce_catalog_orderby', function ($options) {
    if (tdt_v181_is_product_search_screen()) {
        $options['relevance'] = 'Liên quan nhất';
    }
    return $options;
}, 999);

add_filter('woocommerce_default_catalog_orderby_options', function ($options) {
    if (tdt_v181_is_product_search_screen()) {
        $options['relevance'] = 'Liên quan nhất';
    }
    return $options;
}, 999);

add_filter('woocommerce_page_title', function ($title) {
    if (!tdt_v181_is_product_search_screen()) {
        return $title;
    }

    $term = trim((string) get_search_query());
    return $term !== '' ? 'Kết quả tìm kiếm: “' . $term . '”' : 'Kết quả tìm kiếm';
}, 999);

add_filter('document_title_parts', function ($parts) {
    if (!tdt_v181_is_product_search_screen()) {
        return $parts;
    }

    $term = trim((string) get_search_query());
    $parts['title'] = $term !== '' ? 'Kết quả tìm kiếm “' . $term . '”' : 'Kết quả tìm kiếm';
    return $parts;
}, 999);

add_filter('body_class', function ($classes) {
    if (tdt_v181_is_product_search_screen()) {
        $classes[] = 'tdt-smart-search-v181';
    }
    return array_values(array_unique($classes));
}, 97);

add_action('woocommerce_before_shop_loop', function () {
    if (!tdt_v181_is_product_search_screen()) {
        return;
    }

    echo '<div class="tdt-search-guide-v181" role="note">';
    echo '<strong>Tìm kiếm thông minh</strong>';
    echo '<span>Ưu tiên model máy, mã mực, SKU và máy tương thích.</span>';
    echo '</div>';
}, 3);

add_action('woocommerce_no_products_found', function () {
    if (!tdt_v181_is_product_search_screen()) {
        return;
    }

    echo '<div class="tdt-search-empty-help-v181">';
    echo '<strong>Chưa thấy đúng sản phẩm?</strong> ';
    echo '<span>Thử nhập ngắn hơn theo model máy hoặc mã mực, ví dụ: <b>4003DW</b>, <b>W1510A</b>, <b>TN-B022</b>.</span>';
    echo '</div>';
}, 20);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v181_is_product_search_screen()) {
        return;
    }

    $rel = 'assets/css/smart-search-v181.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-smart-search-v181',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 265);
