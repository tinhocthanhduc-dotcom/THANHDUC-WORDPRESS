<?php
/**
 * Cổng khách hỏi cho Office AI ONE (TUẤN 12/12/2026, vòng web → Khách hỏi ONE → báo giá app bán hàng).
 *
 * ONE (trên Z2) hỏi cổng này mỗi phút: GET /wp-json/thanhduc-tools/v1/one/yeu-cau?since=<ISO UTC>
 * với "Authorization: Bearer <khóa>" (hoặc X-ONE-Key khi máy chủ web bỏ header Authorization).
 * Trả yêu cầu báo giá và đơn WooCommerce trong 48 giờ (tối đa 200 mục, mới nhất trước) theo mẫu
 * DATA-CONTRACT §89 của ONE. ONE tự bỏ mục đã nhận; cổng không ghi gì, không gọi ra ngoài.
 * Khóa riêng (khác khóa Báo Zalo), chỉ quản trị viên xem/đổi tại WooCommerce → Cổng ONE.
 */
if (!defined('ABSPATH')) { exit; }

const TDT_ONE_KEY = 'tdt_one_feed_key';
const TDT_ONE_LAST_POLL = 'tdt_one_feed_last_poll';
const TDT_ONE_WINDOW = 2 * DAY_IN_SECONDS;
const TDT_ONE_MAX = 200;

function tdt_one_key($regenerate = false) {
    $key = (string) get_option(TDT_ONE_KEY, '');
    if ($key === '' || $regenerate) {
        $key = wp_generate_password(48, false, false);
        update_option(TDT_ONE_KEY, $key, false);
    }
    return $key;
}

function tdt_one_authorized($request) {
    $stored = (string) get_option(TDT_ONE_KEY, '');
    $auth = (string) $request->get_header('authorization');
    $given = stripos($auth, 'bearer ') === 0 ? trim(substr($auth, 7)) : (string) $request->get_header('x_one_key');
    if ($stored === '' || $given === '' || !hash_equals($stored, $given)) {
        return new WP_Error('tdt_one_key', 'Sai khóa.', ['status' => 401]);
    }
    return true;
}

function tdt_one_text($value, $max) {
    $value = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $value)));
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

function tdt_one_iso($timestamp) {
    return gmdate('Y-m-d\TH:i:s\Z', (int) $timestamp);
}

/** Chỉ thêm khóa có giá trị: ONE bỏ mục có trường lạ, không bỏ mục thiếu trường tùy chọn. */
function tdt_one_item($base, $extra) {
    foreach ($extra as $k => $v) {
        if ($v !== '' && $v !== null) { $base[$k] = $v; }
    }
    return $base;
}

function tdt_one_quotes($cutoff) {
    if (!post_type_exists('tdt_quote_request')) { return []; }
    $ids = get_posts([
        'post_type' => 'tdt_quote_request', 'post_status' => ['private', 'publish'], 'fields' => 'ids',
        'posts_per_page' => TDT_ONE_MAX, 'orderby' => 'date', 'order' => 'DESC',
        'date_query' => [['after' => gmdate('Y-m-d H:i:s', $cutoff), 'column' => 'post_date_gmt', 'inclusive' => true]],
        'no_found_rows' => true, 'suppress_filters' => true,
    ]);
    $out = [];
    foreach ($ids as $id) {
        $get = function ($key) use ($id) { return (string) get_post_meta($id, $key, true); };
        $model = tdt_one_text($get('_tdt_quote_model'), 100);
        $qty = (int) $get('_tdt_quote_quantity');
        $out[] = tdt_one_item(['id' => 'q-' . $id, 'kind' => 'quote', 'received_at' => tdt_one_iso(get_post_time('U', true, $id))], [
            'phone' => tdt_one_text($get('_tdt_quote_phone'), 20),
            'product' => tdt_one_text($get('_tdt_quote_product_name'), 200),
            'quantity' => $qty > 0 && $qty < 100000 ? $qty : null,
            'area' => tdt_one_text($get('_tdt_quote_area'), 100),
            'note' => $model !== '' ? 'Model/mã mực: ' . $model : '',
            'campaign_code' => tdt_one_text($get('_tdt_ma_chien_dich'), 24),
            'utm_source' => tdt_one_text($get('_tdt_utm_source'), 30),
            'page' => esc_url_raw($get('_tdt_quote_source_url')),
        ]);
    }
    return $out;
}

