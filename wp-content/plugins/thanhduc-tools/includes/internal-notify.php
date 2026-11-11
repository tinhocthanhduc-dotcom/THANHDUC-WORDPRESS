<?php
/**
 * Báo nội bộ qua n8n (TUẤN 11/11/2026, phương án 1).
 *
 * n8n trên Z2 hỏi cổng này định kỳ (15 phút), nhận yêu cầu báo giá và đơn WooCommerce mới
 * dưới dạng tin đã soạn sẵn, nhắn Zalo qua bot nội bộ rồi báo lại khóa đã gửi.
 * Web không giữ token Zalo và không gọi ra ngoài. Cổng chỉ đọc dữ liệu, ngoài việc ghi nhận khóa đã gửi.
 * Khóa cổng nằm trong option, chỉ quản trị viên xem/đổi tại WooCommerce → Báo Zalo (n8n).
 */
if (!defined('ABSPATH')) { exit; }

const TDT_NOTIFY_KEY = 'tdt_notify_key';
const TDT_NOTIFY_SINCE = 'tdt_notify_since';
const TDT_NOTIFY_SENT = 'tdt_notify_sent';
const TDT_NOTIFY_LAST_POLL = 'tdt_notify_last_poll';
const TDT_NOTIFY_WINDOW = 3 * DAY_IN_SECONDS;   // không báo bù quá 3 ngày
const TDT_NOTIFY_BATCH = 20;
const TDT_NOTIFY_MAX_TEXT = 1900;                // Zalo giới hạn 2000 ký tự/tin

function tdt_notify_text_cut($text) {
    $text = trim(preg_replace("/[ \t]+/u", ' ', (string) $text));
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > TDT_NOTIFY_MAX_TEXT) {
        return mb_substr($text, 0, TDT_NOTIFY_MAX_TEXT - 1, 'UTF-8') . '…';
    }
    return $text;
}

function tdt_notify_money($amount) {
    return number_format((float) $amount, 0, ',', '.') . 'đ';
}

/** Tạo khóa lần đầu; mốc "since" đặt cùng lúc để không báo dồn dữ liệu cũ. */
function tdt_notify_key($regenerate = false) {
    $key = (string) get_option(TDT_NOTIFY_KEY, '');
    if ($key === '' || $regenerate) {
        $key = wp_generate_password(40, false, false);
        update_option(TDT_NOTIFY_KEY, $key, false);
        if (!get_option(TDT_NOTIFY_SINCE)) { update_option(TDT_NOTIFY_SINCE, time(), false); }
    }
    return $key;
}

function tdt_notify_authorized($request) {
    $stored = (string) get_option(TDT_NOTIFY_KEY, '');
    $given = (string) $request->get_header('x_td_key');
    if ($stored === '' || $given === '' || !hash_equals($stored, $given)) {
        return new WP_Error('tdt_notify_key', 'Sai khóa.', ['status' => 403]);
    }
    return true;
}

function tdt_notify_sent_map() {
    $map = get_option(TDT_NOTIFY_SENT, []);
    return is_array($map) ? $map : [];
}

function tdt_notify_cutoff() {
    return max((int) get_option(TDT_NOTIFY_SINCE, time()), time() - TDT_NOTIFY_WINDOW);
}

function tdt_notify_quote_text($id) {
    $get = function ($key) use ($id) { return (string) get_post_meta($id, '_tdt_quote_' . $key, true); };
    $lines = [
        '🔔 YÊU CẦU BÁO GIÁ BG-' . $id,
        'Sản phẩm: ' . $get('product_name'),
        'Model/mã mực: ' . $get('model') . ' · SL: ' . $get('quantity'),
        'Khu vực: ' . $get('area'),
        'SĐT khách: ' . $get('phone'),
        'Lúc: ' . get_the_date('H:i d/m/Y', $id),
        'Xử lý: ' . admin_url('post.php?post=' . $id . '&action=edit'),
    ];
    return tdt_notify_text_cut(implode("\n", $lines));
}

