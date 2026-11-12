<?php
/**
 * App Dịch vụ SEO ghi mô tả Google và từ khóa chính vào Yoast qua REST API.
 *
 * Yoast giữ hai ô này trong post meta có dấu "_" (meta ẩn) nên REST API mặc định không cho đọc/ghi.
 * Mở riêng hai ô cho bài viết và trang, chỉ người có quyền sửa bài đó mới ghi được (app dùng mật khẩu ứng dụng).
 * Không đổi gì ở giao diện; Yoast vẫn tự in thẻ meta như bình thường.
 */
if (!defined('ABSPATH')) { exit; }

if (!function_exists('tdt_app_seo_meta_keys')) {
    function tdt_app_seo_meta_keys() {
        return ['_yoast_wpseo_metadesc' => 320, '_yoast_wpseo_focuskw' => 200];
    }
}

add_action('init', function () {
    foreach (['post', 'page'] as $type) {
        foreach (tdt_app_seo_meta_keys() as $key => $max) {
            register_post_meta($type, $key, [
                'type' => 'string',
                'single' => true,
                'show_in_rest' => true,
                'sanitize_callback' => function ($value) use ($max) {
                    return mb_substr(sanitize_text_field((string) $value), 0, $max);
                },
                'auth_callback' => function ($allowed, $meta_key, $post_id) {
                    return current_user_can('edit_post', (int) $post_id);
                },
            ]);
        }
    }
});
