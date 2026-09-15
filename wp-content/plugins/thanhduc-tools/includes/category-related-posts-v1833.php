<?php
/**
 * v1.8.3.3 - Product catalog related-posts UI polish.
 *
 * The legacy related-article block is rendered by Flatsome/shortcode content.
 * We keep its data/query intact and only decorate the existing frontend DOM.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1833_is_related_posts_context')) {
    function tdt_v1833_is_related_posts_context() {
        if (function_exists('is_product_category') && is_product_category()) {
            return true;
        }

        if (!is_search()) {
            return false;
        }

        $post_type = get_query_var('post_type');
        if (is_array($post_type)) {
            return in_array('product', $post_type, true);
        }

        if ((string) $post_type === 'product') {
            return true;
        }

        if (isset($_GET['post_type'])) {
            return sanitize_key(wp_unslash($_GET['post_type'])) === 'product';
        }

        return false;
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_v1833_is_related_posts_context()) {
        $classes[] = 'tdt-category-related-posts-v1833';
    }

    return $classes;
}, 92);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v1833_is_related_posts_context()) {
        return;
    }

    $css_rel  = 'assets/css/category-related-posts-v1833.css';
    $js_rel   = 'assets/js/category-related-posts-v1833.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-category-related-posts-v1833',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-category-related-posts-v1833',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 320);
