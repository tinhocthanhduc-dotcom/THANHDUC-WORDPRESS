<?php
/**
 * v1.4.1 - Product category UX for /muc-in/.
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
        $classes[] = 'tdt-muc-in-v141';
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
            'thanhduc-archive-muc-in-v141',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-archive-muc-in-v141',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 220);

/**
 * Keep the catalogue high on the page. The taxonomy copy remains available
 * below the product loop, but the shopping UI is not pushed below the fold.
 */
add_action('wp', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);
    add_action('woocommerce_after_shop_loop', 'thanhduc_muc_in_archive_description', 35);

    /* Build one predictable catalogue toolbar for this category only. */
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
}, 20);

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
 * Visual heading approved for the Mực in archive. We use a div rather than a
 * second H1 because legacy category content already contains heading markup.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    echo '<section class="tdt-muc-in-intro" aria-label="Danh mục mực in">';
    echo '<div class="tdt-muc-in-intro__main">';
    echo '<div class="tdt-muc-in-intro__title" role="heading" aria-level="1">Mực in</div>';
    echo '<span class="tdt-muc-in-intro__underline" aria-hidden="true"></span>';
    echo '</div>';
    echo '<div class="tdt-muc-in-intro__note">';
    echo '<span class="tdt-muc-in-intro__icon" aria-hidden="true">▣</span>';
    echo '<span>Mực in chính hãng - Chất lượng cao<br>In sắc nét - Tiết kiệm chi phí</span>';
    echo '</div>';
    echo '</section>';
}, 1);

if (!function_exists('thanhduc_muc_in_find_term')) {
    function thanhduc_muc_in_find_term($slugs, $names = []) {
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

/**
 * The approved design keeps a single quick-pick row. Multiple possible slugs
 * are supported because several legacy product categories predate the current
 * naming convention.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    $items = [
        [
            'label' => 'Mực Brother',
            'slugs' => ['muc-in-brother', 'muc-brother'],
            'names' => ['Mực in brother', 'Mực Brother'],
        ],
        [
            'label' => 'Mực Epson',
            'slugs' => ['muc-in-epson', 'muc-epson'],
            'names' => ['Mực in epson', 'Mực Epson'],
        ],
        [
            'label' => 'Mực Canon',
            'slugs' => ['muc-in-canon', 'muc-canon'],
            'names' => ['Mực in canon', 'Mực Canon'],
        ],
        [
            'label' => 'Mực HP',
            'slugs' => ['muc-in-hp', 'muc-hp'],
            'names' => ['Mực hp', 'Mực HP'],
        ],
        [
            'label' => 'Mực chính hãng',
            'slugs' => ['muc-chinh-hang', 'muc-in-chinh-hang'],
            'names' => ['Mực chính hãng'],
        ],
    ];

    $links = [];

    foreach ($items as $item) {
        $term = thanhduc_muc_in_find_term($item['slugs'], $item['names']);
        if (!$term) {
            continue;
        }

        $url = get_term_link($term);
        if (is_wp_error($url)) {
            continue;
        }

        $links[] = sprintf(
            '<a class="tdt-muc-in-chip" href="%s"><span class="tdt-muc-in-chip__dot" aria-hidden="true"></span>%s</a>',
            esc_url($url),
            esc_html($item['label'])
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

/**
 * Controlled result count + ordering row. WooCommerce's default functions are
 * reused, only their position and presentation are changed.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    echo '<div class="tdt-muc-in-toolbar">';
    echo '<div class="tdt-muc-in-toolbar__count">';
    if (function_exists('woocommerce_result_count')) {
        woocommerce_result_count();
    }
    echo '</div>';
    echo '<div class="tdt-muc-in-toolbar__sort">';
    if (function_exists('woocommerce_catalog_ordering')) {
        woocommerce_catalog_ordering();
    }
    echo '</div>';
    echo '</div>';
}, 8);
