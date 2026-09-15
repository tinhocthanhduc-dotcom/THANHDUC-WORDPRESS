<?php
/**
 * v1.8.4.0 - Utility Pages UI.
 * Scope: posts index, WooCommerce My Account and native 404 only.
 * Existing policy/category/static/commerce/product runtimes remain untouched.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1840_is_blog_index')) {
    function tdt_v1840_is_blog_index() {
        return !is_admin() && !is_feed() && is_home();
    }
}

if (!function_exists('tdt_v1840_is_account')) {
    function tdt_v1840_is_account() {
        return !is_admin()
            && !is_feed()
            && function_exists('is_account_page')
            && is_account_page();
    }
}

if (!function_exists('tdt_v1840_is_404')) {
    function tdt_v1840_is_404() {
        return !is_admin() && !is_feed() && is_404();
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_v1840_is_blog_index()) {
        // Reuse the locked blog-card language from v1.8.3.5.
        $classes[] = 'tdt-blog-category-v1835';
        $classes[] = 'tdt-blog-index-v1840';
    }
    if (tdt_v1840_is_account()) {
        $classes[] = 'tdt-account-v1840';
    }
    if (tdt_v1840_is_404()) {
        $classes[] = 'tdt-404-v1840';
    }
    return array_values(array_unique($classes));
}, 99);

add_action('wp_enqueue_scripts', function () {
    $is_blog = tdt_v1840_is_blog_index();
    $is_utility = $is_blog || tdt_v1840_is_account() || tdt_v1840_is_404();
    if (!$is_utility) {
        return;
    }

    // The posts index should look exactly like the category archive cards.
    if ($is_blog) {
        $blog_css_rel = 'assets/css/blog-category-v1835.css';
        $blog_js_rel  = 'assets/js/blog-category-v1835.js';
        $blog_css_path = THANHDUC_TOOLS_DIR . $blog_css_rel;
        $blog_js_path  = THANHDUC_TOOLS_DIR . $blog_js_rel;

        if (is_file($blog_css_path)) {
            wp_enqueue_style(
                'thanhduc-blog-category-v1835',
                THANHDUC_TOOLS_URL . $blog_css_rel,
                [],
                (string) filemtime($blog_css_path)
            );
        }
        if (is_file($blog_js_path)) {
            wp_enqueue_script(
                'thanhduc-blog-category-v1835',
                THANHDUC_TOOLS_URL . $blog_js_rel,
                [],
                (string) filemtime($blog_js_path),
                true
            );
        }
    }

    $rel  = 'assets/css/utility-pages-v1840.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-utility-pages-v1840',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 350);

/**
 * The Flatsome posts index has no semantic archive heading on this site.
 * Inject one as a direct child of .blog-wrapper so it inherits the locked
 * v1.8.3.5 archive header styling.
 */
add_action('template_redirect', function () {
    if (!tdt_v1840_is_blog_index()) {
        return;
    }

    $posts_page_id = (int) get_option('page_for_posts');
    $title = $posts_page_id ? get_the_title($posts_page_id) : '';
    if ($title === '') {
        $title = 'Tin tức';
    }

    ob_start(function ($html) use ($title) {
        if (!is_string($html) || $html === '' || stripos($html, 'tdt-blog-index-heading') !== false) {
            return $html;
        }

        $header = '<header class="archive-page-header tdt-blog-index-heading">'
            . '<div class="row"><div class="large-12 text-center col">'
            . '<h1 class="page-title is-large uppercase">' . esc_html($title) . '</h1>'
            . '</div></div></header>';

        $pattern = '~(<div\b[^>]*id=["\']content["\'][^>]*class=["\'][^"\']*\bblog-wrapper\b[^"\']*["\'][^>]*>)~i';
        return preg_replace($pattern, '$1' . $header, $html, 1) ?: $html;
    });
}, 905);

/**
 * My Account is a WooCommerce system page. Keep the native shortcode/forms and
 * add only a semantic page heading + visual shell.
 */
add_filter('the_content', function ($content) {
    if (!tdt_v1840_is_account() || !is_main_query() || !in_the_loop()) {
        return $content;
    }

    static $done = false;
    if ($done) {
        return $content;
    }
    $done = true;

    $subtitle = is_user_logged_in()
        ? 'Quản lý thông tin tài khoản và đơn hàng của bạn.'
        : 'Đăng nhập để xem và quản lý thông tin đơn hàng.';

    return '<section class="tdt-account-shell">'
        . '<header class="tdt-account-shell__header">'
        . '<span class="tdt-account-shell__eyebrow">THÀNH ĐỨC</span>'
        . '<h1>Tài khoản</h1>'
        . '<p>' . esc_html($subtitle) . '</p>'
        . '</header>'
        . '<div class="tdt-account-shell__body">' . $content . '</div>'
        . '</section>';
}, 90);

/**
 * Keep the native 404 status/template and add only useful escape routes under
 * the existing search form. No redirect is introduced.
 */
add_action('template_redirect', function () {
    if (!tdt_v1840_is_404()) {
        return;
    }

    ob_start(function ($html) {
        if (!is_string($html) || $html === '' || stripos($html, 'tdt-404-actions') !== false) {
            return $html;
        }

        $actions = '<nav class="tdt-404-actions" aria-label="Liên kết hữu ích">'
            . '<a href="' . esc_url(home_url('/san-pham/')) . '">Xem sản phẩm</a>'
            . '<a href="' . esc_url(home_url('/muc-in/')) . '">Tìm mực in</a>'
            . '<a href="' . esc_url(home_url('/dich-vu/')) . '">Dịch vụ máy in</a>'
            . '</nav>';

        $section_pattern = '~(<section\b[^>]*class=["\'][^"\']*\berror-404\b[^"\']*["\'][^>]*>.*?</section>)~is';
        return preg_replace_callback($section_pattern, static function ($matches) use ($actions) {
            $section = (string) ($matches[1] ?? '');
            return preg_replace('~</form>~i', '</form>' . $actions, $section, 1) ?: $section;
        }, $html, 1) ?: $html;
    });
}, 905);
