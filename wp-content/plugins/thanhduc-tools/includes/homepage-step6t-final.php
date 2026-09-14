<?php
/**
 * Step 6T: final production audit fixes.
 * Safe, additive fixes only: homepage SEO metadata/semantic headings and
 * a small CSS/JS layer for accessibility + mobile hero stability.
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
 * The UX Builder homepage starts its visible catalogue headings at H3.
 * Add a legitimate page-level semantic outline without changing the approved UI.
 */
add_action('wp_body_open', function () {
    if (!is_front_page()) {
        return;
    }

    echo '<h1 class="screen-reader-text tdt-homepage-h1">Mực in, máy in và dịch vụ máy in tại TP.HCM - Thành Đức</h1>';
    echo '<h2 class="screen-reader-text tdt-homepage-outline">Danh mục sản phẩm và dịch vụ Thành Đức</h2>';
}, 5);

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
