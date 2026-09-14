<?php
/**
 * v1.4.4 - Product category UX for /muc-in/.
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
 * The Mực in archive is catalogue-first only.
 * Remove the taxonomy description entirely so the long article does not appear
 * either above or below the product grid.
 */
add_action('wp', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);

    /* Build one predictable catalogue toolbar for this category only. */
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
}, 20);

/**
 * Rich catalogue heading. The structure intentionally mirrors the visual rhythm
 * already used by homepage Step 6G without reusing homepage-only selectors.
 */
add_action('woocommerce_before_shop_loop', function () {
    if (!thanhduc_is_muc_in_archive()) {
        return;
    }

    echo '<section class="tdt-muc-in-intro tdt-muc-in-intro--rich" aria-label="Danh mục mực in">';
    echo '<span class="tdt-muc-in-intro__hero-icon" aria-hidden="true">';
    echo '<svg viewBox="0 0 24 24"><path d="M12 2s6 6.2 6 11a6 6 0 1 1-12 0c0-4.8 6-11 6-11Z"></path><path d="M9 14.5c.7 1.2 1.8 1.8 3.3 1.8"></path></svg>';
    echo '</span>';
    echo '<div class="tdt-muc-in-intro__main">';
    echo '<span class="tdt-muc-in-intro__eyebrow">Danh mục sản phẩm</span>';
    echo '<div class="tdt-muc-in-intro__title" role="heading" aria-level="1">Mực in</div>';
    echo '<span class="tdt-muc-in-intro__underline" aria-hidden="true"></span>';
    echo '<div class="tdt-muc-in-intro__desc">Mực chính hãng &amp; tương thích · Chọn nhanh theo hãng và mã mực</div>';
    echo '</div>';
    echo '<div class="tdt-muc-in-intro__note">';
    echo '<span class="tdt-muc-in-intro__icon" aria-hidden="true">▣</span>';
    echo '<span class="tdt-muc-in-intro__note-text"><strong>Chọn đúng mã mực</strong><small>Hỗ trợ kiểm tra theo model máy</small></span>';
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
