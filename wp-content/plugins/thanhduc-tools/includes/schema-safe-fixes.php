<?php
/**
 * Safe compatibility fixes for legacy schema callbacks in the SIEUTOCVIET child theme.
 *
 * These callbacks intentionally preserve the current public schema structure as much as
 * possible while fixing clear runtime/scope/loop bugs. Broader schema consolidation with
 * Yoast will be handled separately.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Disable only the legacy callbacks that have clear correctness/runtime issues.
 * This runs after the theme has registered its hooks and before wp_head executes.
 */
add_action('wp', function () {
    remove_action('wp_head', 'schema_product_without_price_advanced', 30);
    remove_action('wp_head', 'product_schema_universal_final_with_rating', 20);
    remove_action('wp_head', 'category_content_and_product_schema_graph', 20);
}, 1);

add_action('wp_head', 'tdt_schema_product_without_price', 30);
function tdt_schema_product_without_price() {
    if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) {
        return;
    }

    $post_id = get_queried_object_id();
    $product = wc_get_product($post_id);
    if (!$product) {
        return;
    }

    $price = $product->get_price();
    if ($price !== '' && is_numeric($price)) {
        return;
    }

    $post = get_post($post_id);
    if (!$post) {
        return;
    }

    $url  = get_permalink($post_id);
    $name = get_the_title($post_id);
    $desc = get_the_excerpt($post_id);
    if (!$desc) {
        $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 55);
    }

    $image     = get_the_post_thumbnail_url($post_id, 'full');
    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();
    $language  = get_bloginfo('language');

    $breadcrumb = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Trang chủ',
                'item' => $site_url,
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $name,
                'item' => $url,
            ],
        ],
    ];

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Article',
                '@id' => $url . '#article',
                'headline' => $name,
                'description' => $desc,
                'image' => $image ? [$image] : null,
                'about' => [
                    '@type' => 'Thing',
                    'name' => $name,
                    'url' => $url,
                ],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $url,
                ],
                'author' => [
                    '@type' => 'Organization',
                    'name' => $site_name,
                    'url' => $site_url,
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $site_name,
                    'url' => $site_url,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $logo,
                    ],
                ],
                'inLanguage' => $language,
                'datePublished' => get_the_date('c', $post_id),
                'dateModified' => get_the_modified_date('c', $post_id),
            ],
            [
                '@type' => 'WebPage',
                '@id' => $url,
                'url' => $url,
                'name' => $name,
                'isPartOf' => [
                    '@id' => $site_url . '#website',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $site_url . '#website',
                'url' => $site_url,
                'name' => $site_name,
            ],
            [
                '@type' => 'Organization',
                '@id' => $site_url . '#organization',
                'name' => $site_name,
                'url' => $site_url,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $logo,
                ],
            ],
            $breadcrumb,
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

add_action('wp_head', 'tdt_product_schema_with_price', 20);
function tdt_product_schema_with_price() {
    if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) {
        return;
    }

    $post_id = get_queried_object_id();
    $product = wc_get_product($post_id);
    if (!$product) {
        return;
    }

    $price = $product->get_price();
    if ($price === '' || !is_numeric($price)) {
        return;
    }

    $post = get_post($post_id);
    if (!$post) {
        return;
    }

    $url  = get_permalink($post_id);
    $name = get_the_title($post_id);
    $desc = get_the_excerpt($post_id);
    if (!$desc) {
        $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 40);
    }

    $image = get_the_post_thumbnail_url($post_id, 'full');
    if (!$image) {
        return;
    }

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

    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();
    $currency  = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'VND';

    // Preserve the current rating behavior for now; only fix the invalid rand() call.
    // Removal/consolidation of synthetic ratings is a separate SEO phase.
    $rating_value = get_post_meta($post_id, '_fixed_product_rating_value', true);
    $rating_count = get_post_meta($post_id, '_fixed_product_rating_count', true);

    if (!$rating_value || !$rating_count) {
        $rating_value = rand(46, 49) / 10;
        $rating_count = rand(365, 651);

        update_post_meta($post_id, '_fixed_product_rating_value', $rating_value);
        update_post_meta($post_id, '_fixed_product_rating_count', $rating_count);
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $site_url . '#organization',
                'name' => $site_name,
                'url' => $site_url,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $logo,
                ],
            ],
            [
                '@type' => 'Product',
                '@id' => $url . '#product',
                'name' => $name,
                'url' => $url,
                'image' => [$image],
                'description' => $desc,
                'brand' => [
                    '@type' => 'Brand',
                    'name' => $site_name,
                ],
                'aggregateRating' => [
                    '@type' => 'AggregateRating',
                    'ratingValue' => (string) $rating_value,
                    'ratingCount' => (int) $rating_count,
                    'bestRating' => '5',
                    'worstRating' => '1',
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (string) $price,
                    'priceCurrency' => $currency,
                    'availability' => $availability,
                    'url' => $url,
                    'seller' => [
                        '@id' => $site_url . '#organization',
                    ],
                ],
            ],
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

add_action('wp_head', 'tdt_category_content_and_product_schema', 20);
function tdt_category_content_and_product_schema() {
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

    $name = $term->name;
    $desc = trim(wp_strip_all_tags(term_description($term->term_id)));
    $desc = preg_replace('/\s+/', ' ', $desc);
    if (mb_strlen($desc) < 200) {
        return;
    }

    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();
    $image     = $logo ?: $site_url;

    $items = [];
    $position = 1;

    // Do not consume the main WordPress loop inside wp_head.
    global $wp_query;
    $posts = ($wp_query instanceof WP_Query && is_array($wp_query->posts)) ? $wp_query->posts : [];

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
                        'priceCurrency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'VND',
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

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Article',
                '@id' => $url . '#article',
                'headline' => $name,
                'description' => $desc,
                'image' => [
                    '@type' => 'ImageObject',
                    'url' => $image,
                ],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $url,
                ],
                'author' => [
                    '@type' => 'Organization',
                    'name' => $site_name,
                    'url' => $site_url,
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $site_name,
                    'url' => $site_url,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $logo,
                    ],
                ],
                'about' => [
                    '@type' => 'Thing',
                    'name' => $name,
                ],
                'inLanguage' => get_bloginfo('language'),
                'datePublished' => date('c'),
                'dateModified' => date('c'),
            ],
            [
                '@type' => 'CollectionPage',
                '@id' => $url . '#collection',
                'url' => $url,
                'name' => $name,
                'description' => $desc,
                'isPartOf' => [
                    '@id' => $site_url . '#website',
                ],
                'mainEntity' => [
                    '@id' => $url . '#itemlist',
                ],
            ],
            [
                '@type' => 'ItemList',
                '@id' => $url . '#itemlist',
                'name' => 'Danh sách trong ' . $name,
                'numberOfItems' => count($items),
                'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
                'itemListElement' => $items,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $site_url . '#website',
                'url' => $site_url,
                'name' => $site_name,
            ],
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}
