<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * One-time homepage Step 2B migration.
 * Changes only the first hero row on Page ID 4 and only when the exact audited
 * Step 2A content hash is still present.
 */
function thanhduc_tools_homepage_step2b_once() {
    if (get_option('tdt_homepage_step2b_done')) {
        return;
    }

    $page_id = 4;
    $page = get_post($page_id);
    if (!$page instanceof WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish') {
        return;
    }

    $raw = (string) $page->post_content;
    if (sha1($raw) !== '83b1946a6b324969714b6eaa28f60631607b2eb0') {
        return;
    }

    $old = <<<'UX'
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
UX;

    $new = <<<'UX'
[row_inner class="tdt-home-hero-row"]

[col_inner span="8" span__sm="12" class="tdt-home-hero-slider"]

[ux_slider timer="4000"]

[ux_image id="11316"]

[ux_image id="11318" link="https://thanhduc.vn/muc-hp/"]

[ux_image id="11319" link="https://thanhduc.vn/muc-in-epson/"]

[ux_image id="11320" link="https://thanhduc.vn/muc-in-brother/"]

[ux_image id="11324" link="https://thanhduc.vn/may-in-cu/"]

[ux_image id="11317" link="https://thanhduc.vn/may-in-canon/"]

[/ux_slider]

[/col_inner]

[col_inner span="4" span__sm="12" class="tdt-home-hero-actions"]

<div class="tdt-home-quick-grid">
<a class="tdt-home-quick-card" href="/muc-in/"><strong>TÌM MỰC IN</strong><span>Chọn đúng hộp mực theo model máy</span></a>
<a class="tdt-home-quick-card" href="/may-in/"><strong>MÁY IN</strong><span>Máy in văn phòng, laser, Wi‑Fi, 2 mặt</span></a>
<a class="tdt-home-quick-card" href="/may-in-cu/"><strong>MÁY IN CŨ</strong><span>Máy đã kiểm tra, bảo hành rõ ràng</span></a>
<a class="tdt-home-quick-card" href="tel:0888799559"><strong>HỖ TRỢ KỸ THUẬT</strong><span>Gọi 0888.799.559 khi cần hỗ trợ nhanh</span></a>
</div>

[/col_inner]

[/row_inner]
UX;

    if (strpos($raw, $old) === false) {
        return;
    }

    $new_content = str_replace($old, $new, $raw, $count);
    if ($count !== 1) {
        return;
    }

    $result = wp_update_post([
        'ID' => $page_id,
        'post_content' => $new_content,
    ], true);

    if (is_wp_error($result)) {
        return;
    }

    update_option('tdt_homepage_step2b_done', gmdate('c'), false);
    clean_post_cache($page_id);
}
add_action('init', 'thanhduc_tools_homepage_step2b_once', 99);

function thanhduc_tools_homepage_step2b_status() {
    $page = get_post(4);
    $raw = $page instanceof WP_Post ? (string) $page->post_content : '';

    return rest_ensure_response([
        'ok' => true,
        'done' => (bool) get_option('tdt_homepage_step2b_done'),
        'has_hero_row' => strpos($raw, 'tdt-home-hero-row') !== false,
        'has_quick_grid' => strpos($raw, 'tdt-home-quick-grid') !== false,
        'has_support_phone' => strpos($raw, '0888799559') !== false,
        'content_sha1' => sha1($raw),
    ]);
}

function thanhduc_tools_homepage_step2b_routes() {
    register_rest_route('thanhduc-tools/v1', '/homepage-step2b-status', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => 'thanhduc_tools_homepage_step2b_status',
    ]);
}
add_action('rest_api_init', 'thanhduc_tools_homepage_step2b_routes');
