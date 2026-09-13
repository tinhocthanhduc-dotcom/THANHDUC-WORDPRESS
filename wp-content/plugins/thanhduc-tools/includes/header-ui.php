<?php
/**
 * Header / navigation UI for thanhduc.vn.
 *
 * Keeps Flatsome's existing header and mobile off-canvas menu intact, while adding
 * a smaller primary navigation layer and a mobile-first search/action bar.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated high-level navigation. Detailed sub-categories remain available from
 * their destination pages and Flatsome's existing mobile menu.
 *
 * @return array<string,string>
 */
function tdt_header_primary_links() {
    return [
        'Máy in'       => home_url('/may-in/'),
        'Mực in'       => home_url('/muc-in/'),
        'Máy in cũ'    => home_url('/may-in-cu/'),
        'Máy scan'     => home_url('/may-scan/'),
        'Linh kiện'    => home_url('/linh-kien-may-in/'),
        'Dịch vụ'      => home_url('/dich-vu/'),
        'Góc kỹ thuật' => home_url('/goc-ky-thuat/'),
    ];
}

add_action('flatsome_after_header', 'tdt_render_header_navigation', 5);
function tdt_render_header_navigation() {
    if (is_admin()) {
        return;
    }

    $links = tdt_header_primary_links();
    ?>
    <nav class="tdt-primary-nav" aria-label="Danh mục chính">
        <div class="tdt-primary-nav__inner container">
            <?php foreach ($links as $label => $url) : ?>
                <a class="tdt-primary-nav__link" href="<?php echo esc_url($url); ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <div class="tdt-mobile-search" role="search">
        <form class="tdt-mobile-search__form" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <label class="screen-reader-text" for="tdt-mobile-search-field">Tìm sản phẩm</label>
            <input
                id="tdt-mobile-search-field"
                class="tdt-mobile-search__input"
                type="search"
                name="s"
                placeholder="Tìm model máy, mã mực..."
                autocomplete="off"
            >
            <input type="hidden" name="post_type" value="product">
            <button class="tdt-mobile-search__submit" type="submit">Tìm</button>
        </form>
    </div>
    <?php
}

add_action('wp_footer', 'tdt_render_mobile_action_bar', 35);
function tdt_render_mobile_action_bar() {
    if (is_admin()) {
        return;
    }

    $hotline = '0888304668';
    $zalo_url = 'https://zalo.me/' . $hotline;
    ?>
    <nav class="tdt-mobile-actions" aria-label="Liên hệ nhanh">
        <button class="tdt-mobile-actions__item tdt-mobile-actions__menu" type="button" aria-label="Mở menu">
            <span class="tdt-mobile-actions__icon" aria-hidden="true">☰</span>
            <span>Menu</span>
        </button>

        <button class="tdt-mobile-actions__item tdt-mobile-actions__search" type="button" aria-label="Tìm kiếm sản phẩm">
            <span class="tdt-mobile-actions__icon" aria-hidden="true">⌕</span>
            <span>Tìm kiếm</span>
        </button>

        <a class="tdt-mobile-actions__item" href="<?php echo esc_url($zalo_url); ?>" target="_blank" rel="noopener noreferrer">
            <span class="tdt-mobile-actions__icon tdt-mobile-actions__icon--zalo" aria-hidden="true">Z</span>
            <span>Zalo</span>
        </a>

        <a class="tdt-mobile-actions__item tdt-mobile-actions__item--primary" href="tel:<?php echo esc_attr($hotline); ?>">
            <span class="tdt-mobile-actions__icon" aria-hidden="true">☎</span>
            <span>Gọi ngay</span>
        </a>
    </nav>
    <?php
}

add_action('wp_enqueue_scripts', 'tdt_enqueue_header_ui_assets', 40);
function tdt_enqueue_header_ui_assets() {
    if (is_admin()) {
        return;
    }

    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/header-ui.css';
    $js_path  = THANHDUC_TOOLS_DIR . 'assets/js/header-ui.js';

    wp_enqueue_style(
        'thanhduc-header-ui',
        THANHDUC_TOOLS_URL . 'assets/css/header-ui.css',
        [],
        file_exists($css_path) ? (string) filemtime($css_path) : THANHDUC_TOOLS_VERSION
    );

    wp_enqueue_script(
        'thanhduc-header-ui',
        THANHDUC_TOOLS_URL . 'assets/js/header-ui.js',
        [],
        file_exists($js_path) ? (string) filemtime($js_path) : THANHDUC_TOOLS_VERSION,
        true
    );
}
