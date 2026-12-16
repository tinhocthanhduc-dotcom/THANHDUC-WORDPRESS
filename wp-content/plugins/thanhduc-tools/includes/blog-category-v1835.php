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
        $html = preg_replace($pattern, '<h1$1>$2</h1>', $html, 1) ?: $html;
        if (!is_category('chinh-sach-ban-hang') || is_paged()) {
            return $html;
        }

        $policies = [
            '/chinh-sach-giao-nhan-va-lap-dat/' => ['Giao nhận và lắp đặt', 'Cách nhận hàng, kiểm hàng và xác nhận dịch vụ lắp đặt.'],
            '/thanh-toan-van-chuyen/' => ['Thanh toán và vận chuyển', 'Hình thức thanh toán, chuyển khoản và phí giao hàng.'],
            '/chinh-sach-bao-hanh-may-in-muc-in/' => ['Bảo hành máy in và mực in', 'Tra cứu theo hãng, model và điều kiện hỗ trợ của Thành Đức.'],
            '/chinh-sach-doi-va-tra-hang/' => ['Đổi và trả hàng', 'Xem điều kiện và cách gửi yêu cầu đổi trả.'],
            '/chinh-sach-bao-mat-thong-tin/' => ['Bảo mật thông tin', 'Cách Thành Đức xử lý dữ liệu khách hàng.'],
        ];
        $overview = '<nav class="td-sales-policy-overview" aria-label="Tra cứu chính sách bán hàng"><p>Tra cứu điều kiện mua hàng, giao nhận và hỗ trợ sau bán tại Thành Đức.</p><ul>';
        foreach ($policies as $url => [$label, $description]) {
            $overview .= '<li><a href="' . esc_url(home_url($url)) . '"><strong>' . esc_html($label) . '</strong><span>' . esc_html($description) . '</span></a></li>';
        }
        $overview .= '</ul><p><a href="tel:0888304668">Tư vấn mua hàng 0888 304 668</a></p></nav>';

        return preg_replace_callback(
            '/<h1\b[^>]*class=["\'][^"\']*\bpage-title\b[^"\']*["\'][^>]*>.*?<\/h1>/is',
            static function ($match) use ($overview) {
                return $match[0] . $overview;
            },
            $html,
            1
        ) ?: $html;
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
            substr(hash_file('sha256', $css_path) ?: (string) filemtime($css_path), 0, 12)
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
