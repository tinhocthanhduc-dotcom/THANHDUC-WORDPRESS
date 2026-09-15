<?php
/**
 * v1.7.4.8 - Targeted final-HTML integrity repair.
 *
 * The active theme stack rewrites selected H1 closing tags to </p> late in the
 * response pipeline. Repair only known Thành Đức/WooCommerce title classes at
 * the final HTML boundary; do not touch arbitrary page content.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1748_repair_heading_markup')) {
    function tdt_v1748_repair_heading_markup($html) {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        // v1.8.3.5: Flatsome prints category archives as a legacy <p> with the
        // "Lưu trữ danh mục:" prefix. Normalize only that exact archive title
        // at the outermost HTML boundary so later theme buffers cannot undo it.
        if (function_exists('is_category') && is_category()) {
            $category_title = single_cat_title('', false);

            if ($category_title !== '') {
                $archive_pattern = '~<p(?P<attrs>[^>]*class=["\'][^"\']*\bpage-title\b[^"\']*["\'][^>]*)>.*?</p>~is';
                $html = preg_replace_callback(
                    $archive_pattern,
                    static function ($matches) use ($category_title) {
                        return '<h1' . $matches['attrs'] . '>' . esc_html($category_title) . '</h1>';
                    },
                    $html,
                    1
                ) ?: $html;
            }
        }

        if (stripos($html, '<h1') === false) {
            return $html;
        }

        $pattern = '~(<h1\b(?=[^>]*class=["\'][^"\']*(?:product-title|tdt-category-intro__title)[^"\']*["\'])[^>]*>)(.*?)(</p>)~is';
        return preg_replace($pattern, '$1$2</h1>', $html);
    }
}

add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    ob_start('tdt_v1748_repair_heading_markup');
}, PHP_INT_MIN);