function tdt_one_orders($cutoff) {
    if (!function_exists('wc_get_orders')) { return []; }
    $statuses = array_diff(array_keys(wc_get_order_statuses()), ['wc-checkout-draft', 'wc-failed', 'wc-cancelled', 'wc-refunded']);
    $orders = wc_get_orders([
        'type' => 'shop_order', 'status' => array_values($statuses), 'limit' => TDT_ONE_MAX,
        'orderby' => 'date', 'order' => 'DESC', 'date_created' => '>=' . $cutoff,
    ]);
    $out = [];
    foreach ($orders as $order) {
        $created = $order->get_date_created();
        $names = [];
        foreach ($order->get_items() as $item) { $names[] = $item->get_name() . ' × ' . $item->get_quantity(); }
        $out[] = tdt_one_item(['id' => 'o-' . $order->get_id(), 'kind' => 'order',
            'received_at' => tdt_one_iso($created ? $created->getTimestamp() : time())], [
            'name' => tdt_one_text($order->get_formatted_billing_full_name(), 200),
            'phone' => tdt_one_text($order->get_billing_phone(), 20),
            'product' => tdt_one_text(implode('; ', $names), 200),
            'area' => tdt_one_text(implode(', ', array_filter([$order->get_billing_city(), $order->get_billing_state()])), 100),
            'note' => tdt_one_text($order->get_customer_note(), 500),
            'campaign_code' => tdt_one_text($order->get_meta('_tdt_ma_chien_dich'), 24),
            'utm_source' => tdt_one_text($order->get_meta('_tdt_utm_source'), 30),
            'order_number' => tdt_one_text($order->get_order_number(), 40),
            'order_total' => (int) round((float) $order->get_total()),
        ]);
    }
    return $out;
}

function tdt_one_feed($request) {
    update_option(TDT_ONE_LAST_POLL, time(), false);
    $cutoff = time() - TDT_ONE_WINDOW;
    $since = strtotime((string) $request->get_param('since'));
    if ($since !== false && $since > $cutoff) { $cutoff = $since; }
    $items = array_merge(tdt_one_quotes($cutoff), tdt_one_orders($cutoff));
    usort($items, function ($a, $b) { return strcmp($b['received_at'], $a['received_at']); });
    return new WP_REST_Response(['items' => array_slice($items, 0, TDT_ONE_MAX)]);
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/one/yeu-cau', [
        'methods' => 'GET', 'permission_callback' => 'tdt_one_authorized', 'callback' => 'tdt_one_feed',
    ]);
});

add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (strpos($request->get_route(), '/thanhduc-tools/v1/one/') === 0) {
        $response = rest_ensure_response($response);
        $response->header('Cache-Control', 'no-store, private, max-age=0');
    }
    return $response;
}, 10, 3);

// Trang quản trị: địa chỉ cổng + khóa để dán vào ONE (Kênh đăng › Form web → Khách hỏi).
add_action('admin_menu', function () {
    add_submenu_page(class_exists('WooCommerce') ? 'woocommerce' : 'tools.php', 'Cổng ONE', 'Cổng ONE', 'manage_options', 'tdt-cong-one', 'tdt_one_admin_page');
}, 61);

function tdt_one_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    if (isset($_POST['tdt_one_regen']) && check_admin_referer('tdt_one_regen')) {
        tdt_one_key(true);
        echo '<div class="notice notice-success"><p>Đã tạo khóa mới. Nhớ lưu lại kết nối trong ONE bằng khóa mới.</p></div>';
    }
    $key = tdt_one_key();
    $last = (int) get_option(TDT_ONE_LAST_POLL, 0);
    echo '<div class="wrap"><h1>Cổng khách hỏi cho Office AI ONE</h1>';
    echo '<p>ONE đọc yêu cầu báo giá và đơn hàng mới mỗi phút để giao nhân viên trả lời trong 5 phút. Cổng chỉ đọc.</p>';
    echo '<table class="form-table"><tr><th>Địa chỉ cổng</th><td><code>' . esc_html(rest_url('thanhduc-tools/v1/one/yeu-cau')) . '</code></td></tr>';
    echo '<tr><th>Khóa (dán vào ONE)</th><td><input type="text" class="regular-text code" readonly onclick="this.select()" value="' . esc_attr($key) . '"></td></tr>';
    echo '<tr><th>ONE hỏi lần gần nhất</th><td>' . ($last ? esc_html(wp_date('H:i d/m/Y', $last)) : 'Chưa có') . '</td></tr></table>';
    echo '<form method="post">';
    wp_nonce_field('tdt_one_regen');
    echo '<p><button class="button" name="tdt_one_regen" value="1" onclick="return confirm(\'Khóa cũ sẽ hết hiệu lực. Tiếp tục?\')">Tạo khóa mới</button></p></form>';
    echo '<p>Không gửi khóa này qua chat hay email.</p></div>';
}
