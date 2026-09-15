<?php
/**
 * v1.8.3 - Performance / Technical SEO safeguards.
 *
 * Scope:
 * - keep Yoast as the owner of page-level category schema;
 * - replace the legacy category graph with a compact ItemList only;
 * - normalize category H1 semantics without changing approved layouts.
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
 * schema-safe-fixes.php is loaded before this module. Remove only its category
 * callback; WooCommerce Product schema enrichment in that file remains active.
 */
remove_action('wp_head', 'tdt_category_content_and_product_schema', 20);

if (!function_exists('tdt_v183_category_itemlist_schema')) {
    function tdt_v183_category_itemlist_schema() {
        if (!function_exists('is_product_category') || !is_product_category()) {
            return;
        }

        $term = get_queried_object();
        if (!$term || empty($term->term_id)) {
            return;
        }

        $url = get_term_link($term);
        if (is_wp_error($url)) {
            return;
        }

        /* Preserve the previous rollout scope: categories with meaningful SEO copy. */
        $desc = trim(wp_strip_all_tags(term_description($term->term_id)));
        $desc = preg_replace('/\s+/', ' ', $desc);
        $desc_length = function_exists('mb_strlen') ? mb_strlen($desc) : strlen($desc);
        if ($desc_length < 200) {
            return;
        }

        global $wp_query;
        $posts = ($wp_query instanceof WP_Query && is_array($wp_query->posts))
            ? $wp_query->posts
            : [];

        $items = [];
        $position = 1;

        foreach ($posts as $post_obj) {
            if (!$post_obj instanceof WP_Post) {
                continue;
            }

            $item_url = get_permalink($post_obj->ID);
            $item = [
                '@type' => 'Thing',
                'name' => get_the_title($post_obj->ID),
                'url' => $item_url,
            ];

            if ($post_obj->post_type === 'product' && function_exists('wc_get_product')) {
                $product = wc_get_product($post_obj->ID);
                if ($product) {
                    $item = [
                        '@type' => 'Product',
                        'name' => get_the_title($post_obj->ID),
                        'url' => $item_url,
                    ];

                    $price = $product->get_price();
                    if ($price !== '' && is_numeric($price)) {
                        switch ($product->get_stock_status()) {
                            case 'outofstock':
                                $availability = 'https://schema.org/OutOfStock';
                                break;
                            case 'onbackorder':
                                $availability = 'https://schema.org/BackOrder';
                                break;
                            default:
                                $availability = 'https://schema.org/InStock';
                                break;
                        }

                        $item['offers'] = [
                            '@type' => 'Offer',
                            'priceCurrency' => function_exists('get_woocommerce_currency')
                                ? get_woocommerce_currency()
                                : 'VND',
                            'price' => (string) $price,
                            'availability' => $availability,
                            'url' => $item_url,
                        ];
                    }
                }
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'item' => $item,
            ];
        }

        if (!$items) {
            return;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            '@id' => $url . '#itemlist',
            'url' => $url,
            'name' => 'Danh sách trong ' . $term->name,
            'numberOfItems' => count($items),
            'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
            'itemListElement' => $items,
        ];

        echo '<script id="tdt-v183-category-itemlist" type="application/ld+json">'
            . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . '</script>' . "\n";
    }
}
add_action('wp_head', 'tdt_v183_category_itemlist_schema', 20);

/*
 * The repository v140 renderer now emits a real H1. This narrow hook-level
 * fallback also upgrades an older synced renderer if FTP state still serves the
 * legacy div/ARIA heading. Only priority-1 archive output is buffered.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!function_exists('thanhduc_is_muc_in_archive') || !thanhduc_is_muc_in_archive()) {
        return;
    }

    $GLOBALS['tdt_v183_muc_heading_buffer_level'] = ob_get_level();
    ob_start();
}, 0);

add_action('woocommerce_before_shop_loop', function () {
    if (!array_key_exists('tdt_v183_muc_heading_buffer_level', $GLOBALS)) {
        return;
    }

    $start_level = (int) $GLOBALS['tdt_v183_muc_heading_buffer_level'];
    unset($GLOBALS['tdt_v183_muc_heading_buffer_level']);

    if (ob_get_level() <= $start_level) {
        return;
    }

    $buffer = ob_get_clean();
    $legacy = '<div class="tdt-muc-in-intro__title" role="heading" aria-level="1">Mực in</div>';
    $semantic = '<h1 class="tdt-muc-in-intro__title">Mực in</h1>';

    echo str_replace($legacy, $semantic, $buffer);
}, 2);

/* A div became a semantic H1 in v1.8.3; keep the approved visual spacing. */
add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_is_muc_in_archive') || !thanhduc_is_muc_in_archive()) {
        return;
    }

    wp_add_inline_style(
        'thanhduc-archive-muc-in-v141',
        'body.tdt-muc-in-v141 .tdt-muc-in-intro__title{margin:0;}'
    );
}, 300);

add_filter('body_class', function ($classes) {
    $classes[] = 'tdt-performance-seo-v183';
    return array_values(array_unique($classes));
}, 98);
