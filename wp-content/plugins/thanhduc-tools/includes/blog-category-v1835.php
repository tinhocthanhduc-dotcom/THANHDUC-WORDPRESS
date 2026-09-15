<?php
/**
 * v1.8.3.5 - Blog category archive UI.
 * Scope: WordPress post category archives only.
 * Keeps the native query, URLs and post content unchanged.
 */
if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_is_blog_category_v1835() {
    return !is_admin() && is_category();
}

add_filter('body_class', function ($classes) {
    if (thanhduc_is_blog_category_v1835()) {
        $classes[] = 'tdt-blog-category-v1835';
    }
    return $classes;
}, 95);

// Remove the legacy "Lưu trữ danh mục:" prefix without changing the category itself.
add_filter('get_the_archive_title', function ($title) {
    if (thanhduc_is_blog_category_v1835()) {
        $clean = single_cat_title('', false);
        if ($clean !== '') {
            return $clean;
        }
    }
    return $title;
}, 50);

// Flatsome renders the archive title as a <p>. Repair only that exact category-archive node to a semantic H1.
add_action('template_redirect', function () {
    if (!thanhduc_is_blog_category_v1835()) {
        return;
    }

    ob_start(function ($html) {
        $pattern = '/<p([^>]*class=["\'][^"\']*\bpage-title\b[^"\']*["\'][^>]*)>(.*?)<\/p>/is';
        return preg_replace($pattern, '<h1$1>$2</h1>', $html, 1) ?: $html;
    });
}, 900);

add_action('wp_enqueue_scripts', function () {
    if (!thanhduc_is_blog_category_v1835()) {
        return;
    }

    $css_rel  = 'assets/css/blog-category-v1835.css';
    $js_rel   = 'assets/js/blog-category-v1835.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-blog-category-v1835',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-blog-category-v1835',
            THANHDUC_TOOLS_URL . $js_rel,
            [],
            (string) filemtime($js_path),
            true
        );
    }
}, 330);
