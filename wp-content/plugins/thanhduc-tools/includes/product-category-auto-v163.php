<?php
/**
 * v1.6.3 - Automatic fallback for WooCommerce product categories.
 *
 * Explicit category configs always win. Any product_cat that is not already
 * covered receives the shared category framework automatically.
 * /muc-in/ remains excluded because it is intentionally pinned to v1.4.6.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_category_auto_v163_is_covered')) {
    function thanhduc_category_auto_v163_is_covered($current_term, $configs) {
        if (!$current_term || is_wp_error($current_term) || empty($current_term->term_id)) {
            return false;
        }

        foreach ((array) $configs as $slug => $config) {
            $root_term = get_term_by('slug', $slug, 'product_cat');
            $is_root = (string) $current_term->slug === (string) $slug;
            $is_descendant = $root_term && !is_wp_error($root_term) &&
                term_is_ancestor_of((int) $root_term->term_id, (int) $current_term->term_id, 'product_cat');
            $is_quick_term = false;

            if (function_exists('thanhduc_category_framework_term_matches_item')) {
                foreach ((array) ($config['quick_items'] ?? []) as $item) {
                    if (thanhduc_category_framework_term_matches_item($current_term, $item)) {
                        $is_quick_term = true;
                        break;
                    }
                }
            }

            if ($is_root || $is_descendant || $is_quick_term) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('thanhduc_category_auto_v163_subtitle')) {
    function thanhduc_category_auto_v163_subtitle($term) {
        $description = term_description((int) $term->term_id, 'product_cat');
        $description = html_entity_decode(wp_strip_all_tags((string) $description), ENT_QUOTES, get_bloginfo('charset'));
        $description = trim(preg_replace('/\s+/u', ' ', $description));

        if ($description !== '') {
            return wp_trim_words($description, 18, '…');
        }

        return 'Sản phẩm ' . $term->name . ' · Dễ chọn theo nhu cầu · Hỗ trợ tư vấn model phù hợp';
    }
}

if (!function_exists('thanhduc_category_auto_v163_quick_items')) {
    function thanhduc_category_auto_v163_quick_items($term_id) {
        static $cache = [];

        $term_id = (int) $term_id;
        if (array_key_exists($term_id, $cache)) {
            return $cache[$term_id];
        }

        $children = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => $term_id,
            'hide_empty' => true,
            'orderby'    => 'name',
            'order'      => 'ASC',
            'number'     => 10,
        ]);

        if (is_wp_error($children) || !$children) {
            $cache[$term_id] = [];
            return $cache[$term_id];
        }

        $items = [];
        foreach ($children as $child) {
            $items[] = [
                'label' => $child->name,
                'slugs' => [$child->slug],
                'names' => [$child->name],
            ];
        }

        $cache[$term_id] = $items;
        return $cache[$term_id];
    }
}

add_filter('thanhduc_category_framework_configs', function ($configs) {
    static $decision_cache = [];

    if (is_admin() || !function_exists('is_product_category') || !is_product_category()) {
        return $configs;
    }

    $term = get_queried_object();
    if (!$term || is_wp_error($term) || empty($term->term_id) || ($term->taxonomy ?? '') !== 'product_cat') {
        return $configs;
    }

    $term_id = (int) $term->term_id;

    if (array_key_exists($term_id, $decision_cache)) {
        $cached = $decision_cache[$term_id];
        if (is_array($cached) && !empty($cached['slug']) && !empty($cached['config'])) {
            $configs[$cached['slug']] = $cached['config'];
        }
        return $configs;
    }

    /* Allow future opt-outs without changing the auto engine itself. */
    $excluded_slugs = apply_filters('thanhduc_category_framework_auto_excluded_slugs', ['muc-in']);
    if (in_array((string) $term->slug, array_map('strval', (array) $excluded_slugs), true)) {
        $decision_cache[$term_id] = false;
        return $configs;
    }

    /* Never replace a curated config from v1.5.x / v1.6.x. */
    if (thanhduc_category_auto_v163_is_covered($term, $configs)) {
        $decision_cache[$term_id] = false;
        return $configs;
    }

    $slug = (string) $term->slug;
    $name = (string) $term->name;

    $auto_config = [
        'body_class' => 'tdt-cat-auto-' . sanitize_html_class($slug),
        'aria_label' => 'Danh mục ' . $name,
        'eyebrow'    => 'Danh mục sản phẩm',
        'title'      => $name,
        'subtitle'   => thanhduc_category_auto_v163_subtitle($term),
        'note_title' => 'Chọn đúng sản phẩm',
        'note_text'  => 'Hỗ trợ kiểm tra model và nhu cầu sử dụng',
        'icon'       => 'printer',
        'quick_label'=> 'Chọn nhanh:',
        'quick_aria' => 'Chọn nhanh danh mục con của ' . $name,
        'use_current_term_title' => true,
        'quick_items'=> thanhduc_category_auto_v163_quick_items($term_id),
        'auto_generated' => true,
    ];

    $configs[$slug] = $auto_config;
    $decision_cache[$term_id] = [
        'slug'   => $slug,
        'config' => $auto_config,
    ];

    return $configs;
}, 999);

/* Marker class for future generic-category tuning and easy production inspection. */
add_filter('body_class', function ($classes) {
    if (!function_exists('thanhduc_category_framework_current')) {
        return $classes;
    }

    $config = thanhduc_category_framework_current();
    if (!empty($config['auto_generated'])) {
        $classes[] = 'tdt-category-framework-auto';
    }

    return $classes;
}, 40);
