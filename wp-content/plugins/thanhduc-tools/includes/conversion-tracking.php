<?php
/**
 * Đo khách liên hệ từ web (GA4): bam_goi, bam_zalo, gui_bao_gia, dat_hang_web.
 *
 * - Luôn nạp assets/js/conversion-tracking.js ở trang ngoài (nhỏ, defer, không cookie riêng).
 * - Mã GA4 (G-...) chỉ dùng khi web CHƯA có thẻ Google nào: điền ở WooCommerce → Đo gọi/Zalo (GA4).
 *   Nếu web đã có Site Kit / GTM / thẻ gtag khác thì để trống, tránh đếm hai lần.
 */
if (!defined('ABSPATH')) { exit; }

function tdt_track_ga4_id() {
    $id = strtoupper(trim((string) get_option('tdt_ga4_measurement_id', '')));
    return preg_match('/^G-[A-Z0-9]{4,15}$/', $id) ? $id : '';
}

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) { return; }
    $rel = 'assets/js/conversion-tracking.js';
    wp_enqueue_script('tdt-conversion-tracking', THANHDUC_TOOLS_URL . $rel, [], (string) filemtime(THANHDUC_TOOLS_DIR . $rel), ['in_footer' => true, 'strategy' => 'defer']);
}, 20);

add_action('wp_head', function () {
    $id = tdt_track_ga4_id();
    if ($id === '' || is_admin()) { return; }
    echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id=" . esc_attr($id) . "\"></script>\n";
    echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config'," . wp_json_encode($id) . ");</script>\n";
}, 2);

add_action('admin_menu', function () {
    add_submenu_page(class_exists('WooCommerce') ? 'woocommerce' : 'tools.php', 'Đo gọi/Zalo (GA4)', 'Đo gọi/Zalo (GA4)', 'manage_options', 'tdt-do-goi', 'tdt_track_admin_page');
}, 61);

function tdt_track_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    $msg = '';
    if (isset($_POST['tdt_ga4_measurement_id']) && check_admin_referer('tdt_do_goi')) {
        $raw = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tdt_ga4_measurement_id']))));
        if ($raw === '' || preg_match('/^G-[A-Z0-9]{4,15}$/', $raw)) {
            update_option('tdt_ga4_measurement_id', $raw, true);
            if (function_exists('tdt_v1851_purge_all')) { tdt_v1851_purge_all(); }
            $msg = $raw === '' ? 'Đã tắt thẻ GA4 của plugin.' : 'Đã lưu mã ' . $raw . '.';
        } else {
            $msg = 'Mã không đúng dạng G-XXXXXXX, chưa lưu.';
        }
    }
    $id = tdt_track_ga4_id();
    echo '<div class="wrap"><h1>Đo gọi / Zalo (GA4)</h1>';
    if ($msg) { echo '<div class="notice notice-info"><p>' . esc_html($msg) . '</p></div>'; }
    echo '<p>Web tự gửi các sự kiện sau lên Google Analytics 4: <code>bam_goi</code> (bấm số điện thoại), <code>bam_zalo</code> (bấm Zalo), <code>gui_bao_gia</code> (gửi yêu cầu báo giá thành công), <code>dat_hang_web</code> (trang cảm ơn sau đặt hàng).</p>';
    echo '<p><strong>Mã đo GA4</strong>: chỉ điền khi web CHƯA gắn Google Analytics bằng cách khác (Site Kit, Tag Manager, theme). Đã có rồi thì để trống để không đếm hai lần.</p>';
    echo '<form method="post">';
    wp_nonce_field('tdt_do_goi');
    echo '<p><input type="text" name="tdt_ga4_measurement_id" value="' . esc_attr($id) . '" placeholder="G-XXXXXXXXXX" class="regular-text"> ';
    submit_button('Lưu', 'primary', 'submit', false);
    echo '</p></form>';
    echo '<p>Sau khi có dữ liệu (vài giờ), vào GA4 → Quản trị → Sự kiện chính, đánh dấu 4 sự kiện trên là sự kiện chính.</p></div>';
}
