<?php
/**
 * v1.5.0 - Reusable WooCommerce product-category UX framework.
 *
 * First rollout: /may-in/ only. The approved /muc-in/ v1.4.6 remains untouched
 * until the shared framework is validated in production.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_category_framework_configs')) {
    function thanhduc_category_framework_configs() {
        $configs = [
            'may-in' => [
                'body_class' => 'tdt-cat-may-in',
                'aria_label' => 'Danh mục máy in',
                'eyebrow'    => 'Danh mục sản phẩm',
                'title'      => 'Máy in',
                'subtitle'   => 'Canon · HP · Brother · Epson · Chọn nhanh theo thương hiệu',
                'note_title' => 'Chọn đúng máy in',
                'note_text'  => 'Hỗ trợ theo nhu cầu & công suất in',
                'icon'       => 'printer',
                'quick_label'=> 'Chọn nhanh:',
                'quick_aria' => 'Chọn nhanh máy in theo hãng',
                'quick_items'=> [
                    [
                        'label' => 'Máy in HP',
                        'slugs' => ['may-in-hp'],
                        'names' => ['Máy in hp', 'Máy in HP'],
                    ],
                    [
                        'label' => 'Máy in Canon',
                        'slugs' => ['may-in-canon'],
                        'names' => ['Máy in canon', 'Máy in Canon'],
                    ],
                    [
                        'label' => 'Máy in Brother',
                        'slugs' => ['may-in-brother'],
                        'names' => ['Máy in brother', 'Máy in Brother'],
                    ],
                    [
                        'label' => 'Máy in Epson',
                        'slugs' => ['may-in-epson'],
                        'names' => ['Máy in epson', 'Máy in Epson'],
                    ],
                    [
                        'label' => 'Máy in Pantum',
                        'slugs' => ['may-in-pantum'],
                        'names' => ['Máy in Pantum', 'Máy in pantum'],
                    ],
                ],
            ],
        ];

        return apply_filters('thanhduc_category_framework_configs', $configs);
    }
}

if (!function_exists('thanhduc_category_framework_current')) {
    function thanhduc_category_framework_current() {
        if (!function_exists('is_product_category')) {
            return null;
        }

        foreach (thanhduc_category_framework_configs() as $slug => $config) {
            if (is_product_category($slug)) {
                $config['slug'] = $slug;
                return $config;
            }
        }

        return null;
    }
}

if (!function_exists('thanhduc_category_framework_find_term')) {
    function thanhduc_category_framework_find_term($slugs, $names = []) {
        foreach ((array) $slugs as $slug) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        foreach ((array) $names as $name) {
            $term = get_term_by('name', $name, 'product_cat');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        return null;
    }
}

if (!function_exists('thanhduc_category_framework_icon')) {
    function thanhduc_category_framework_icon($name) {
        if ($name === 'printer') {
            return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6"></path><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><path d="M6 14h12v7H6z"></path><path d="M18 12h.01"></path></svg>';
        }

        return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle></svg>';
    }
}

add_filter('body_class', function ($classes) {
    $config = thanhduc_category_framework_current();
    if (!$config) {
        return $classes;
    }

    $classes[] = 'tdt-category-framework';
    $classes[] = sanitize_html_class($config['body_class']);
    return $classes;
});

add_action('wp_enqueue_scripts', function () {
    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    $css_rel  = 'assets/css/product-category-framework.css';
    $js_rel   = 'assets/js/product-category-framework.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-product-category-framework',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-product-category-framework',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );

        $labels = [];
        foreach ($config['quick_items'] as $item) {
            $labels[] = $item['label'];
        }

        wp_localize_script('thanhduc-product-category-framework', 'ThanhDucCategoryUX', [
            'slug'        => $config['slug'],
            'quickLabels' => $labels,
        ]);
    }
}, 240);

add_action('wp', function () {
    if (!thanhduc_category_framework_current()) {
        return;
    }

    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
}, 20);

add_action('woocommerce_before_shop_loop', function () {
    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    echo '<section class="tdt-category-intro" aria-label="' . esc_attr($config['aria_label']) . '">';
    echo '<span class="tdt-category-intro__hero-icon" aria-hidden="true">' . thanhduc_category_framework_icon($config['icon']) . '</span>';
    echo '<div class="tdt-category-intro__main">';
    echo '<span class="tdt-category-intro__eyebrow">' . esc_html($config['eyebrow']) . '</span>';
    echo '<div class="tdt-category-intro__title" role="heading" aria-level="1">' . esc_html($config['title']) . '</div>';
    echo '<div class="tdt-category-intro__desc">' . esc_html($config['subtitle']) . '</div>';
    echo '</div>';
    echo '<div class="tdt-category-intro__note">';
    echo '<span class="tdt-category-intro__note-icon" aria-hidden="true">' . thanhduc_category_framework_icon('printer') . '</span>';
    echo '<span class="tdt-category-intro__note-text"><strong>' . esc_html($config['note_title']) . '</strong><small>' . esc_html($config['note_text']) . '</small></span>';
    echo '</div>';
    echo '</section>';
}, 1);

add_action('woocommerce_before_shop_loop', function () {
    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    $links = [];

    foreach ($config['quick_items'] as $item) {
        $term = thanhduc_category_framework_find_term($item['slugs'], $item['names']);
        if (!$term) {
            continue;
        }

        $url = get_term_link($term);
        if (is_wp_error($url)) {
            continue;
        }

        $links[] = sprintf(
            '<a class="tdt-category-chip" href="%s"><span class="tdt-category-chip__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.59 13.41 11 23H4v-7l9.59-9.59a2 2 0 0 1 2.82 0l4.18 4.18a2 2 0 0 1 0 2.82Z"></path><path d="M7.5 7.5h.01"></path></svg></span>%s</a>',
            esc_url($url),
            esc_html($item['label'])
        );
    }

    if (!$links) {
        return;
    }

    echo '<nav class="tdt-category-quick" aria-label="' . esc_attr($config['quick_aria']) . '">';
    echo '<span class="tdt-category-quick__label">' . esc_html($config['quick_label']) . '</span>';
    echo '<div class="tdt-category-quick__links">' . implode('', $links) . '</div>';
    echo '</nav>';
}, 4);

add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_category_framework_current()) {
        return;
    }

    echo '<div class="tdt-category-toolbar">';
    echo '<div class="tdt-category-toolbar__count">';
    if (function_exists('woocommerce_result_count')) {
        woocommerce_result_count();
    }
    echo '</div>';
    echo '<div class="tdt-category-toolbar__sort">';
    if (function_exists('woocommerce_catalog_ordering')) {
        woocommerce_catalog_ordering();
    }
    echo '</div>';
    echo '</div>';
}, 8);
