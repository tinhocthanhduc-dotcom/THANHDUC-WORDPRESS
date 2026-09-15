<?php
/**
 * Step 6T: final production audit fixes.
 * Safe, additive fixes only: homepage SEO metadata plus a small CSS/JS layer
 * for accessibility + mobile hero stability.
 */

if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_step6t_home_title() {
    return 'Mực in, Máy in & Dịch vụ máy in TP.HCM | Thành Đức';
}

function thanhduc_step6t_home_description() {
    return 'Thành Đức cung cấp mực in, máy in mới/cũ, máy scan và dịch vụ nạp mực, sửa máy in tại TP.HCM. Tư vấn đúng model, bảo hành rõ ràng.';
}

add_filter('pre_get_document_title', function ($title) {
    return is_front_page() ? thanhduc_step6t_home_title() : $title;
}, 90);

/* Yoast SEO compatibility when Yoast owns the document head. */
add_filter('wpseo_title', function ($title) {
    return is_front_page() ? thanhduc_step6t_home_title() : $title;
}, 90);

add_filter('wpseo_metadesc', function ($description) {
    return is_front_page() ? thanhduc_step6t_home_description() : $description;
}, 90);

/* Fallback for installs where no SEO plugin prints the homepage description. */
add_action('wp_head', function () {
    if (!is_front_page()) {
        return;
    }

    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')) {
        return;
    }

    printf(
        '<meta name="description" content="%s">' . "\n",
        esc_attr(thanhduc_step6t_home_description())
    );
}, 2);

/*
 * The homepage content already contains its canonical page-level H1. Earlier
 * releases injected an additional screen-reader H1/H2 outline via wp_body_open,
 * which created duplicate H1 markup. Keep semantic ownership in the page content.
 */

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6t-final.css';
    $js_rel  = 'assets/js/homepage-step6t-final.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6t-final',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6r-conversion'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6t-final',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-homepage-step6r-conversion'],
            (string) filemtime($js_path),
            true
        );
    }
}, 265);
