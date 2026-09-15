<?php
/**
 * v1.8.3.8 - Product Search Results UI.
 * Visual/semantic layer only. Search ranking and query logic remain owned by v1.8.1/v1.8.2.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_is_product_search_v1838')) {
    function tdt_is_product_search_v1838() {
        if (is_admin() || is_feed() || !is_search()) {
            return false;
        }

        $post_type = get_query_var('post_type');
        if (is_array($post_type)) {
            return in_array('product', $post_type, true);
        }

        return $post_type === 'product' || (isset($_GET['post_type']) && sanitize_key(wp_unslash($_GET['post_type'])) === 'product');
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_is_product_search_v1838()) {
        $classes[] = 'tdt-product-search-v1838';
    }
    return array_values(array_unique($classes));
}, 98);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_is_product_search_v1838()) {
        return;
    }

    $rel  = 'assets/css/search-results-v1838.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-search-results-v1838',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 350);

if (!function_exists('tdt_v1838_search_intro_html')) {
    function tdt_v1838_search_intro_html($query) {
        $title = sprintf('Kết quả tìm kiếm: “%s”', $query);

        return '<section class="tdt-category-intro tdt-search-results-intro" aria-label="Kết quả tìm kiếm sản phẩm">'
            . '<span class="tdt-category-intro__hero-icon" aria-hidden="true">'
            . '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>'
            . '</span>'
            . '<div class="tdt-category-intro__main">'
            . '<span class="tdt-category-intro__eyebrow">Tìm kiếm sản phẩm</span>'
            . '<h1 class="tdt-category-intro__title">' . esc_html($title) . '</h1>'
            . '<div class="tdt-category-intro__desc">Ưu tiên model máy, mã mực, SKU và máy tương thích.</div>'
            . '</div>'
            . '<div class="tdt-category-intro__note">'
            . '<span class="tdt-category-intro__note-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"></path><path d="M21 12a9 9 0 1 1-5.3-8.2"></path></svg></span>'
            . '<span class="tdt-category-intro__note-text"><strong>Tìm đúng mã nhanh hơn</strong><small>Có thể nhập ngắn theo model hoặc mã mực</small></span>'
            . '</div>'
            . '</section>';
    }
}

add_action('template_redirect', function () {
    if (!tdt_is_product_search_v1838()) {
        return;
    }

    $query = trim((string) get_search_query(false));
    if ($query === '') {
        $query = 'sản phẩm';
    }

    ob_start(function ($html) use ($query) {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        // Remove the legacy hidden search H1 emitted by the child theme.
        $html = preg_replace(
            '/<h1\b[^>]*style=["\'][^"\']*(?:font-size\s*:\s*12px|color\s*:\s*#fff0)[^"\']*["\'][^>]*>.*?<\/h1>/is',
            '',
            $html
        ) ?: $html;

        // Remove the legacy horizontal category list; the approved quick-nav stays in place.
        $html = preg_replace('/<ul\b[^>]*class=["\'][^"\']*\bcustom-horizontal-cats\b[^"\']*["\'][^>]*>.*?<\/ul>/is', '', $html) ?: $html;

        $intro = tdt_v1838_search_intro_html($query);

        // Search results currently inherit the Shop intro. Replace that whole hero once.
        if (preg_match('/<section\b[^>]*class=["\'][^"\']*\btdt-shop-intro\b[^"\']*["\'][^>]*>.*?<\/section>/is', $html)) {
            $html = preg_replace(
                '/<section\b[^>]*class=["\'][^"\']*\btdt-shop-intro\b[^"\']*["\'][^>]*>.*?<\/section>/is',
                $intro,
                $html,
                1
            ) ?: $html;
        } else {
            // No-result searches do not fire the normal before-shop-loop intro.
            $html = preg_replace(
                '/(<div\b[^>]*class=["\'][^"\']*\bshop-container\b[^"\']*["\'][^>]*>)/i',
                '$1' . $intro,
                $html,
                1
            ) ?: $html;
        }

        return $html;
    });
}, 980);
