<?php
/**
 * Contextual internal linking v1: single articles to product categories and
 * precisely matched products. Never rewrites existing editorial content.
 */
if (!defined('ABSPATH')) { exit; }

add_filter('the_content', function ($content) {
    if (is_admin() || !is_singular('post') || !is_main_query() || !in_the_loop() || is_feed()) {
        return $content;
    }

    $post_id = get_the_ID();
    if (!$post_id) { return $content; }

    $title = (string) get_the_title($post_id);
    $normalized = function_exists('remove_accents') ? mb_strtolower(remove_accents($title), 'UTF-8') : strtolower($title);
    $category_map = [
        'hp'      => ['may-in-hp', 'muc-in-hp'],
        'canon'   => ['may-in-canon', 'muc-in-canon'],
        'brother' => ['may-in-brother', 'muc-in-brother'],
        'epson'   => ['may-in-epson', 'muc-in-epson'],
    ];

    $is_ink = (bool) preg_match('/\\b(muc|hop muc|toner|drum|nap muc)\\b/u', $normalized);
    $is_printer = (bool) preg_match('/\\b(may in|may photocopy|in hai mat|scan hai mat|nozzle check)\\b/u', $normalized) || ((bool) preg_match('/\\b(wifi|wifi direct|firmware|scan)\\b/u', $normalized) && (bool) preg_match('/\\b(may in|printer)\\b/u', $normalized));
    $brands = [];
    foreach (array_keys($category_map) as $brand) {
        if (preg_match('/\\b' . preg_quote($brand, '/') . '\\b/u', $normalized)) {
            $brands[] = $brand;
        }
    }
    if (!$is_ink && !$is_printer && !$brands) { return $content; }

    $links = [];
    foreach ($brands as $brand) {
        $slugs = $category_map[$brand];
        $preferred = $is_ink ? [$slugs[1], $slugs[0]] : [$slugs[0], $slugs[1]];
        foreach ($preferred as $slug) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $url = get_term_link($term);
                if (!is_wp_error($url)) {
                    $links[$url] = $term->name;
                    break;
                }
            }
        }
    }
    if (!$links) {
        $generic = $is_ink ? 'muc-in' : 'may-in';
        $term = get_term_by('slug', $generic, 'product_cat');
        if ($term && !is_wp_error($term)) {
            $url = get_term_link($term);
            if (!is_wp_error($url)) { $links[$url] = $term->name; }
        }
    }

    // Match concrete model tokens, not broad keywords like HP or Canon.
    // Only publicly available catalog items with the same model token qualify.
    $product_links = [];
    if (preg_match_all('/\\b(?:[a-z]{0,4}[- ]?)?[a-z]*\\d{3,5}[a-z]{0,3}\\b/iu', $title, $matches)) {
        $tokens = array_values(array_unique(array_filter(array_map('trim', $matches[0]), function ($token) {
            return strlen(preg_replace('/\\D/', '', $token)) >= 3;
        })));
        foreach (array_slice($tokens, 0, 2) as $token) {
            $query = new WP_Query([
                'post_type' => 'product', 'post_status' => 'publish',
                's' => $token, 'posts_per_page' => 8,
                'no_found_rows' => true, 'fields' => 'ids',
                'ignore_sticky_posts' => true,
            ]);
            foreach ($query->posts as $product_id) {
                $product_title = (string) get_the_title($product_id);
                if (stripos(str_replace([' ', '-'], '', $product_title), str_replace([' ', '-'], '', $token)) === false) {
                    continue;
                }
                $url = get_permalink($product_id);
                if ($url && $url !== get_permalink($post_id)) {
                    $product_links[$url] = $product_title;
                    break;
                }
            }
            if (count($product_links) >= 2) { break; }
        }
    }
    if (!$links && !$product_links) { return $content; }

    $html = '<nav class="tdt-topic-links" aria-label="Danh mục và sản phẩm liên quan">'
        . '<h2>Danh mục và sản phẩm liên quan</h2><ul>';
    foreach ($links as $url => $label) {
        $html .= '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    foreach ($product_links as $url => $label) {
        $html .= '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    $html .= '</ul></nav>';

    return $content . $html;
}, 70);
