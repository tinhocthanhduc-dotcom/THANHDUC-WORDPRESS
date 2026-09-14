<?php
/**
 * v1.4.0 - Product category UX for /muc-in/.
 *
 * Scope is intentionally limited to the root "Mực in" product category.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_is_muc_in_archive')) {
    function thanhduc_is_muc_in_archive() {
        return function_exists('is_product_category') && is_product_category('muc-in');
    }
}

add_filter('body_class', function ($classes) {
    if (thanhduc_is_muc_in_archive()) {
        $classes[] = 'tdt-muc-in-v140';
    }

    return $classes;
});

add_action('wp_enqueue_scripts', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    $css_rel  = 'assets/css/archive-muc-in-v140.css';
    $js_rel   = 'assets/js/archive-muc-in-v140.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-archive-muc-in-v140',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-archive-muc-in-v140',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 220);

/**
 * Keep the product list high on the page. The taxonomy description is still
 * rendered in full for SEO/content value, but after the catalogue instead of
 * pushing products below the fold.
 */
add_action('wp', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);
    add_action('woocommerce_after_shop_loop', 'thanhduc_muc_in_archive_description', 35);
});

if (!function_exists('thanhduc_muc_in_archive_description')) {
    function thanhduc_muc_in_archive_description() {
        $term = get_queried_object();

        if (!$term || empty($term->term_id) || empty($term->description)) {
            return;
        }

        $description = term_description($term->term_id, 'product_cat');
        if (!$description) {
            return;
        }

        echo '<section class="tdt-muc-in-seo" aria-label="Thông tin danh mục mực in">';
        echo wp_kses_post($description);
        echo '</section>';
    }
}

/**
 * Quick category navigation. Missing terms are skipped automatically so this
 * never outputs dead links when a category is renamed or removed.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    $items = [
        'muc-in-hp'      => 'Mực HP',
        'muc-in-canon'   => 'Mực Canon',
        'muc-in-brother' => 'Mực Brother',
        'muc-in-epson'   => 'Mực Epson',
        'muc-chinh-hang' => 'Mực chính hãng',
        'muc-in-re'      => 'Mực tương thích',
    ];

    $links = [];

    foreach ($items as $slug => $label) {
        $term = get_term_by('slug', $slug, 'product_cat');
        if (!$term || is_wp_error($term)) {
            continue;
        }

        $url = get_term_link($term);
        if (is_wp_error($url)) {
            continue;
        }

        $links[] = sprintf(
            '<a class="tdt-muc-in-chip" href="%s">%s</a>',
            esc_url($url),
            esc_html($label)
        );
    }

    if (!$links) {
        return;
    }

    echo '<nav class="tdt-muc-in-quick" aria-label="Chọn nhanh mực in theo hãng">';
    echo '<span class="tdt-muc-in-quick__label">Chọn nhanh:</span>';
    echo '<div class="tdt-muc-in-quick__links">' . implode('', $links) . '</div>';
    echo '</nav>';
}, 4);
