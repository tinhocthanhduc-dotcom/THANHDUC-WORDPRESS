<?php
/**
 * Header and mobile navigation UI for thanhduc.vn.
 *
 * Step 1 focuses on visual hierarchy and mobile conversion without replacing
 * Flatsome templates or modifying WordPress menu data.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/header-ui.css';
    $step2c_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-step2c.css';
    $step2d_unmask_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-step2d-unmask.css';
    $step3_css_path = THANHDUC_TOOLS_DIR . 'assets/css/header-search-logo.css';
    $step3_js_path = THANHDUC_TOOLS_DIR . 'assets/js/header-search.js';
    $step4a_css_path = THANHDUC_TOOLS_DIR . 'assets/css/header-step4a.css';
    $step4a_js_path = THANHDUC_TOOLS_DIR . 'assets/js/header-step4a.js';
    $step4b_css_path = THANHDUC_TOOLS_DIR . 'assets/css/homepage-step4b.css';
    $step4b_js_path = THANHDUC_TOOLS_DIR . 'assets/js/homepage-step4b.js';

    wp_enqueue_style(
        'thanhduc-header-ui',
        THANHDUC_TOOLS_URL . 'assets/css/header-ui.css',
        [],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );

    /*
     * Step 2C originally mixed global header cleanup with homepage-only hero CSS.
     * Keep the tiny global cleanup inline with the base header stylesheet so the
     * much larger Step 2C/2D files can be restricted to the homepage.
     */
    wp_add_inline_style(
        'thanhduc-header-ui',
        '#masthead .top-divider,.header-main .top-divider,.header-main>.container>.top-divider{display:none!important;height:0!important;margin:0!important;padding:0!important;border:0!important;box-shadow:none!important}.header-main,.header-main .header-inner,.header-main .container,.header-bottom,.header-bottom .header-inner,.header-bottom .container,.header-bottom .flex-row,#wide-nav,#header .header-wrapper{border-top:0!important;border-bottom:0!important}.header-main,.header-main .header-inner,.header-bottom,#wide-nav{box-shadow:none!important}'
    );

    if (is_front_page() && file_exists($step2c_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step2c',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-step2c.css',
            ['thanhduc-header-ui'],
            (string) filemtime($step2c_path)
        );
    }

    if (is_front_page() && file_exists($step2d_unmask_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step2d-unmask',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-step2d-unmask.css',
            ['thanhduc-homepage-step2c'],
            (string) filemtime($step2d_unmask_path)
        );
    }

    if (file_exists($step3_css_path)) {
        wp_enqueue_style(
            'thanhduc-header-search-logo',
            THANHDUC_TOOLS_URL . 'assets/css/header-search-logo.css',
            ['thanhduc-header-ui'],
            (string) filemtime($step3_css_path)
        );
    }

    // Independent mobile-only search fallback; leaves desktop header and menu untouched.
    $mobile_search_css = THANHDUC_TOOLS_DIR . 'assets/css/mobile-search-fix.css';
    $mobile_search_js = THANHDUC_TOOLS_DIR . 'assets/js/mobile-search-fix.js';
    if (is_file($mobile_search_css)) {
        wp_enqueue_style(
            'tdt-mobile-search-fix',
            THANHDUC_TOOLS_URL . 'assets/css/mobile-search-fix.css',
            [],
            (string) filemtime($mobile_search_css)
        );
    }
    if (is_file($mobile_search_js)) {
        wp_enqueue_script(
            'tdt-mobile-search-fix',
            THANHDUC_TOOLS_URL . 'assets/js/mobile-search-fix.js',
            [],
            (string) filemtime($mobile_search_js),
            true
        );
    }

    if (file_exists($step3_js_path)) {
        wp_enqueue_script(
            'thanhduc-header-search',
            THANHDUC_TOOLS_URL . 'assets/js/header-search.js',
            [],
            (string) filemtime($step3_js_path),
            true
        );
    }

    if (file_exists($step4a_css_path)) {
        wp_enqueue_style(
            'thanhduc-header-step4a',
            THANHDUC_TOOLS_URL . 'assets/css/header-step4a.css',
            ['thanhduc-header-search-logo'],
            (string) filemtime($step4a_css_path)
        );
    }

    if (file_exists($step4a_js_path)) {
        wp_enqueue_script(
            'thanhduc-header-step4a',
            THANHDUC_TOOLS_URL . 'assets/js/header-step4a.js',
            ['thanhduc-header-search'],
            (string) filemtime($step4a_js_path),
            true
        );
    }

    if (is_front_page() && file_exists($step4b_css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step4b',
            THANHDUC_TOOLS_URL . 'assets/css/homepage-step4b.css',
            ['thanhduc-homepage-step2c'],
            (string) filemtime($step4b_css_path)
        );
    }

    if (is_front_page() && file_exists($step4b_js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step4b',
            THANHDUC_TOOLS_URL . 'assets/js/homepage-step4b.js',
            [],
            (string) filemtime($step4b_js_path),
            true
        );
    }
}, 40);

