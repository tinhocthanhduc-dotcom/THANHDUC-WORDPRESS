<?php
/**
 * v1.7.4.4 - Schema Safe.
 *
 * Single-product schema policy:
 * - WooCommerce is the single Product JSON-LD source.
 * - Legacy/custom Product schema callbacks are disabled to avoid duplicates.
 * - Fake persisted aggregate-rating metadata from the old implementation is removed.
 * - Product brand is enriched only when a real brand can be detected.
 * - AggregateRating is allowed only when WooCommerce has real, visible ratings.
 *
 * Category schema remains unchanged in this release.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* -------------------------------------------------------------------------
 * Disable legacy/custom schema callbacks that overlap WooCommerce.
 * ---------------------------------------------------------------------- */
add_action('wp', function () {
    remove_action('wp_head', 'schema_product_without_price_advanced', 30);
    remove_action('wp_head', 'product_schema_universal_final_with_rating', 20);
    remove_action('wp_head', 'category_content_and_product_schema_graph', 20);

    // Safety for installs that previously loaded the Thanh Duc custom product schema.
    remove_action('wp_head', 'tdt_schema_product_without_price', 30);
    remove_action('wp_head', 'tdt_product_schema_with_price', 20);
}, 1);

/* -------------------------------------------------------------------------
 * One-time cleanup: remove synthetic rating data created by the old schema.
 * ---------------------------------------------------------------------- */
add_action('init', function () {
    $cleanup_key = 'tdt_v1744_fake_rating_cleanup_done';
    if (get_option($cleanup_key)) {
        return;
    }

    if (function_exists('delete_post_meta_by_key')) {
        delete_post_meta_by_key('_fixed_product_rating_value');
        delete_post_meta_by_key('_fixed_product_rating_count');
    }

    update_option($cleanup_key, gmdate('c'), false);
}, 20);

/* -------------------------------------------------------------------------
 * Product brand helpers.
 * ---------------------------------------------------------------------- */
if (!function_exists('tdt_v1744_schema_key')) {
    function tdt_v1744_schema_key($value) {
        $value = wp_strip_all_tags((string) $value);
        $value = remove_accents($value);
        $value = function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}

if (!function_exists('tdt_v1744_brand_from_text')) {
    function tdt_v1744_brand_from_text($text) {
        $text = ' ' . tdt_v1744_schema_key($text) . ' ';
        if (trim($text) === '') {
            return '';
        }

        // Longer/more specific names must be checked before their shorter forms.
        $brands = apply_filters('tdt_v1744_known_brands', [
            'Fuji Xerox' => ['fuji xerox', 'fujixerox'],
            'InkViet'    => ['inkviet', 'ink viet'],
            'Inkmax'     => ['inkmax', 'ink max'],
            'Topzon'     => ['topzon'],
            'E-Star'     => ['e star', 'estar'],
            'Brother'    => ['brother'],
            'Kyocera'    => ['kyocera'],
            'Lexmark'    => ['lexmark'],
            'Samsung'    => ['samsung'],
            'Pantum'     => ['pantum'],
            'Epson'      => ['epson'],
            'Canon'      => ['canon'],
            'Ricoh'      => ['ricoh'],
            'Xerox'      => ['xerox'],
            'OKI'        => ['oki'],
            'HP'         => ['hp'],
        ]);

        foreach ((array) $brands as $brand => $aliases) {
            foreach ((array) $aliases as $alias) {
                $needle = ' ' . tdt_v1744_schema_key($alias) . ' ';
                if ($needle !== '  ' && strpos($text, $needle) !== false) {
                    return (string) $brand;
                }
            }
        }

        return '';
    }
}

if (!function_exists('tdt_v1744_detect_product_brand')) {
    function tdt_v1744_detect_product_brand($product) {
        if (!$product || !is_a($product, 'WC_Product')) {
            return '';
        }

        $product_id = (int) $product->get_id();
        if (!$product_id) {
            return '';
        }

        // 1) Prefer an explicit brand taxonomy when present.
        $brand_taxonomies = apply_filters('tdt_v1744_brand_taxonomies', [
            'product_brand',
            'pwb-brand',
            'yith_product_brand',
            'pa_thuong-hieu',
            'pa_brand',
            'pa_hang',
        ]);

        foreach ((array) $brand_taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_the_terms($product_id, $taxonomy);
            if (is_wp_error($terms) || empty($terms)) {
                continue;
            }
            foreach ($terms as $term) {
                $name = trim(wp_strip_all_tags((string) $term->name));
                if ($name !== '') {
                    return $name;
                }
            }
        }

        // 2) Check WooCommerce attributes named Brand / Thương hiệu / Hãng.
        $brand_labels = [
            'brand',
            'thuong hieu',
            'hang',
            'hang san xuat',
            'nha san xuat',
            'nhan hieu',
            'manufacturer',
        ];

        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute')) {
                continue;
            }

            $name = $attribute->get_name();
            $label = function_exists('wc_attribute_label')
                ? wc_attribute_label($name, $product)
                : $name;
            $label_key = tdt_v1744_schema_key($label);

            if (!in_array($label_key, $brand_labels, true)) {
                continue;
            }

            $values = $attribute->is_taxonomy() && function_exists('wc_get_product_terms')
                ? wc_get_product_terms($product_id, $name, ['fields' => 'names'])
                : $attribute->get_options();

            foreach ((array) $values as $value) {
                $value = trim(wp_strip_all_tags((string) $value));
                if ($value !== '') {
                    return $value;
                }
            }
        }

        // 3) Conservative fallback: known brand in title/category text only.
        $context = $product->get_name();
        $categories = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'names']);
        if (!is_wp_error($categories) && $categories) {
            $context .= ' ' . implode(' ', array_map('strval', $categories));
        }

        return tdt_v1744_brand_from_text($context);
    }
}

