<?php
/**
 * App Dịch vụ SEO thay mô tả danh mục sản phẩm qua REST (bài cập nhật trỏ vào danh mục, vd /may-in-cu/).
 *
 * WordPress luôn lọc mô tả danh mục bằng bộ lọc chặt (wp_filter_kses): mất tiêu đề phụ, danh sách, ảnh, nên bài trên
 * web khác bản xem trước. Chỉ trong đúng request REST sửa danh mục sản phẩm (POST/PUT/PATCH /wp/v2/product_cat/<id>)
 * của người có quyền quản lý danh mục, đổi sang bộ lọc của bài viết (wp_filter_post_kses: giữ h2/h3, ul/li, img,
 * figure, a, strong...). Xong request thì trả lại bộ lọc chặt như cũ. Không mở thêm đường ghi nào.
 */
if (!defined('ABSPATH')) { exit; }

if (!function_exists('tdt_app_term_rich_request')) {
    function tdt_app_term_rich_request($request) {
        if (!is_object($request) || !method_exists($request, 'get_route')) {
            return false;
        }
        $method = strtoupper((string) $request->get_method());
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            return false;
        }
        if (!preg_match('#^/wp/v2/product_cat/\d+$#', (string) $request->get_route())) {
            return false;
        }
        return current_user_can('manage_product_terms') || current_user_can('manage_categories');
    }
}

add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    if ($result === null && tdt_app_term_rich_request($request)) {
        $priority = has_filter('pre_term_description', 'wp_filter_kses');
        if ($priority !== false) {
            remove_filter('pre_term_description', 'wp_filter_kses', $priority);
            add_filter('pre_term_description', 'wp_filter_post_kses', $priority);
            $GLOBALS['tdt_app_term_rich_priority'] = $priority;
        }
    }
    return $result;
}, 10, 3);

add_filter('rest_post_dispatch', function ($response) {
    if (isset($GLOBALS['tdt_app_term_rich_priority'])) {
        $priority = $GLOBALS['tdt_app_term_rich_priority'];
        unset($GLOBALS['tdt_app_term_rich_priority']);
        remove_filter('pre_term_description', 'wp_filter_post_kses', $priority);
        add_filter('pre_term_description', 'wp_filter_kses', $priority);
    }
    return $response;
}, 10, 1);