function tdt_notify_quotes($cutoff, $sent) {
    if (!post_type_exists('tdt_quote_request')) { return []; }
    $ids = get_posts([
        'post_type' => 'tdt_quote_request', 'post_status' => ['private', 'publish'], 'fields' => 'ids',
        'posts_per_page' => TDT_NOTIFY_BATCH * 2, 'orderby' => 'date', 'order' => 'ASC',
        'date_query' => [['after' => gmdate('Y-m-d H:i:s', $cutoff), 'column' => 'post_date_gmt', 'inclusive' => true]],
        'no_found_rows' => true, 'suppress_filters' => true,
    ]);
    $out = [];
    foreach ($ids as $id) {
        $key = 'bg-' . $id;
        if (isset($sent[$key])) { continue; }
        $out[] = ['khoa' => $key, 'loai' => 'bao_gia', 'luc' => (int) get_post_time('U', true, $id), 'tin' => tdt_notify_quote_text($id)];
    }
    return $out;
}

function tdt_notify_order_text($order) {
    $status = wc_get_order_status_name($order->get_status());
    $name = trim($order->get_formatted_billing_full_name());
    $address = implode(', ', array_filter([
        $order->get_billing_address_1(), $order->get_billing_address_2(), $order->get_billing_city(), $order->get_billing_state(),
    ]));
    $lines = ['🛒 ĐƠN HÀNG MỚI #' . $order->get_order_number() . ' (' . $status . ')'];
    $lines[] = 'Khách: ' . ($name !== '' ? $name : '(chưa ghi tên)') . ' · SĐT: ' . $order->get_billing_phone();
    if ($address !== '') { $lines[] = 'Địa chỉ: ' . $address; }
    foreach ($order->get_items() as $item) {
        $lines[] = '- ' . $item->get_name() . ' × ' . $item->get_quantity();
    }
    $lines[] = 'Tổng: ' . tdt_notify_money($order->get_total()) . ' · ' . ($order->get_payment_method_title() ?: 'Chưa chọn thanh toán');
    $note = trim((string) $order->get_customer_note());
    if ($note !== '') { $lines[] = 'Ghi chú: ' . $note; }
    $created = $order->get_date_created();
    if ($created) { $lines[] = 'Lúc: ' . wp_date('H:i d/m/Y', $created->getTimestamp()); }
    $lines[] = 'Xem đơn: ' . $order->get_edit_order_url();
    return tdt_notify_text_cut(implode("\n", $lines));
}

function tdt_notify_orders($cutoff, $sent) {
    if (!function_exists('wc_get_orders')) { return []; }
    $statuses = array_diff(array_keys(wc_get_order_statuses()), ['wc-checkout-draft', 'wc-failed', 'wc-cancelled', 'wc-refunded']);
    $orders = wc_get_orders([
        'type' => 'shop_order', 'status' => array_values($statuses), 'limit' => TDT_NOTIFY_BATCH * 2,
        'orderby' => 'date', 'order' => 'ASC', 'date_created' => '>=' . $cutoff,
    ]);
    $out = [];
    foreach ($orders as $order) {
        $key = 'dh-' . $order->get_id();
        if (isset($sent[$key])) { continue; }
        $created = $order->get_date_created();
        $out[] = ['khoa' => $key, 'loai' => 'don_hang', 'luc' => $created ? $created->getTimestamp() : time(), 'tin' => tdt_notify_order_text($order)];
    }
    return $out;
}

function tdt_notify_feed() {
    update_option(TDT_NOTIFY_LAST_POLL, time(), false);
    $cutoff = tdt_notify_cutoff();
    $sent = tdt_notify_sent_map();
    $items = array_merge(tdt_notify_quotes($cutoff, $sent), tdt_notify_orders($cutoff, $sent));
    usort($items, function ($a, $b) { return $a['luc'] <=> $b['luc']; });
    $items = array_slice($items, 0, TDT_NOTIFY_BATCH);
    return new WP_REST_Response(['co_tin' => !empty($items), 'so_tin' => count($items), 'tin' => $items]);
}

