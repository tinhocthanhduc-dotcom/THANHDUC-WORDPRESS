<?php
/**
 * Sản phẩm mới tạo qua API (app quản lý tự đăng) chưa có luật đường dẫn ngắn (web bỏ /san-pham/), link /slug/ ra 404
 * cho tới khi bấm Lưu ở Cài đặt › Đường dẫn tĩnh (TD-0378, 03/12/2026). Sản phẩm lần đầu lên publish hoặc đổi slug thì
 * làm mới luật đường dẫn một lần ở cuối request, giống bấm Lưu (không ghi .htaccess).
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_permalink_needs_refresh')) {
    function tdt_permalink_needs_refresh($post_type, $new_status, $old_status, $slug_changed = false) {
        if ($post_type !== 'product' || $new_status !== 'publish') {
            return false;
        }
        return $old_status !== 'publish' || $slug_changed;
    }
}

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if (is_object($post) && tdt_permalink_needs_refresh($post->post_type ?? '', $new_status, $old_status)) {
        $GLOBALS['tdt_permalink_refresh'] = true;
    }
}, 10, 3);

add_action('post_updated', function ($post_id, $after, $before) {
    if (is_object($after) && is_object($before)
        && tdt_permalink_needs_refresh($after->post_type ?? '', $after->post_status ?? '', $before->post_status ?? '',
                                       ($after->post_name ?? '') !== ($before->post_name ?? ''))) {
        $GLOBALS['tdt_permalink_refresh'] = true;
    }
}, 10, 3);

add_action('shutdown', function () {
    if (!empty($GLOBALS['tdt_permalink_refresh']) && function_exists('flush_rewrite_rules')) {
        $GLOBALS['tdt_permalink_refresh'] = false;
        flush_rewrite_rules(false);
    }
}, 1);
