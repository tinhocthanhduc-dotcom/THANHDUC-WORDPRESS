<?php
/**
 * SEO contextual linking v2: product/category -> published editorial guides.
 * Independent of the locked WooCommerce product UI and menu CSS.
 */
if (!defined('ABSPATH')) { exit; }

if (!function_exists('tdt_v2_link_normalize')) {
    function tdt_v2_link_normalize($text) {
        $text = remove_accents(wp_strip_all_tags((string) $text));
        $text = strtolower($text);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $text));
    }
}
if (!function_exists('tdt_v2_link_brand')) {
    function tdt_v2_link_brand($text) {
        $text = ' ' . tdt_v2_link_normalize($text) . ' ';
        foreach (['brother', 'canon', 'epson', 'hp', 'pantum', 'samsung', 'ricoh', 'xerox'] as $brand) {
            if (strpos($text, ' ' . $brand . ' ') !== false) { return $brand; }
        }
        return '';
    }
}
if (!function_exists('tdt_v2_link_models')) {
    function tdt_v2_link_models($text) {
        $text = strtoupper(tdt_v2_link_normalize($text));
        preg_match_all('/\\b(?:[A-Z]{1,5}[ ]?)?[0-9]{3,5}[A-Z]{0,3}\\b/', $text, $found);
        $models = [];
        foreach ($found[0] as $value) {
            $key = str_replace(' ', '', $value);
            if (in_array($key, ['1000', '1200', '2000', '3000', '5000'], true)) { continue; }
            $models[$key] = true;
        }
        return array_slice(array_keys($models), 0, 3);
    }
}
if (!function_exists('tdt_v2_editorial_links')) {
    function tdt_v2_editorial_links($context, $brand, $models = [], $limit = 3) {
        $brand = trim((string) $brand);
        if ($brand === '' && !$models) { return ''; }

        $search = $models ? $models[0] : $brand;
        $posts = new WP_Query([
            'post_type' => 'post',
            'post_status' => 'publish',
            's' => $search,
            'posts_per_page' => 20,
            'fields' => 'ids',
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'orderby' => 'relevance',
        ]);
        $matches = [];
        foreach ($posts->posts as $post_id) {
            $heading = tdt_v2_link_normalize(get_the_title($post_id));
            $compact = str_replace(' ', '', $heading);
            $has_brand = $brand !== '' && strpos(' ' . $heading . ' ', ' ' . $brand . ' ') !== false;
            $has_model = false;
            foreach ($models as $model) {
                if (strpos(strtoupper($compact), $model) !== false) { $has_model = true; break; }
            }
            if ($models && !$has_model) { continue; }
            if ($brand !== '' && !$has_brand) { continue; }
            if ($context === 'ink' && !preg_match('/\\b(muc|hop muc|nap muc|toner|drum)\\b/', $heading)) { continue; }
            $url = get_permalink($post_id);
            if (!$url) { continue; }
            $matches[$url] = get_the_title($post_id);
            if (count($matches) >= $limit) { break; }
        }
        wp_reset_postdata();
        if (!$matches) { return ''; }

        $html = '<section class="tdt-seo-guides" aria-label="Bài hướng dẫn liên quan" style="margin:24px 0;padding:16px;border:1px solid #e5e7eb;border-radius:8px">'
            . '<h2 style="font-size:1.1rem;margin:0 0 10px">Hướng dẫn và tư vấn liên quan</h2><ul style="margin:0;padding-left:20px">';
        foreach ($matches as $url => $title) {
            $html .= '<li><a href="' . esc_url($url) . '">' . esc_html($title) . '</a></li>';
        }
        return $html . '</ul></section>';
    }
}

add_action('woocommerce_after_single_product_summary', function () {
    if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) { return; }
    $product = wc_get_product(get_queried_object_id());
    if (!$product instanceof WC_Product) { return; }

    $text = $product->get_name() . ' ' . $product->get_sku();
    $brand = tdt_v2_link_brand($text);
    $models = tdt_v2_link_models($text);
    $kind = preg_match('/\\b(muc|toner|drum|cartridge)\\b/', tdt_v2_link_normalize($text)) ? 'ink' : 'printer';
    echo tdt_v2_editorial_links($kind, $brand, $models, 3);
}, 25);

add_action('woocommerce_after_shop_loop', function () {
    if (!function_exists('is_product_category') || !is_product_category()) { return; }
    $term = get_queried_object();
    if (!$term instanceof WP_Term) { return; }
    $brand = tdt_v2_link_brand($term->name . ' ' . $term->slug);
    $context = strpos(tdt_v2_link_normalize($term->name), 'muc') !== false ? 'ink' : 'printer';
    echo tdt_v2_editorial_links($context, $brand, [], 3);
}, 25);