function tdt_notify_ack($request) {
    $data = $request->get_json_params();
    $keys = is_array($data) && isset($data['khoa']) && is_array($data['khoa']) ? $data['khoa'] : null;
    if ($keys === null || count($keys) > TDT_NOTIFY_BATCH * 5) {
        return new WP_Error('tdt_notify_body', 'Cần danh sách khoa.', ['status' => 400]);
    }
    $map = tdt_notify_sent_map();
    $now = time();
    $added = 0;
    foreach ($keys as $key) {
        if (is_string($key) && preg_match('/^(bg|dh)-\d{1,12}$/', $key) && !isset($map[$key])) { $map[$key] = $now; $added++; }
    }
    // Chỉ giữ khóa trong khoảng báo bù (+1 ngày), ngoài khoảng đó feed cũng không trả lại nữa.
    $keep_after = $now - TDT_NOTIFY_WINDOW - DAY_IN_SECONDS;
    $map = array_filter($map, function ($at) use ($keep_after) { return (int) $at >= $keep_after; });
    update_option(TDT_NOTIFY_SENT, $map, false);
    return new WP_REST_Response(['da_ghi' => $added]);
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/bao-moi', [
        'methods' => 'GET', 'permission_callback' => 'tdt_notify_authorized', 'callback' => 'tdt_notify_feed',
    ]);
    register_rest_route('thanhduc-tools/v1', '/bao-moi/da-gui', [
        'methods' => 'POST', 'permission_callback' => 'tdt_notify_authorized', 'callback' => 'tdt_notify_ack',
    ]);
});

add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (strpos($request->get_route(), '/thanhduc-tools/v1/bao-moi') === 0) {
        $response = rest_ensure_response($response);
        $response->header('Cache-Control', 'no-store, private, max-age=0');
    }
    return $response;
}, 10, 3);

// Trang quản trị: xem khóa để dán vào n8n, đổi khóa, xem lần n8n hỏi gần nhất.
add_action('admin_menu', function () {
    add_submenu_page(class_exists('WooCommerce') ? 'woocommerce' : 'tools.php', 'Báo Zalo (n8n)', 'Báo Zalo (n8n)', 'manage_options', 'tdt-bao-zalo', 'tdt_notify_admin_page');
}, 60);

function tdt_notify_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    if (isset($_POST['tdt_notify_regen']) && check_admin_referer('tdt_notify_regen')) {
        tdt_notify_key(true);
        echo '<div class="notice notice-success"><p>Đã tạo khóa mới. Nhớ dán khóa mới vào n8n.</p></div>';
    }
    $key = tdt_notify_key();
    $last = (int) get_option(TDT_NOTIFY_LAST_POLL, 0);
    echo '<div class="wrap"><h1>Báo Zalo khi có báo giá / đơn hàng</h1>';
    echo '<p>n8n trên máy chủ Z2 hỏi web định kỳ và nhắn Zalo nội bộ khi có yêu cầu báo giá hoặc đơn hàng mới. Web không lưu token Zalo.</p>';
    echo '<table class="form-table"><tr><th>Địa chỉ cổng</th><td><code>' . esc_html(rest_url('thanhduc-tools/v1/bao-moi')) . '</code></td></tr>';
    echo '<tr><th>Khóa (dán vào n8n)</th><td><input type="text" class="regular-text code" readonly onclick="this.select()" value="' . esc_attr($key) . '"></td></tr>';
    echo '<tr><th>n8n hỏi lần gần nhất</th><td>' . ($last ? esc_html(wp_date('H:i d/m/Y', $last)) : 'Chưa có') . '</td></tr></table>';
    echo '<form method="post">';
    wp_nonce_field('tdt_notify_regen');
    echo '<p><button class="button" name="tdt_notify_regen" value="1" onclick="return confirm(\'Khóa cũ sẽ hết hiệu lực. Tiếp tục?\')">Tạo khóa mới</button></p></form>';
    echo '<p>Không gửi khóa này qua chat hay email.</p></div>';
}
