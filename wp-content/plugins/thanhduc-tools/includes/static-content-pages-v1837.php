<?php
/**
 * v1.8.3.7 - Static Content Page UI.
 * Scope is intentionally limited to legacy WordPress content pages.
 * Commerce/system pages keep their existing dedicated runtimes.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_is_static_content_page_v1837')) {
    function tdt_is_static_content_page_v1837() {
        if (is_admin() || is_feed()) {
            return false;
        }

        return is_page([
            'bang-gia',
            'thanh-toan-van-chuyen',
            'chinh-sach-quy-dinh',
            'wpms-html-sitemap',
        ]);
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_is_static_content_page_v1837()) {
        $classes[] = 'tdt-static-content-v1837';
    }
    return array_values(array_unique($classes));
}, 97);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_is_static_content_page_v1837()) {
        return;
    }

    $rel  = 'assets/css/static-content-pages-v1837.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-static-content-v1837',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 345);

add_filter('the_content', function ($content) {
    if (!tdt_is_static_content_page_v1837() || !is_main_query() || !in_the_loop()) {
        return $content;
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return $content;
    }

    static $rendered = [];
    if (isset($rendered[$post_id])) {
        return $content;
    }
    $rendered[$post_id] = true;

    $title = get_the_title($post_id);

    return '<div class="tdt-static-content">'
        . '<header class="tdt-static-content__header">'
        . '<span class="tdt-static-content__eyebrow">THÀNH ĐỨC</span>'
        . '<h1 class="tdt-static-content__title">' . esc_html($title) . '</h1>'
        . '</header>'
        . '<div class="tdt-static-content__body">' . $content . '</div>'
        . '</div>';
}, 70);