/* -------------------------------------------------------------------------
 * Enrich WooCommerce native Product JSON-LD instead of outputting a duplicate.
 * ---------------------------------------------------------------------- */
add_filter('woocommerce_structured_data_product', function ($markup, $product) {
    if (!$product || !is_a($product, 'WC_Product') || !is_array($markup)) {
        return $markup;
    }

    $brand = tdt_v1744_detect_product_brand($product);
    $current_brand = '';
    if (!empty($markup['brand']) && is_array($markup['brand'])) {
        $current_brand = trim((string) ($markup['brand']['name'] ?? ''));
    } elseif (!empty($markup['brand']) && is_string($markup['brand'])) {
        $current_brand = trim($markup['brand']);
    }

    $site_name = trim((string) get_bloginfo('name'));
    if ($brand !== '') {
        $markup['brand'] = [
            '@type' => 'Brand',
            'name' => $brand,
        ];
    } elseif ($current_brand !== '' && $site_name !== '' && strcasecmp($current_brand, $site_name) === 0) {
        // Thành Đức is the seller, not automatically the manufacturer/brand.
        unset($markup['brand']);
    }

    // WooCommerce only creates rating markup from real approved product ratings.
    // This guard also strips aggregateRating if another filter injected one without
    // a real WooCommerce rating count visible to customers.
    $has_real_ratings = function_exists('wc_review_ratings_enabled')
        && wc_review_ratings_enabled()
        && (int) $product->get_rating_count() > 0
        && (int) $product->get_review_count() > 0;

    if (!$has_real_ratings) {
        unset($markup['aggregateRating']);
    }

    return $markup;
}, 50, 2);

/* -------------------------------------------------------------------------
 * Existing category schema - intentionally unchanged in v1.7.4.4.
 * ---------------------------------------------------------------------- */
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

/* Ensure the native WooCommerce Product JSON-LD is generated even when a
 * custom single-product layout skips the normal summary hook. WooCommerce
 * remains the sole producer; never print a competing Product schema. */
add_action('wp_footer', function () {
    if (!function_exists('is_product') || !is_product() || !function_exists('WC') || !function_exists('wc_get_product')) {
        return;
    }

    $wc = WC();
    if (!$wc || !isset($wc->structured_data)) {
        return;
    }

    $structured = $wc->structured_data;
    if (!method_exists($structured, 'get_data') || !method_exists($structured, 'generate_product_data')) {
        return;
    }

    $contains_product = function ($node) use (&$contains_product) {
        if (!is_array($node)) {
            return false;
        }
        if (isset($node['@type'])) {
            $types = (array) $node['@type'];
            if (in_array('Product', $types, true)) {
                return true;
            }
        }
        foreach ($node as $child) {
            if (is_array($child) && $contains_product($child)) {
                return true;
            }
        }
        return false;
    };

    if ($contains_product($structured->get_data())) {
        return;
    }

    $product = wc_get_product(get_queried_object_id());
    if ($product instanceof WC_Product) {
        $structured->generate_product_data($product);

        // WooCommerce intentionally skips Product markup when no valid
        // Offer, rating or review exists. Keep a truthful, offer-free
        // Product entity for printer detail pages only; do not modify
        // the established policy for other products.
        if (!$contains_product($structured->get_data()) && strpos((string) $product->get_slug(), 'may-in-') === 0) {
            $permalink = get_permalink($product->get_id());
            $markup = [
                '@type' => 'Product',
                '@id' => $permalink . '#product',
                'name' => wp_strip_all_tags($product->get_name()),
                'url' => $permalink,
                'description' => wp_strip_all_tags($product->get_short_description() ?: $product->get_description()),
                'sku' => $product->get_sku() ?: (string) $product->get_id(),
            ];
            $image_id = (int) $product->get_image_id();
            $image = $image_id ? wp_get_attachment_url($image_id) : '';
            if ($image) {
                $markup['image'] = $image;
            }
            $markup = apply_filters('woocommerce_structured_data_product', $markup, $product);
            if (is_array($markup) && isset($markup['@type']) && in_array('Product', (array) $markup['@type'], true)) {
                $structured->set_data($markup);
            }
        }
    }
}, 1);
