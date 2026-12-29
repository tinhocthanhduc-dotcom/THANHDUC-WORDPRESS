<?php
/**
 * Shared presentation for the six published legal policies.
 * Display-only: the original post content (including heading, links and wording)
 * is retained. Checkout terms content and other WordPress pages are not wrapped.
 */
if (!defined('ABSPATH')) {
    exit;
}

function tdt_legal_layout_slug() {
    if (is_admin() || !is_page(array_keys(tdt_legal_2027_links())) || is_feed()) {
        return '';
    }
    $page = get_queried_object();
    $slug = $page->post_name ?? '';
    return array_key_exists($slug, tdt_legal_2027_links()) ? $slug : '';
}

function tdt_legal_layout_markup($content, $slug) {
    $links = tdt_legal_2027_links();
    if (!isset($links[$slug]) || strpos($content, 'tdt-legal-document') !== false) {
        return $content;
    }
    $html = '<div class="tdt-legal-layout">';
    $html .= '<nav class="tdt-legal-breadcrumb" aria-label="Đường dẫn"><a href="' .
        esc_url(home_url('/')) . '">Trang chủ</a><span aria-hidden="true">/</span><a href="' .
        esc_url(home_url('/chinh-sach-ban-hang/')) . '">Chính sách bán hàng</a><span aria-hidden="true">/</span><span aria-current="page">' .
        esc_html($links[$slug]) . '</span></nav>';
    $html .= '<div class="tdt-legal-grid">';
    $html .= '<article class="tdt-legal-document"><div class="tdt-legal-kicker">CHÍNH SÁCH THÀNH ĐỨC <span>2027</span></div>' .
        $content . '</article>';
    $html .= '<aside class="tdt-legal-sidebar"><nav class="tdt-legal-nav" aria-label="Các chính sách công khai"><div class="tdt-legal-nav-title">Chính sách bán hàng</div><ul>';
    $n = 0;
    foreach ($links as $path => $label) {
        $current = $path === $slug ? ' class="is-current" aria-current="page"' : '';
        $html .= '<li><a' . $current . ' href="' . esc_url(home_url('/' . $path . '/')) . '"><span class="tdt-legal-nav-number" aria-hidden="true">' .
            esc_html(sprintf('%02d', ++$n)) . '</span><span>' . esc_html($label) . '</span><span class="tdt-legal-nav-arrow" aria-hidden="true">›</span></a></li>';
    }
    $html .= '</ul></nav><div class="tdt-legal-help"><strong>Cần hỗ trợ?</strong><p>Liên hệ Thành Đức để được giải đáp về chính sách mua hàng.</p>' .
        '<a href="tel:0888304668">Hotline 0888 304 668</a><a class="tdt-legal-help-email" href="mailto:tinhocthanhduc@gmail.com">tinhocthanhduc@gmail.com</a></div></aside>';
    return $html . '</div></div>';
}

add_filter('body_class', function ($classes) {
    if (tdt_legal_layout_slug()) {
        $classes[] = 'tdt-legal-policy-page';
    }
    return $classes;
}, 120);

add_filter('the_content', function ($content) {
    $slug = tdt_legal_layout_slug();
    if (!$slug || !in_the_loop() || !is_main_query() || get_the_ID() !== get_queried_object_id()) {
        return $content;
    }
    return tdt_legal_layout_markup($content, $slug);
}, 130);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_legal_layout_slug()) {
        return;
    }
    $rel = 'assets/css/legal-policy-layout-2027.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style('tdt-legal-policy-layout-2027', THANHDUC_TOOLS_URL . $rel, [], substr(hash_file('sha256', $path), 0, 12));
    }
}, 990);
