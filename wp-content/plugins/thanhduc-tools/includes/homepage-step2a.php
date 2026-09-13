<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * One-time Step 2A homepage migration.
 * Runs only once, only for Page ID 4, and only if the page still matches the audited state.
 */
function thanhduc_tools_homepage_step2a_once() {
    if (get_option('tdt_homepage_step2a_done')) {
        return;
    }

    $page_id = 4;
    $page = get_post($page_id);
    if (!$page instanceof WP_Post || $page->post_type !== 'page') {
        return;
    }

    $template = (string) get_post_meta($page_id, '_wp_page_template', true);
    if (
        $page->post_status !== 'publish' ||
        $template !== 'page-blank.php' ||
        $page->post_modified_gmt !== '2026-08-08 03:47:57'
    ) {
        return;
    }

    $new_content = <<<'UX'
[row]

[col span="12" span__sm="12"]

[row_inner]

[col_inner span__sm="12" divider="0" align="center"]

[ux_slider timer="4000"]

[ux_image id="11316"]

[ux_image id="11318" link="https://thanhduc.vn/muc-hp/"]

[ux_image id="11319" link="https://thanhduc.vn/muc-in-epson/"]

[ux_image id="11320" link="https://thanhduc.vn/muc-in-brother/"]

[ux_image id="11324" link="https://thanhduc.vn/may-in-cu/"]

[ux_image id="11317" link="https://thanhduc.vn/may-in-canon/"]

[/ux_slider]

[/col_inner]

[/row_inner]

[row_inner]

[col_inner span__sm="12"]

[title text="MỰC IN CHÍNH HÃNG" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/muc-chinh-hang/"]

[ux_products type="row" cat="283"]

[title text="MỰC IN TƯƠNG THÍCH GIÁ RẺ" color="rgb(255, 0, 0)" icon="icon-menu" link_text="XEM THÊM" link="https://thanhduc.vn/muc-gia-re/"]

[ux_products type="row" cat="789"]

[title text="MỰC IN TƯƠNG THÍCH" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/muc-in/"]

[ux_products type="row" col_spacing="xsmall" show_quick_view="0" equalize_box="true" cat="806" orderby="title"]

[title text="Máy in" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/may-in/"]

[row_inner_1 label="Máy in" style="small" class="catelogy"]

[col_inner_1 span__sm="12"]

[ux_products style="normal" type="row" col_spacing="xsmall" depth="1" depth_hover="1" show_quick_view="0" equalize_box="true" cat="250" image_height="75%"]

[/col_inner_1]

[/row_inner_1]

[row_inner_1 label="Máy in cũ" style="small" class="catelogy"]

[col_inner_1 span__sm="12"]

[title text="MÁY IN CŨ" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/may-in-cu/"]

[ux_products style="normal" type="row" col_spacing="xsmall" depth="1" depth_hover="1" show_quick_view="0" equalize_box="true" cat="260" image_height="75%"]

[/col_inner_1]

[col_inner_1 span__sm="12"]

[title text="VẬT TƯ PHOTOCOPY" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/vat-tu-photocopy/"]

[ux_products style="normal" type="row" col_spacing="xsmall" depth="1" depth_hover="1" show_cat="0" equalize_box="true" cat="760" image_height="100%"]

[title text="THIẾT BỊ TIN HỌC" color="rgb(247, 0, 0)" icon="icon-menu" link_text="xem thêm" link="https://thanhduc.vn/thiet-bi-tin-hoc/"]

[ux_products style="normal" type="row" col_spacing="xsmall" depth="1" depth_hover="1" show_cat="0" equalize_box="true" cat="454" image_height="100%"]

[title text="MÁY SCAN" color="rgb(247, 0, 0)" link_text="Xem thêm" link="https://thanhduc.vn/may-scan/"]

[ux_products type="row" cat="831" products="4"]

[title text="TIN TỨC - SỰ KIỆN" color="rgb(247, 0, 0)" icon="icon-menu" link_text="Xem thêm" link="https://thanhduc.vn/goc-ky-thuat/"]

[blog_posts style="normal" type="row" col_spacing="small" columns="3" cat="26" orderby="ID" title_size="large" show_date="text" excerpt_length="13" image_height="56.25%" image_size="medium"]

[/col_inner_1]

[/row_inner_1]

[/col_inner]

[/row_inner]

[/col]

[/row]
UX;

    $result = wp_update_post([
        'ID' => $page_id,
        'post_content' => $new_content,
    ], true);

    if (is_wp_error($result)) {
        return;
    }

    update_option('tdt_homepage_step2a_done', gmdate('c'), false);
    clean_post_cache($page_id);
}
add_action('init', 'thanhduc_tools_homepage_step2a_once', 99);

function thanhduc_tools_homepage_step2a_status() {
    $page = get_post(4);
    $raw = $page instanceof WP_Post ? (string) $page->post_content : '';

    return rest_ensure_response([
        'ok' => true,
        'done' => (bool) get_option('tdt_homepage_step2a_done'),
        'modified_gmt' => $page instanceof WP_Post ? (string) $page->post_modified_gmt : null,
        'full_width' => strpos($raw, '[col span="12" span__sm="12"]') !== false,
        'has_home_sidebar' => strpos($raw, '[ux_sidebar]') !== false,
        'has_security_banner_10106' => strpos($raw, 'id="10106"') !== false,
        'has_security_banner_10107' => strpos($raw, 'id="10107"') !== false,
        'news_columns_3' => strpos($raw, 'columns="3" cat="26"') !== false,
        'content_sha1' => sha1($raw),
    ]);
}

function thanhduc_tools_homepage_step2a_routes() {
    register_rest_route('thanhduc-tools/v1', '/homepage-step2a-status', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => 'thanhduc_tools_homepage_step2a_status',
    ]);
}
add_action('rest_api_init', 'thanhduc_tools_homepage_step2a_routes');