/**
 * Mobile quick-action bar.
 * Uses the canonical v1.7.4.7 company profile and standard WooCommerce URLs.
 */
add_action('wp_footer', function () {
    if (is_admin()) {
        return;
    }

    $phone_display = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('phone_display', '0888 304 668') : '0888 304 668';
    $phone_number  = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('phone_digits', '0888304668') : '0888304668';
    $zalo_url      = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('zalo_url', 'https://zalo.me/0888304668') : 'https://zalo.me/0888304668';
    $ink_url       = home_url('/muc-in/');
    $cart_url      = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/gio-hang/');
    ?>
    <nav class="tdt-mobile-quickbar" aria-label="Liên hệ và mua hàng nhanh">
        <a class="tdt-mobile-quickbar__item" href="tel:<?php echo esc_attr($phone_number); ?>" aria-label="Gọi <?php echo esc_attr($phone_display); ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.6 3.1 3.5 5 6.6 6.6l2.2-2.2c.3-.3.8-.4 1.2-.2 1.3.4 2.7.7 4.1.7.7 0 1.3.6 1.3 1.3v3.6c0 .7-.6 1.3-1.3 1.3C10.4 21.9 2.1 13.6 2.1 3.3 2.1 2.6 2.7 2 3.4 2H7c.7 0 1.3.6 1.3 1.3 0 1.4.2 2.8.7 4.1.1.4 0 .9-.3 1.2l-2.1 2.2z"/></svg>
            <span>Gọi</span>
        </a>

        <a class="tdt-mobile-quickbar__item" href="<?php echo esc_url($zalo_url); ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat Zalo Thành Đức">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.5 2 2 5.9 2 10.7c0 2.8 1.5 5.3 3.9 6.9L5 22l4.2-2.2c.9.2 1.8.3 2.8.3 5.5 0 10-3.9 10-8.7S17.5 2 12 2zm-4 11.8H5.7l3-4H6V7.9h5v1.6l-3 4.1h3.1v1.9H8v-1.7zm6.3 1.7-.4-1.1h-2.1l-.4 1.1H9.3l2.8-7.6h1.7l2.7 7.6h-2.2zm3.8 0h-1.9V7.9h1.9v7.6z"/></svg>
            <span>Zalo</span>
        </a>

        <a class="tdt-mobile-quickbar__item" href="<?php echo esc_url($ink_url); ?>" aria-label="Tìm mực in">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 3a6.5 6.5 0 1 0 4 11.6l4.9 4.9 1.4-1.4-4.9-4.9A6.5 6.5 0 0 0 9.5 3zm0 2A4.5 4.5 0 1 1 5 9.5 4.5 4.5 0 0 1 9.5 5z"/></svg>
            <span>Tìm mực</span>
        </a>

        <a class="tdt-mobile-quickbar__item" href="<?php echo esc_url($cart_url); ?>" aria-label="Xem giỏ hàng">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4H3V2H1v2h2l3.6 7.6-1.4 2.5A2 2 0 0 0 7 17h12v-2H7.4a.3.3 0 0 1-.3-.4l.9-1.6h7.4a2 2 0 0 0 1.8-1.1L21 5H6.2L5.3 3H7v1zm1 14a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm9 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
            <span>Giỏ hàng</span>
        </a>
    </nav>
    <?php
}, 50);
